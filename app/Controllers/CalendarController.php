<?php
/**
 * CalendarController — Full-featured Google Calendar-grade scheduling & event management.
 * Integrates holidays, shifts, meetings, leaves, tasks, and rich role-based calendar events.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Services\AuditService;
use App\Services\CalendarNotificationService;
use App\Services\NotificationService;

class CalendarController extends Controller
{
    private const ALLOWED_UPLOAD_EXT = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt', 'csv', 'zip'
    ];

    private const MAX_ATTACHMENT_BYTES = 5242880; // 5 MB

    /**
     * Render the shared calendar view
     */
    public function show(): void
    {
        $db = Database::getInstance();
        $user = $this->auth();
        $userId = (int) $user['id'];

        $schemaState = $this->detectSchemaState($db);
        $caps = $this->getCalendarCapabilities($db, $user);
        $userPrefs = CalendarNotificationService::getUserPreferences($userId);

        $holidays = $db->fetchAll("SELECT * FROM holidays ORDER BY date ASC");
        $groups = $db->fetchAll("SELECT id, name, manager_id FROM `groups` ORDER BY name ASC");
        $shiftTypes = $db->fetchAll("SELECT id, name, start_time, end_time FROM shift_types WHERE is_active = 1 ORDER BY name ASC");
        $allUsers = $db->fetchAll(
            "SELECT id, name, email, role, position, avatar_path
             FROM users
             WHERE status = 'active'
             ORDER BY name ASC"
        );

        $projects = [];
        try {
            if (!empty($db->fetchAll("SHOW TABLES LIKE 'projects'"))) {
                $projects = $db->fetchAll("SELECT id, name, status FROM projects ORDER BY name ASC");
            }
        } catch (\Throwable $e) {
            $projects = [];
        }

        // Upcoming events list (next 14 days visible to current user)
        $upcomingEvents = $this->buildUpcomingFeed($db, $user, $caps, $schemaState);

        // Process any due reminders on initial page load
        $dueReminders = CalendarNotificationService::processDueReminders($userId);

        // Role-specific templates / category definitions for UI
        $roleCategories = $this->getCategoryDefinitions();

        $this->view('shared/calendar', [
            'layout' => 'app',
            'title' => 'Company Calendar & Scheduling',
            'page' => 'calendar',
            'pageTitle' => 'Company Calendar & Scheduling',
            'holidays' => $holidays,
            'groups' => $groups,
            'shiftTypes' => $shiftTypes,
            'allUsers' => $allUsers,
            'projects' => $projects,
            'capabilities' => $caps,
            'userPrefs' => $userPrefs,
            'upcomingEvents' => $upcomingEvents,
            'dueReminders' => $dueReminders,
            'roleCategories' => $roleCategories,
            'upgradeReady' => $schemaState['full_upgrade'],
            'commonTimezones' => $this->getSupportedTimezones(),
        ]);
    }

    /**
     * JSON API returning merged calendar events for FullCalendar & Timeline views
     */
    public function events(): void
    {
        $db = Database::getInstance();
        $user = $this->auth();
        $userId = (int) $user['id'];

        $schemaState = $this->detectSchemaState($db);
        $caps = $this->getCalendarCapabilities($db, $user);
        $userPrefs = CalendarNotificationService::getUserPreferences($userId);

        $startParam = (string) $this->input('start', date('Y-m-01'));
        $endParam   = (string) $this->input('end', date('Y-m-t 23:59:59', strtotime('+1 month')));
        $search     = trim((string) $this->input('search', ''));
        $catFilter  = array_filter(array_map('trim', explode(',', (string) $this->input('categories', ''))));
        $priorityFilter = trim((string) $this->input('priority', ''));
        $roleScopeFilter = trim((string) $this->input('role_scope', ''));
        $filterUserId = (int) $this->input('user_id', 0);
        $displayTz  = $this->sanitizeTimezone((string) $this->input('timezone', $userPrefs['timezone'] ?? 'Asia/Colombo'));

        $rangeStartDt = substr($startParam, 0, 10) . ' 00:00:00';
        $rangeEndDt   = substr($endParam, 0, 10) . ' 23:59:59';
        $rangeStartDate = substr($startParam, 0, 10);
        $rangeEndDate   = substr($endParam, 0, 10);

        $events = [];

        // 1. Public & Company Holidays
        $holidays = $db->fetchAll("SELECT * FROM holidays");
        foreach ($holidays as $h) {
            $hDate = (string) $h['date'];
            if (!empty($h['is_recurring'])) {
                $yearStart = (int) date('Y', strtotime($rangeStartDate));
                $yearEnd = (int) date('Y', strtotime($rangeEndDate));
                for ($y = $yearStart; $y <= $yearEnd; $y++) {
                    $candidate = $y . substr($hDate, 4);
                    if ($candidate >= $rangeStartDate && $candidate <= $rangeEndDate) {
                        $events[] = $this->formatHolidayEvent($h, $candidate, $caps);
                    }
                }
            } elseif ($hDate >= $rangeStartDate && $hDate <= $rangeEndDate) {
                $events[] = $this->formatHolidayEvent($h, $hDate, $caps);
            }
        }

        // 2. Shift Schedules (schema: scheduled_date + joined shift_types)
        $shiftSql = "SELECT ss.id, ss.user_id, ss.shift_type_id, ss.scheduled_date, ss.status,
                            st.name AS shift_name, st.start_time, st.end_time,
                            u.name AS user_name
                     FROM shift_schedules ss
                     JOIN shift_types st ON ss.shift_type_id = st.id
                     JOIN users u ON ss.user_id = u.id
                     WHERE ss.scheduled_date BETWEEN ? AND ?";
        $shiftParams = [$rangeStartDate, $rangeEndDate];

        if ($filterUserId > 0 && ($caps['can_view_all'] || $filterUserId === $userId)) {
            $shiftSql .= " AND ss.user_id = ?";
            $shiftParams[] = $filterUserId;
        } elseif (!$caps['can_view_all'] && !$caps['can_manage_shifts']) {
            $shiftSql .= " AND ss.user_id = ?";
            $shiftParams[] = $userId;
        }

        foreach ($db->fetchAll($shiftSql, $shiftParams) as $s) {
            $startIso = $this->convertToDisplayIso($s['scheduled_date'] . ' ' . $s['start_time'], 'UTC', $displayTz);
            $endIso   = $this->convertToDisplayIso($s['scheduled_date'] . ' ' . $s['end_time'], 'UTC', $displayTz);
            $canEditShift = $caps['can_manage_shifts'];

            $events[] = [
                'id' => 'shift-' . $s['id'],
                'title' => ($s['user_name'] ?? 'Shift') . ': ' . ($s['shift_name'] ?: 'Shift'),
                'start' => $startIso,
                'end' => $endIso,
                'color' => '#059669',
                'editable' => $canEditShift,
                'durationEditable' => false,
                'extendedProps' => [
                    'source' => 'shift',
                    'entity_id' => (int) $s['id'],
                    'type' => 'shift',
                    'category' => 'shift',
                    'priority' => 'medium',
                    'status' => $s['status'] ?? 'scheduled',
                    'role_scope' => 'hr',
                    'user_id' => (int) $s['user_id'],
                    'user_name' => $s['user_name'],
                    'description' => 'Scheduled ' . ($s['shift_name'] ?? 'Work Shift') . ' (' . substr($s['start_time'], 0, 5) . ' - ' . substr($s['end_time'], 0, 5) . ')',
                    'can_edit' => $canEditShift,
                    'can_delete' => false,
                ],
            ];
        }

        // 3. Video Meetings (meetings + meeting_participants)
        if ($caps['can_view_all']) {
            $meetings = $db->fetchAll(
                "SELECT m.*, COALESCE(mp.rsvp_status, 'accepted') AS rsvp_status
                 FROM meetings m
                 LEFT JOIN meeting_participants mp ON mp.meeting_id = m.id AND mp.user_id = ?
                 WHERE m.start_datetime BETWEEN ? AND ?
                   AND m.status != 'cancelled'",
                [$userId, $rangeStartDt, $rangeEndDt]
            );
        } else {
            $meetings = $db->fetchAll(
                "SELECT m.*, mp.rsvp_status
                 FROM meetings m
                 JOIN meeting_participants mp ON m.id = mp.meeting_id
                 WHERE mp.user_id = ?
                   AND m.start_datetime BETWEEN ? AND ?
                   AND m.status != 'cancelled'",
                [$userId, $rangeStartDt, $rangeEndDt]
            );
        }

        foreach ($meetings as $m) {
            $canEditMeeting = $caps['can_view_all'] || (int) $m['scheduled_by'] === $userId;
            $endDt = !empty($m['end_datetime'])
                ? $m['end_datetime']
                : date('Y-m-d H:i:s', strtotime($m['start_datetime'] . ' +1 hour'));

            $events[] = [
                'id' => 'meeting-' . $m['id'],
                'title' => $m['title'],
                'start' => $this->convertToDisplayIso($m['start_datetime'], date_default_timezone_get(), $displayTz),
                'end' => $this->convertToDisplayIso($endDt, date_default_timezone_get(), $displayTz),
                'color' => '#3b82f6',
                'editable' => $canEditMeeting,
                'extendedProps' => [
                    'source' => 'meeting',
                    'entity_id' => (int) $m['id'],
                    'type' => 'meeting',
                    'category' => 'meeting',
                    'priority' => 'medium',
                    'status' => $m['status'] ?? 'scheduled',
                    'role_scope' => 'all',
                    'description' => $m['description'] ?: 'Online Video Meeting',
                    'video_link' => url("shared/meetings/{$m['id']}/join"),
                    'rsvp' => $m['rsvp_status'] ?? 'pending',
                    'can_edit' => $canEditMeeting,
                    'can_delete' => false,
                ],
            ];
        }

        // 4. Leave Requests
        $leaveSql = "SELECT lr.*, u.name AS user_name
                     FROM leave_requests lr
                     JOIN users u ON lr.user_id = u.id
                     WHERE lr.status IN ('approved','pending')
                       AND lr.start_date <= ? AND lr.end_date >= ?";
        $leaveParams = [$rangeEndDate, $rangeStartDate];
        if (!$caps['can_view_all'] && !$caps['can_manage_leave']) {
            if (!empty($caps['managed_group_ids'])) {
                $inG = implode(',', array_map('intval', $caps['managed_group_ids']));
                $leaveSql .= " AND (lr.user_id = ? OR lr.user_id IN (SELECT user_id FROM group_members WHERE group_id IN ({$inG})))";
                $leaveParams[] = $userId;
            } else {
                $leaveSql .= " AND lr.user_id = ?";
                $leaveParams[] = $userId;
            }
        }
        $hasLrd = !empty($db->fetchAll("SHOW TABLES LIKE 'leave_request_dates'"));
        foreach ($db->fetchAll($leaveSql, $leaveParams) as $l) {
            $isApproved = $l['status'] === 'approved';
            $perDates = $hasLrd
                ? $db->fetchAll(
                    "SELECT leave_date, status FROM leave_request_dates WHERE leave_request_id = ? AND status IN ('approved','pending') ORDER BY leave_date ASC",
                    [(int) $l['id']]
                )
                : [];

            if (!empty($perDates)) {
                foreach ($perDates as $pd) {
                    $pdApproved = $pd['status'] === 'approved';
                    $events[] = [
                        'id' => 'leave-' . $l['id'] . '-' . $pd['leave_date'],
                        'title' => ($l['user_name'] ?? 'Staff') . ' (' . leaveTypeLabel($l['leave_type']) . ')',
                        'start' => $pd['leave_date'],
                        'end' => date('Y-m-d', strtotime($pd['leave_date'] . ' +1 day')),
                        'allDay' => true,
                        'color' => $pdApproved ? '#8b5cf6' : '#f59e0b',
                        'editable' => false,
                        'extendedProps' => [
                            'source' => 'leave',
                            'entity_id' => (int) $l['id'],
                            'type' => 'leave',
                            'category' => 'leave',
                            'priority' => $pdApproved ? 'low' : 'medium',
                            'status' => $pd['status'],
                            'role_scope' => 'hr',
                            'user_id' => (int) $l['user_id'],
                            'user_name' => $l['user_name'],
                            'description' => ($pdApproved ? 'Approved Leave' : 'Pending Leave') . ($l['reason'] ? ': ' . $l['reason'] : ''),
                            'can_edit' => false,
                            'can_delete' => false,
                        ],
                    ];
                }
                continue;
            }

            $events[] = [
                'id' => 'leave-' . $l['id'],
                'title' => ($l['user_name'] ?? 'Staff') . ' (' . leaveTypeLabel($l['leave_type']) . ')',
                'start' => $l['start_date'],
                'end' => date('Y-m-d', strtotime($l['end_date'] . ' +1 day')),
                'allDay' => true,
                'color' => $isApproved ? '#8b5cf6' : '#f59e0b',
                'editable' => false,
                'extendedProps' => [
                    'source' => 'leave',
                    'entity_id' => (int) $l['id'],
                    'type' => 'leave',
                    'category' => 'leave',
                    'priority' => $isApproved ? 'low' : 'medium',
                    'status' => $l['status'],
                    'role_scope' => 'hr',
                    'user_id' => (int) $l['user_id'],
                    'user_name' => $l['user_name'],
                    'description' => ($isApproved ? 'Approved Leave' : 'Pending Leave Request') . ($l['reason'] ? ': ' . $l['reason'] : ''),
                    'can_edit' => false,
                    'can_delete' => false,
                ],
            ];
        }

        // 5. Tasks (with Project Manager / Admin drag reschedule support)
        $taskSql = "SELECT t.*, u.name AS assignee_name
                    FROM tasks t
                    LEFT JOIN users u ON t.assigned_to_user_id = u.id
                    WHERE t.due_date BETWEEN ? AND ?";
        $taskParams = [$rangeStartDate, $rangeEndDate];
        if (!$caps['can_view_all'] && !$caps['can_manage_projects']) {
            $groupFilter = '';
            if (!empty($caps['member_group_ids'])) {
                $inMg = implode(',', array_map('intval', $caps['member_group_ids']));
                $groupFilter = " OR t.assigned_to_group_id IN ({$inMg})";
            }
            $taskSql .= " AND (t.assigned_to_user_id = ? OR t.created_by = ?{$groupFilter})";
            $taskParams[] = $userId;
            $taskParams[] = $userId;
        }
        foreach ($db->fetchAll($taskSql, $taskParams) as $t) {
            $canEditTask = $caps['can_view_all'] || $caps['can_manage_projects'] || (int) $t['created_by'] === $userId;
            $events[] = [
                'id' => 'task-' . $t['id'],
                'title' => 'Task: ' . $t['title'],
                'start' => $t['due_date'],
                'allDay' => true,
                'color' => $t['priority'] === 'urgent' ? '#dc2626' : ($t['priority'] === 'high' ? '#ef4444' : '#ea580c'),
                'editable' => $canEditTask,
                'durationEditable' => false,
                'extendedProps' => [
                    'source' => 'task',
                    'entity_id' => (int) $t['id'],
                    'type' => 'deadline',
                    'category' => 'task',
                    'priority' => $t['priority'] ?? 'medium',
                    'status' => $t['status'] ?? 'todo',
                    'role_scope' => 'project_manager',
                    'user_id' => $t['assigned_to_user_id'] ? (int) $t['assigned_to_user_id'] : null,
                    'user_name' => $t['assignee_name'] ?? 'Team Task',
                    'description' => trim(($t['description'] ?? '') . ' [Status: ' . ucfirst(str_replace('_', ' ', $t['status'])) . ']'),
                    'can_edit' => $canEditTask,
                    'can_delete' => false,
                ],
            ];
        }

        // 6. Upgraded & Custom Calendar Events (with recurrence expansion, participants, attachments, reminders)
        $customRows = $this->fetchAccessibleCustomEvents($db, $user, $caps, $schemaState, $rangeStartDt, $rangeEndDt);
        foreach ($customRows as $ev) {
            $participants = $schemaState['participants'] ? $this->getEventParticipants($db, (int) $ev['id']) : [];
            $attachments  = $schemaState['attachments'] ? $this->getEventAttachments($db, (int) $ev['id']) : [];
            $reminders    = $schemaState['reminders'] ? $this->getEventUserReminders($db, (int) $ev['id'], $userId) : [];

            $myRsvp = 'accepted';
            foreach ($participants as $p) {
                if ((int) $p['user_id'] === $userId) {
                    $myRsvp = $p['rsvp_status'];
                    break;
                }
            }

            $canEditEv = $this->canModifyCustomEvent($ev, $user, $caps);
            $occurrences = $this->expandOccurrences($ev, $rangeStartDate, $rangeEndDate);

            foreach ($occurrences as $idx => $occ) {
                $evTz = $this->sanitizeTimezone((string) ($ev['timezone'] ?? 'UTC'));
                $isAllDay = !empty($ev['all_day']);

                $startVal = $isAllDay
                    ? substr($occ['start'], 0, 10)
                    : $this->convertToDisplayIso($occ['start'], $evTz, $displayTz);

                $endVal = null;
                if (!empty($occ['end'])) {
                    $endVal = $isAllDay
                        ? date('Y-m-d', strtotime(substr($occ['end'], 0, 10) . ' +1 day'))
                        : $this->convertToDisplayIso($occ['end'], $evTz, $displayTz);
                }

                $occSuffix = $idx > 0 ? '-occ-' . $idx : '';
                $events[] = [
                    'id' => 'event-' . $ev['id'] . $occSuffix,
                    'title' => $ev['title'],
                    'start' => $startVal,
                    'end' => $endVal,
                    'allDay' => $isAllDay,
                    'color' => $ev['color'] ?: $this->defaultColorForCategory($ev['category'] ?? $ev['event_type'] ?? 'custom'),
                    'editable' => $canEditEv,
                    'extendedProps' => [
                        'source' => 'calendar_event',
                        'entity_id' => (int) $ev['id'],
                        'type' => $ev['event_type'] ?? 'custom',
                        'category' => $ev['category'] ?? ($ev['event_type'] ?? 'custom'),
                        'priority' => $ev['priority'] ?? 'medium',
                        'status' => $ev['status'] ?? 'scheduled',
                        'visibility' => $ev['visibility'] ?? 'self',
                        'role_scope' => $ev['role_scope'] ?? 'employee',
                        'owner_id' => (int) ($ev['owner_id'] ?? 0),
                        'owner_name' => $ev['owner_name'] ?? 'Organizer',
                        'group_id' => $ev['group_id'] ? (int) $ev['group_id'] : null,
                        'project_id' => !empty($ev['project_id']) ? (int) $ev['project_id'] : null,
                        'location' => $ev['location'] ?? '',
                        'video_link' => $ev['video_link'] ?? '',
                        'notes' => $ev['notes'] ?? '',
                        'description' => $ev['description'] ?? '',
                        'timezone' => $evTz,
                        'recurrence_type' => $ev['recurrence_type'] ?? 'none',
                        'recurrence_interval' => (int) ($ev['recurrence_interval'] ?? 1),
                        'recurrence_days' => $ev['recurrence_days'] ?? '',
                        'recurrence_end_date' => $ev['recurrence_end_date'] ?? '',
                        'participants' => $participants,
                        'attachments' => $attachments,
                        'reminders' => $reminders,
                        'my_rsvp' => $myRsvp,
                        'can_edit' => $canEditEv,
                        'can_delete' => $canEditEv,
                    ],
                ];
            }
        }

        // Apply Search, Category, Priority, Role Scope & User Filters uniformly
        $filtered = array_values(array_filter($events, function ($item) use ($search, $catFilter, $priorityFilter, $roleScopeFilter, $filterUserId) {
            $props = $item['extendedProps'] ?? [];
            $cat = (string) ($props['category'] ?? $props['type'] ?? 'custom');

            if (!empty($catFilter) && !in_array($cat, $catFilter, true)) {
                // Support macro group filter keys like 'hr_group', 'pm_group', 'finance_group'
                if (!$this->matchesMacroCategory($cat, $catFilter)) {
                    return false;
                }
            }

            if ($priorityFilter !== '' && ($props['priority'] ?? 'medium') !== $priorityFilter) {
                return false;
            }

            if ($roleScopeFilter !== '' && ($props['role_scope'] ?? '') !== $roleScopeFilter && ($props['role_scope'] ?? '') !== 'all') {
                return false;
            }

            if ($filterUserId > 0) {
                $uidMatch = ((int) ($props['user_id'] ?? 0) === $filterUserId)
                    || ((int) ($props['owner_id'] ?? 0) === $filterUserId);
                if (!$uidMatch && !empty($props['participants'])) {
                    foreach ($props['participants'] as $p) {
                        if ((int) $p['user_id'] === $filterUserId) {
                            $uidMatch = true;
                            break;
                        }
                    }
                }
                if (!$uidMatch && !in_array($props['source'] ?? '', ['holiday'], true)) {
                    return false;
                }
            }

            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    (string) ($item['title'] ?? ''),
                    (string) ($props['description'] ?? ''),
                    (string) ($props['location'] ?? ''),
                    (string) ($props['notes'] ?? ''),
                    (string) ($props['user_name'] ?? ''),
                    (string) ($props['owner_name'] ?? ''),
                    $cat,
                ]));
                if (strpos($haystack, strtolower($search)) === false) {
                    return false;
                }
            }

            return true;
        }));

        $this->json($filtered);
    }

    /**
     * Create a new calendar event (supports JSON or multipart/form-data with attachments)
     */
    public function storeEvent(): void
    {
        if (!Csrf::validate()) {
            $this->json(['error' => 'Invalid CSRF token. Refresh the page and try again.'], 403);
            return;
        }

        $db = Database::getInstance();
        $user = $this->auth();
        $userId = (int) $user['id'];
        $schemaState = $this->detectSchemaState($db);
        $caps = $this->getCalendarCapabilities($db, $user);

        $data = $this->extractEventPayload();

        if ($data['title'] === '' || $data['start_datetime'] === '') {
            $this->json(['error' => 'Event title and start date/time are required.'], 422);
            return;
        }

        // Enforce role-based permissions
        $permErr = $this->validateEventWritePermission($data, $caps);
        if ($permErr !== null) {
            $this->json(['error' => $permErr], 403);
            return;
        }

        // Handle Holiday creation option directly into `holidays` table when category = holiday
        if ($data['category'] === 'holiday' && $data['sync_to_holidays']) {
            try {
                $holidayRow = [
                    'name' => $data['title'],
                    'date' => substr($data['start_datetime'], 0, 10),
                    'is_recurring' => ($data['recurrence_type'] === 'yearly') ? 1 : 0,
                ];
                if ($schemaState['holiday_extended']) {
                    $holidayRow['holiday_type'] = $data['visibility'] === 'company' ? 'company' : 'public';
                    $holidayRow['description'] = $data['description'];
                }
                $hid = $db->insert('holidays', $holidayRow);
                AuditService::log($userId, 'calendar.holiday_created', 'holidays', $hid);
                CalendarNotificationService::dispatchToUser(
                    $userId,
                    'holiday_added',
                    'Holiday Published: ' . $data['title'],
                    'Holiday scheduled on ' . substr($data['start_datetime'], 0, 10),
                    url('shared/calendar'),
                    false
                );
                $this->json(['success' => true, 'id' => 'holiday-' . $hid, 'message' => 'Holiday added to company calendar.']);
                return;
            } catch (\Throwable $e) {
                $this->json(['error' => 'Could not create holiday: ' . $e->getMessage()], 500);
                return;
            }
        }

        // Generate Jitsi video link if requested
        if ($data['auto_jitsi'] && $data['video_link'] === '') {
            $data['video_link'] = $this->generateJitsiUrl($data['title']);
        }

        try {
            $db->beginTransaction();

            $insertRow = [
                'title' => $data['title'],
                'description' => $data['description'],
                'event_type' => $this->mapCategoryToEventType($data['category']),
                'start_datetime' => $data['start_datetime'],
                'end_datetime' => $data['end_datetime'] ?: null,
                'all_day' => $data['all_day'] ? 1 : 0,
                'color' => $data['color'],
                'owner_id' => $userId,
                'group_id' => $data['group_id'] ?: null,
                'visibility' => $data['visibility'],
            ];

            if ($schemaState['calendar_extended']) {
                $insertRow = array_merge($insertRow, [
                    'category' => $data['category'],
                    'priority' => $data['priority'],
                    'status' => $data['status'],
                    'role_scope' => $data['role_scope'],
                    'created_by_role' => $caps['persona'],
                    'location' => $data['location'],
                    'video_link' => $data['video_link'],
                    'notes' => $data['notes'],
                    'timezone' => $data['timezone'],
                    'recurrence_type' => $data['recurrence_type'],
                    'recurrence_interval' => $data['recurrence_interval'],
                    'recurrence_days' => $data['recurrence_days'],
                    'recurrence_end_date' => $data['recurrence_end_date'] ?: null,
                    'recurrence_count' => $data['recurrence_count'] ?: null,
                    'project_id' => $data['project_id'] ?: null,
                ]);
            }

            $eventId = $db->insert('calendar_events', $insertRow);
            $insertRow['id'] = $eventId;

            // Sync participants
            $notifyIds = $this->syncParticipants($db, $schemaState, $eventId, $userId, $data['participant_ids'], $caps);

            // Sync reminders (for organizer & attendees)
            if ($schemaState['reminders']) {
                $reminderUsers = array_unique(array_merge([$userId], $data['participant_ids']));
                $this->syncReminders($db, $eventId, $reminderUsers, $data['reminders'], $data['notify_email'], $data['notify_push']);
            }

            // Handle uploaded attachments
            if ($schemaState['attachments'] && !empty($_FILES['attachments'])) {
                $this->handleUploadedFiles($db, $eventId, $userId, $_FILES['attachments']);
            }

            $db->commit();

            // Dispatch notifications (company/group/participants)
            if ($data['visibility'] === 'company' && $caps['can_create_company']) {
                $allActive = $db->fetchAll("SELECT id FROM users WHERE status = 'active' AND id != ?", [$userId]);
                $notifyIds = array_unique(array_merge($notifyIds, array_column($allActive, 'id')));
            } elseif ($data['visibility'] === 'group' && !empty($data['group_id'])) {
                $gMembers = $db->fetchAll("SELECT user_id FROM group_members WHERE group_id = ?", [$data['group_id']]);
                $notifyIds = array_unique(array_merge($notifyIds, array_column($gMembers, 'user_id')));
            }

            CalendarNotificationService::notifyEventAction($insertRow, 'invited', $userId, $notifyIds);
            AuditService::log($userId, 'calendar.event_created', 'calendar_events', $eventId);

            $this->json(['success' => true, 'id' => $eventId, 'message' => 'Event created successfully.']);
        } catch (\Throwable $e) {
            if ($db->getConnection()->inTransaction()) {
                $db->rollBack();
            }
            $this->json(['error' => 'Failed to create event: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update an existing calendar event
     */
    public function updateEvent(int $id): void
    {
        if (!Csrf::validate()) {
            $this->json(['error' => 'Invalid CSRF token.'], 403);
            return;
        }

        $db = Database::getInstance();
        $user = $this->auth();
        $userId = (int) $user['id'];
        $schemaState = $this->detectSchemaState($db);
        $caps = $this->getCalendarCapabilities($db, $user);

        $existing = $db->fetch("SELECT * FROM calendar_events WHERE id = ?", [$id]);
        if (!$existing) {
            $this->json(['error' => 'Event not found.'], 404);
            return;
        }

        if (!$this->canModifyCustomEvent($existing, $user, $caps)) {
            $this->json(['error' => 'You do not have permission to edit this event.'], 403);
            return;
        }

        $data = $this->extractEventPayload();
        if ($data['title'] === '' || $data['start_datetime'] === '') {
            $this->json(['error' => 'Event title and start date/time are required.'], 422);
            return;
        }

        $permErr = $this->validateEventWritePermission($data, $caps);
        if ($permErr !== null) {
            $this->json(['error' => $permErr], 403);
            return;
        }

        if ($data['auto_jitsi'] && $data['video_link'] === '') {
            $data['video_link'] = $this->generateJitsiUrl($data['title']);
        }

        try {
            $db->beginTransaction();

            $updateRow = [
                'title' => $data['title'],
                'description' => $data['description'],
                'event_type' => $this->mapCategoryToEventType($data['category']),
                'start_datetime' => $data['start_datetime'],
                'end_datetime' => $data['end_datetime'] ?: null,
                'all_day' => $data['all_day'] ? 1 : 0,
                'color' => $data['color'],
                'group_id' => $data['group_id'] ?: null,
                'visibility' => $data['visibility'],
            ];

            if ($schemaState['calendar_extended']) {
                $updateRow = array_merge($updateRow, [
                    'category' => $data['category'],
                    'priority' => $data['priority'],
                    'status' => $data['status'],
                    'role_scope' => $data['role_scope'],
                    'location' => $data['location'],
                    'video_link' => $data['video_link'],
                    'notes' => $data['notes'],
                    'timezone' => $data['timezone'],
                    'recurrence_type' => $data['recurrence_type'],
                    'recurrence_interval' => $data['recurrence_interval'],
                    'recurrence_days' => $data['recurrence_days'],
                    'recurrence_end_date' => $data['recurrence_end_date'] ?: null,
                    'recurrence_count' => $data['recurrence_count'] ?: null,
                    'project_id' => $data['project_id'] ?: null,
                ]);
            }

            $db->update('calendar_events', $updateRow, ['id' => $id]);
            $updateRow['id'] = $id;

            $existingPIds = $schemaState['participants']
                ? array_column($db->fetchAll("SELECT user_id FROM calendar_event_participants WHERE event_id = ?", [$id]), 'user_id')
                : [];

            $newInvitees = $this->syncParticipants($db, $schemaState, $id, (int) ($existing['owner_id'] ?: $userId), $data['participant_ids'], $caps);

            if ($schemaState['reminders']) {
                $reminderUsers = array_unique(array_merge([$userId], $data['participant_ids']));
                $this->syncReminders($db, $id, $reminderUsers, $data['reminders'], $data['notify_email'], $data['notify_push']);
            }

            if ($schemaState['attachments']) {
                // Remove deleted attachments if requested
                foreach ($data['remove_attachment_ids'] as $attId) {
                    $att = $db->fetch("SELECT * FROM calendar_event_attachments WHERE id = ? AND event_id = ?", [(int) $attId, $id]);
                    if ($att) {
                        $abs = dirname(__DIR__, 2) . '/' . ltrim($att['file_path'], '/');
                        if (is_file($abs)) {
                            @unlink($abs);
                        }
                        $db->delete('calendar_event_attachments', ['id' => (int) $attId]);
                    }
                }
                if (!empty($_FILES['attachments'])) {
                    $this->handleUploadedFiles($db, $id, $userId, $_FILES['attachments']);
                }
            }

            $db->commit();

            $timeChanged = ($existing['start_datetime'] !== $data['start_datetime']) || ($existing['end_datetime'] !== $data['end_datetime']);
            $allAttendees = array_unique(array_merge($existingPIds, $data['participant_ids']));
            $freshlyAdded = array_diff($newInvitees, $existingPIds);
            $updatedAttendees = array_diff($allAttendees, $freshlyAdded);

            if (!empty($freshlyAdded)) {
                CalendarNotificationService::notifyEventAction($updateRow, 'invited', $userId, $freshlyAdded);
            }
            if (!empty($updatedAttendees)) {
                $action = ($data['status'] === 'cancelled') ? 'cancelled' : ($timeChanged ? 'rescheduled' : 'updated');
                CalendarNotificationService::notifyEventAction($updateRow, $action, $userId, $updatedAttendees);
            }

            AuditService::log($userId, 'calendar.event_updated', 'calendar_events', $id);
            $this->json(['success' => true, 'message' => 'Event updated successfully.']);
        } catch (\Throwable $e) {
            if ($db->getConnection()->inTransaction()) {
                $db->rollBack();
            }
            $this->json(['error' => 'Update failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Drag-and-drop or resize rescheduling across custom events, shifts, meetings, and tasks
     */
    public function rescheduleEvent(): void
    {
        if (!Csrf::validate()) {
            $this->json(['error' => 'Invalid CSRF token.'], 403);
            return;
        }

        $db = Database::getInstance();
        $user = $this->auth();
        $userId = (int) $user['id'];
        $caps = $this->getCalendarCapabilities($db, $user);

        $rawBody = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $source   = trim((string) ($rawBody['source'] ?? ''));
        $entityId = (int) ($rawBody['entity_id'] ?? 0);
        $newStart = trim((string) ($rawBody['start'] ?? ''));
        $newEnd   = trim((string) ($rawBody['end'] ?? ''));
        $allDay   = !empty($rawBody['all_day']);

        if ($source === '' || $entityId <= 0 || $newStart === '') {
            $this->json(['error' => 'Invalid reschedule parameters.'], 422);
            return;
        }

        $startMysql = $this->normalizeDatetimeForMysql($newStart, $allDay);
        $endMysql   = $newEnd !== '' ? $this->normalizeDatetimeForMysql($newEnd, $allDay, true) : null;

        try {
            if ($source === 'calendar_event') {
                $ev = $db->fetch("SELECT * FROM calendar_events WHERE id = ?", [$entityId]);
                if (!$ev || !$this->canModifyCustomEvent($ev, $user, $caps)) {
                    $this->json(['error' => 'Permission denied to reschedule this event.'], 403);
                    return;
                }
                $db->update('calendar_events', [
                    'start_datetime' => $startMysql,
                    'end_datetime' => $endMysql,
                    'all_day' => $allDay ? 1 : 0,
                ], ['id' => $entityId]);

                $ev['start_datetime'] = $startMysql;
                $schemaState = $this->detectSchemaState($db);
                if ($schemaState['participants']) {
                    $pids = array_column($db->fetchAll("SELECT user_id FROM calendar_event_participants WHERE event_id = ?", [$entityId]), 'user_id');
                    CalendarNotificationService::notifyEventAction($ev, 'rescheduled', $userId, $pids);
                }
                AuditService::log($userId, 'calendar.event_rescheduled', 'calendar_events', $entityId);
                $this->json(['success' => true, 'message' => 'Event rescheduled.']);
                return;
            }

            if ($source === 'shift') {
                if (!$caps['can_manage_shifts']) {
                    $this->json(['error' => 'Only HR/Admin can reschedule employee shifts.'], 403);
                    return;
                }
                $shift = $db->fetch(
                    "SELECT ss.*, st.name AS shift_name FROM shift_schedules ss JOIN shift_types st ON st.id = ss.shift_type_id WHERE ss.id = ?",
                    [$entityId]
                );
                if (!$shift) {
                    $this->json(['error' => 'Shift not found.'], 404);
                    return;
                }
                $newDate = substr($startMysql, 0, 10);
                $db->update('shift_schedules', ['scheduled_date' => $newDate], ['id' => $entityId]);
                NotificationService::notify((int) $shift['user_id'], 'shift_rescheduled', 'Shift Rescheduled', "Your shift '{$shift['shift_name']}' moved to {$newDate}.", url('shared/calendar'));
                $this->json(['success' => true, 'message' => 'Shift rescheduled.']);
                return;
            }

            if ($source === 'meeting') {
                $meeting = $db->fetch("SELECT * FROM meetings WHERE id = ?", [$entityId]);
                if (!$meeting || (!$caps['can_view_all'] && (int) $meeting['scheduled_by'] !== $userId)) {
                    $this->json(['error' => 'Permission denied to reschedule this meeting.'], 403);
                    return;
                }
                $db->update('meetings', [
                    'start_datetime' => $startMysql,
                    'end_datetime' => $endMysql,
                ], ['id' => $entityId]);

                $mp = $db->fetchAll("SELECT user_id FROM meeting_participants WHERE meeting_id = ?", [$entityId]);
                CalendarNotificationService::notifyEventAction(
                    ['id' => $entityId, 'title' => $meeting['title'], 'start_datetime' => $startMysql],
                    'rescheduled',
                    $userId,
                    array_column($mp, 'user_id')
                );
                $this->json(['success' => true, 'message' => 'Meeting rescheduled.']);
                return;
            }

            if ($source === 'task') {
                $task = $db->fetch("SELECT * FROM tasks WHERE id = ?", [$entityId]);
                if (!$task || (!$caps['can_view_all'] && !$caps['can_manage_projects'] && (int) $task['created_by'] !== $userId)) {
                    $this->json(['error' => 'Permission denied to reschedule this task deadline.'], 403);
                    return;
                }
                $newDue = substr($startMysql, 0, 10);
                $db->update('tasks', ['due_date' => $newDue], ['id' => $entityId]);
                if (!empty($task['assigned_to_user_id'])) {
                    NotificationService::notify((int) $task['assigned_to_user_id'], 'task_updated', 'Task Deadline Updated', "'{$task['title']}' is now due on {$newDue}.", url('shared/calendar'));
                }
                $this->json(['success' => true, 'message' => 'Task due date updated.']);
                return;
            }

            $this->json(['error' => 'This calendar item cannot be dragged/rescheduled.'], 403);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Reschedule failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Delete event (custom calendar_events or holidays)
     */
    public function deleteEvent(int $id): void
    {
        if (!Csrf::validate()) {
            $this->json(['error' => 'Invalid CSRF token.'], 403);
            return;
        }

        $db = Database::getInstance();
        $user = $this->auth();
        $userId = (int) $user['id'];
        $caps = $this->getCalendarCapabilities($db, $user);
        $schemaState = $this->detectSchemaState($db);

        $source = (string) ($this->input('source') ?? (json_decode((string) file_get_contents('php://input'), true)['source'] ?? 'calendar_event'));

        if ($source === 'holiday') {
            if (!$caps['can_manage_holidays']) {
                $this->json(['error' => 'Permission denied to delete holidays.'], 403);
                return;
            }
            $db->delete('holidays', ['id' => $id]);
            AuditService::log($userId, 'calendar.holiday_deleted', 'holidays', $id);
            $this->json(['success' => true, 'message' => 'Holiday deleted.']);
            return;
        }

        $existing = $db->fetch("SELECT * FROM calendar_events WHERE id = ?", [$id]);
        if (!$existing) {
            $this->json(['error' => 'Event not found.'], 404);
            return;
        }

        if (!$this->canModifyCustomEvent($existing, $user, $caps)) {
            $this->json(['error' => 'You do not have permission to delete this event.'], 403);
            return;
        }

        try {
            $notifyIds = $schemaState['participants']
                ? array_column($db->fetchAll("SELECT user_id FROM calendar_event_participants WHERE event_id = ?", [$id]), 'user_id')
                : [];

            if ($schemaState['attachments']) {
                foreach ($db->fetchAll("SELECT file_path FROM calendar_event_attachments WHERE event_id = ?", [$id]) as $att) {
                    $abs = dirname(__DIR__, 2) . '/' . ltrim($att['file_path'], '/');
                    if (is_file($abs)) {
                        @unlink($abs);
                    }
                }
            }

            $db->delete('calendar_events', ['id' => $id]);
            if (!empty($notifyIds)) {
                CalendarNotificationService::notifyEventAction($existing, 'cancelled', $userId, $notifyIds);
            }
            AuditService::log($userId, 'calendar.event_deleted', 'calendar_events', $id);
            $this->json(['success' => true, 'message' => 'Event deleted and participants notified.']);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Failed to delete event: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Participant RSVP update (`accepted`, `declined`, `maybe`)
     */
    public function rsvpEvent(int $id): void
    {
        if (!Csrf::validate()) {
            $this->json(['error' => 'Invalid CSRF token.'], 403);
            return;
        }

        $db = Database::getInstance();
        $user = $this->auth();
        $userId = (int) $user['id'];
        $schemaState = $this->detectSchemaState($db);

        if (!$schemaState['participants']) {
            $this->json(['error' => 'Please import calendar_upgrade.sql in phpMyAdmin to enable RSVP tracking.'], 400);
            return;
        }

        $body = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $status = (string) ($body['rsvp_status'] ?? 'accepted');
        $note   = trim((string) ($body['response_note'] ?? ''));
        if (!in_array($status, ['accepted', 'declined', 'maybe'], true)) {
            $this->json(['error' => 'Invalid RSVP status.'], 422);
            return;
        }

        $ev = $db->fetch("SELECT * FROM calendar_events WHERE id = ?", [$id]);
        if (!$ev) {
            $this->json(['error' => 'Event not found.'], 404);
            return;
        }

        $existingP = $db->fetch("SELECT id FROM calendar_event_participants WHERE event_id = ? AND user_id = ?", [$id, $userId]);
        if ($existingP) {
            $db->update('calendar_event_participants', [
                'rsvp_status' => $status,
                'response_note' => $note ?: null,
                'responded_at' => date('Y-m-d H:i:s'),
            ], ['id' => (int) $existingP['id']]);
        } else {
            $db->insert('calendar_event_participants', [
                'event_id' => $id,
                'user_id' => $userId,
                'participant_role' => 'attendee',
                'rsvp_status' => $status,
                'response_note' => $note ?: null,
                'responded_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if (!empty($ev['owner_id']) && (int) $ev['owner_id'] !== $userId) {
            CalendarNotificationService::notifyEventAction(
                $ev,
                'rsvp',
                $userId,
                [(int) $ev['owner_id']],
                "{$user['name']} responded '" . ucfirst($status) . "' to '{$ev['title']}'."
            );
        }

        $this->json(['success' => true, 'rsvp_status' => $status]);
    }

    /**
     * Check participant availability / scheduling conflicts for a proposed window
     */
    public function checkAvailability(): void
    {
        $db = Database::getInstance();
        $userIdsRaw = (string) $this->input('user_ids', '');
        $start = trim((string) $this->input('start', ''));
        $end   = trim((string) $this->input('end', ''));
        $excludeEventId = (int) $this->input('exclude_event_id', 0);

        $userIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $userIdsRaw)))));
        if (empty($userIds) || $start === '') {
            $this->json(['availability' => []]);
            return;
        }

        $startDt = $this->normalizeDatetimeForMysql($start, false);
        $endDt   = $end !== '' ? $this->normalizeDatetimeForMysql($end, false, true) : date('Y-m-d H:i:s', strtotime($startDt . ' +1 hour'));
        $dateOnly = substr($startDt, 0, 10);

        $results = [];
        $schemaState = $this->detectSchemaState($db);

        foreach ($userIds as $uid) {
            $u = $db->fetch("SELECT id, name FROM users WHERE id = ?", [$uid]);
            if (!$u) {
                continue;
            }
            $conflicts = [];

            // Leave check
            $leaves = $db->fetchAll(
                "SELECT leave_type, status FROM leave_requests WHERE user_id = ? AND status = 'approved' AND start_date <= ? AND end_date >= ?",
                [$uid, $dateOnly, $dateOnly]
            );
            foreach ($leaves as $lv) {
                $conflicts[] = 'On ' . leaveTypeLabel($lv['leave_type']) . ' Leave';
            }

            // Meetings check
            $mtgs = $db->fetchAll(
                "SELECT m.title FROM meetings m
                 JOIN meeting_participants mp ON mp.meeting_id = m.id
                 WHERE mp.user_id = ? AND mp.rsvp_status != 'declined' AND m.status != 'cancelled'
                   AND m.start_datetime < ? AND COALESCE(m.end_datetime, DATE_ADD(m.start_datetime, INTERVAL 1 HOUR)) > ?",
                [$uid, $endDt, $startDt]
            );
            foreach ($mtgs as $m) {
                $conflicts[] = 'Meeting: ' . $m['title'];
            }

            // Calendar events check
            if ($schemaState['participants']) {
                $cevs = $db->fetchAll(
                    "SELECT DISTINCT e.title FROM calendar_events e
                     LEFT JOIN calendar_event_participants p ON p.event_id = e.id AND p.user_id = ?
                     WHERE e.id != ? AND e.all_day = 0 AND e.status != 'cancelled'
                       AND (e.owner_id = ? OR (p.user_id IS NOT NULL AND p.rsvp_status != 'declined'))
                       AND e.start_datetime < ? AND COALESCE(e.end_datetime, DATE_ADD(e.start_datetime, INTERVAL 1 HOUR)) > ?",
                    [$uid, $excludeEventId, $uid, $endDt, $startDt]
                );
                foreach ($cevs as $ce) {
                    $conflicts[] = 'Event: ' . $ce['title'];
                }
            }

            $results[] = [
                'user_id' => $uid,
                'name' => $u['name'],
                'status' => empty($conflicts) ? 'available' : 'busy',
                'conflicts' => $conflicts,
            ];
        }

        $this->json(['availability' => $results]);
    }

    /**
     * Create a calendar task: EVERY user can create private personal tasks (visible & editable only to them);
     * Admin / Project Manager may also assign tasks to other employees.
     */
    public function storeTask(): void
    {
        if (!Csrf::validate()) {
            $this->json(['error' => 'Invalid CSRF token.'], 403);
            return;
        }

        $db = Database::getInstance();
        $user = $this->auth();
        $userId = (int) $user['id'];
        $schemaState = $this->detectSchemaState($db);
        $caps = $this->getCalendarCapabilities($db, $user);

        $body = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $title = trim((string) ($body['title'] ?? ''));
        $dueDate = trim((string) ($body['due_date'] ?? date('Y-m-d')));
        $priority = in_array($body['priority'] ?? '', ['low', 'medium', 'high', 'urgent'], true) ? $body['priority'] : 'medium';
        $description = trim((string) ($body['description'] ?? ''));
        $assigneeId = !empty($body['assigned_to_user_id']) ? (int) $body['assigned_to_user_id'] : 0;
        $isPrivate = !isset($body['is_private']) || !empty($body['is_private']) || $assigneeId === 0 || $assigneeId === $userId;

        if ($title === '' || $dueDate === '') {
            $this->json(['error' => 'Task title and due date are required.'], 422);
            return;
        }

        $canAssignOthers = in_array('admin', $caps['roles'], true) || $caps['can_manage_projects'];

        try {
            // If assigning to another team member (and authorized), insert into shared `tasks` table
            if (!$isPrivate && $assigneeId > 0 && $assigneeId !== $userId && $canAssignOthers) {
                $taskId = $db->insert('tasks', [
                    'title' => $title,
                    'description' => $description ?: null,
                    'assigned_to_user_id' => $assigneeId,
                    'created_by' => $userId,
                    'priority' => $priority,
                    'due_date' => substr($dueDate, 0, 10),
                    'status' => 'todo',
                ]);
                NotificationService::notify($assigneeId, 'task_assigned', 'New Task Assigned', "{$title} (Due: {$dueDate})", url('shared/calendar'));
                AuditService::log($userId, 'calendar.task_assigned', 'tasks', $taskId);
                $this->json(['success' => true, 'id' => 'task-' . $taskId, 'message' => 'Task assigned and added to calendar.']);
                return;
            }

            // Personal Private Task in `calendar_events` (visibility = 'self' -> strictly private to owner)
            $rawColor = trim((string) ($body['color'] ?? ''));
            $color = preg_match('/^#[0-9a-fA-F]{6}$/', $rawColor)
                ? $rawColor
                : ($priority === 'urgent' ? '#dc2626' : ($priority === 'high' ? '#ef4444' : '#ea580c'));
            $row = [
                'title' => $title,
                'description' => $description,
                'event_type' => 'deadline',
                'start_datetime' => substr($dueDate, 0, 10) . ' 09:00:00',
                'end_datetime' => substr($dueDate, 0, 10) . ' 10:00:00',
                'all_day' => 1,
                'color' => $color,
                'owner_id' => $userId,
                'group_id' => null,
                'visibility' => 'self',
            ];
            if ($schemaState['calendar_extended']) {
                $row = array_merge($row, [
                    'category' => 'task',
                    'priority' => $priority,
                    'status' => 'scheduled',
                    'role_scope' => 'employee',
                    'created_by_role' => $caps['persona'],
                    'timezone' => 'Asia/Colombo',
                ]);
            }
            $eventId = $db->insert('calendar_events', $row);
            AuditService::log($userId, 'calendar.personal_task_created', 'calendar_events', $eventId);
            $this->json(['success' => true, 'id' => 'event-' . $eventId, 'message' => 'Private personal task created!']);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Could not save task: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Save personal timezone, default view, and notification preferences
     */
    public function savePreferences(): void
    {
        if (!Csrf::validate()) {
            $this->json(['error' => 'Invalid CSRF token.'], 403);
            return;
        }

        $db = Database::getInstance();
        $userId = (int) $this->auth()['id'];
        $schemaState = $this->detectSchemaState($db);

        if (!$schemaState['preferences']) {
            $this->json(['success' => true, 'message' => 'Session preferences updated (import calendar_upgrade.sql to persist across logins).']);
            return;
        }

        $body = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $tz = $this->sanitizeTimezone((string) ($body['timezone'] ?? 'Asia/Colombo'));
        $view = in_array($body['default_view'] ?? '', ['timeline', 'dayGridMonth', 'timeGridWeek', 'timeGridDay', 'listWeek'], true)
            ? $body['default_view']
            : 'timeline';
        $defMin = max(5, (int) ($body['default_reminder_minutes'] ?? 15));
        $emailNotif = !empty($body['email_notifications']) ? 1 : 0;
        $pushNotif  = !empty($body['push_notifications']) ? 1 : 0;
        $inAppNotif = array_key_exists('in_app_notifications', $body) ? (!empty($body['in_app_notifications']) ? 1 : 0) : 1;

        $db->query(
            "INSERT INTO calendar_user_preferences
              (user_id, timezone, default_view, default_reminder_minutes, email_notifications, push_notifications, in_app_notifications)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
              timezone = VALUES(timezone),
              default_view = VALUES(default_view),
              default_reminder_minutes = VALUES(default_reminder_minutes),
              email_notifications = VALUES(email_notifications),
              push_notifications = VALUES(push_notifications),
              in_app_notifications = VALUES(in_app_notifications)",
            [$userId, $tz, $view, $defMin, $emailNotif, $pushNotif, $inAppNotif]
        );

        $this->json(['success' => true, 'message' => 'Calendar preferences saved.']);
    }

    /**
     * Admin-only: Get or update calendar role permissions
     */
    public function permissions(): void
    {
        $db = Database::getInstance();
        $user = $this->auth();
        $caps = $this->getCalendarCapabilities($db, $user);

        if (!$caps['can_manage_permissions'] && activeRole() !== 'admin') {
            $this->json(['error' => 'Only Administrators can manage calendar permissions.'], 403);
            return;
        }

        $schemaState = $this->detectSchemaState($db);
        if (!$schemaState['permissions']) {
            $this->json([
                'upgrade_required' => true,
                'permissions' => array_values($this->defaultRoleMatrix()),
            ]);
            return;
        }

        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!Csrf::validate()) {
                $this->json(['error' => 'Invalid CSRF token.'], 403);
                return;
            }
            $body = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
            $matrix = $body['permissions'] ?? [];
            $validRoles = ['admin', 'hr', 'project_manager', 'accountant', 'employee'];

            foreach ($matrix as $row) {
                $rk = (string) ($row['role_key'] ?? '');
                if (!in_array($rk, $validRoles, true)) {
                    continue;
                }
                // Keep admin safeguards active
                if ($rk === 'admin') {
                    $row['can_view_all'] = 1;
                    $row['can_manage_permissions'] = 1;
                }
                $db->update('calendar_role_permissions', [
                    'can_view_all' => !empty($row['can_view_all']) ? 1 : 0,
                    'can_create_company' => !empty($row['can_create_company']) ? 1 : 0,
                    'can_manage_holidays' => !empty($row['can_manage_holidays']) ? 1 : 0,
                    'can_manage_shifts' => !empty($row['can_manage_shifts']) ? 1 : 0,
                    'can_manage_leave' => !empty($row['can_manage_leave']) ? 1 : 0,
                    'can_manage_projects' => !empty($row['can_manage_projects']) ? 1 : 0,
                    'can_manage_payroll' => !empty($row['can_manage_payroll']) ? 1 : 0,
                    'can_manage_permissions' => !empty($row['can_manage_permissions']) ? 1 : 0,
                    'can_invite_anyone' => !empty($row['can_invite_anyone']) ? 1 : 0,
                    'updated_by' => (int) $user['id'],
                ], ['role_key' => $rk]);
            }

            AuditService::log((int) $user['id'], 'calendar.permissions_updated', 'calendar_role_permissions');
            $this->json(['success' => true, 'message' => 'Role permissions saved.']);
            return;
        }

        $rows = $db->fetchAll("SELECT * FROM calendar_role_permissions ORDER BY FIELD(role_key,'admin','hr','project_manager','accountant','employee')");
        $this->json(['upgrade_required' => false, 'permissions' => $rows]);
    }

    /**
     * Poll due calendar reminders (called periodically by UI)
     */
    public function pollReminders(): void
    {
        $userId = (int) $this->auth()['id'];
        $pushAlerts = CalendarNotificationService::processDueReminders($userId);
        $unread = (int) Database::getInstance()->fetchColumn(
            "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
            [$userId]
        );
        $this->json(['push_alerts' => $pushAlerts, 'unread_count' => $unread]);
    }

    /**
     * Download an attached calendar file safely (checks access)
     */
    public function serveAttachment(int $id): void
    {
        $db = Database::getInstance();
        $user = $this->auth();
        $schemaState = $this->detectSchemaState($db);

        if (!$schemaState['attachments']) {
            http_response_code(404);
            die('Attachment not available.');
        }

        $att = $db->fetch(
            "SELECT a.*, e.owner_id, e.visibility, e.group_id, e.role_scope
             FROM calendar_event_attachments a
             JOIN calendar_events e ON e.id = a.event_id
             WHERE a.id = ?",
            [$id]
        );

        if (!$att) {
            http_response_code(404);
            die('Attachment not found.');
        }

        $caps = $this->getCalendarCapabilities($db, $user);
        if (!$this->canViewCustomEvent($db, $att, (int) $att['event_id'], $user, $caps, $schemaState)) {
            http_response_code(403);
            die('Access denied.');
        }

        $absPath = dirname(__DIR__, 2) . '/' . ltrim($att['file_path'], '/');
        if (!is_file($absPath)) {
            http_response_code(404);
            die('File missing from storage.');
        }

        $mime = $att['mime_type'] ?: 'application/octet-stream';
        $safeName = str_replace(['"', "\r", "\n"], '', (string) $att['original_name']);
        header("Content-Type: {$mime}");
        header("Content-Length: " . filesize($absPath));
        header("Content-Disposition: attachment; filename=\"{$safeName}\"");
        readfile($absPath);
        exit;
    }

    // =========================================================
    // INTERNAL HELPERS
    // =========================================================

    private function detectSchemaState(Database $db): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $hasCol = function (string $table, string $col) use ($db): bool {
            try {
                return !empty($db->fetchAll("SHOW COLUMNS FROM `{$table}` LIKE '{$col}'"));
            } catch (\Throwable $e) {
                return false;
            }
        };
        $hasTbl = function (string $table) use ($db): bool {
            try {
                return !empty($db->fetchAll("SHOW TABLES LIKE '{$table}'"));
            } catch (\Throwable $e) {
                return false;
            }
        };

        $cached = [
            'calendar_extended' => $hasCol('calendar_events', 'recurrence_type'),
            'holiday_extended' => $hasCol('holidays', 'holiday_type'),
            'participants' => $hasTbl('calendar_event_participants'),
            'attachments' => $hasTbl('calendar_event_attachments'),
            'reminders' => $hasTbl('calendar_event_reminders'),
            'permissions' => $hasTbl('calendar_role_permissions'),
            'preferences' => $hasTbl('calendar_user_preferences'),
        ];
        $cached['full_upgrade'] = $cached['calendar_extended'] && $cached['participants'] && $cached['reminders'] && $cached['permissions'];
        return $cached;
    }

    private function defaultRoleMatrix(): array
    {
        return [
            'admin' => [
                'role_key' => 'admin', 'can_view_all' => 1, 'can_create_company' => 1, 'can_manage_holidays' => 1,
                'can_manage_shifts' => 1, 'can_manage_leave' => 1, 'can_manage_projects' => 1, 'can_manage_payroll' => 1,
                'can_manage_permissions' => 1, 'can_invite_anyone' => 1,
                'allowed_categories' => 'company,holiday,shift,attendance,interview,onboarding,leave,project,sprint,milestone,task,payroll,salary,payment,financial_report,audit,meeting,personal,custom',
            ],
            'hr' => [
                'role_key' => 'hr', 'can_view_all' => 1, 'can_create_company' => 1, 'can_manage_holidays' => 1,
                'can_manage_shifts' => 1, 'can_manage_leave' => 1, 'can_manage_projects' => 0, 'can_manage_payroll' => 0,
                'can_manage_permissions' => 0, 'can_invite_anyone' => 1,
                'allowed_categories' => 'company,holiday,shift,attendance,interview,onboarding,leave,meeting,personal,custom',
            ],
            'project_manager' => [
                'role_key' => 'project_manager', 'can_view_all' => 0, 'can_create_company' => 0, 'can_manage_holidays' => 0,
                'can_manage_shifts' => 0, 'can_manage_leave' => 0, 'can_manage_projects' => 1, 'can_manage_payroll' => 0,
                'can_manage_permissions' => 0, 'can_invite_anyone' => 1,
                'allowed_categories' => 'project,sprint,milestone,task,deadline,meeting,personal,custom',
            ],
            'accountant' => [
                'role_key' => 'accountant', 'can_view_all' => 0, 'can_create_company' => 0, 'can_manage_holidays' => 0,
                'can_manage_shifts' => 0, 'can_manage_leave' => 0, 'can_manage_projects' => 0, 'can_manage_payroll' => 1,
                'can_manage_permissions' => 0, 'can_invite_anyone' => 1,
                'allowed_categories' => 'payroll,salary,payment,financial_report,audit,deadline,meeting,personal,custom',
            ],
            'employee' => [
                'role_key' => 'employee', 'can_view_all' => 0, 'can_create_company' => 0, 'can_manage_holidays' => 0,
                'can_manage_shifts' => 0, 'can_manage_leave' => 0, 'can_manage_projects' => 0, 'can_manage_payroll' => 0,
                'can_manage_permissions' => 0, 'can_invite_anyone' => 0,
                'allowed_categories' => 'personal,task,meeting,custom',
            ],
        ];
    }

    private function getCalendarCapabilities(Database $db, array $user): array
    {
        $userId = (int) $user['id'];
        $roles = array_unique(array_merge([(string) ($user['role'] ?? 'employee')], userRoles(), [activeRole()]));

        $managedGroups = $db->fetchAll("SELECT id FROM `groups` WHERE manager_id = ?", [$userId]);
        $managedGroupIds = array_column($managedGroups, 'id');
        if (!empty($managedGroupIds)) {
            $roles[] = 'project_manager';
        }

        $memberGroups = $db->fetchAll("SELECT group_id FROM group_members WHERE user_id = ?", [$userId]);
        $memberGroupIds = array_column($memberGroups, 'group_id');

        $matrix = $this->defaultRoleMatrix();
        try {
            if (!empty($db->fetchAll("SHOW TABLES LIKE 'calendar_role_permissions'"))) {
                foreach ($db->fetchAll("SELECT * FROM calendar_role_permissions") as $r) {
                    $matrix[$r['role_key']] = $r;
                }
            }
        } catch (\Throwable $e) {
        }

        // Aggregate permissions across all roles held by the user
        $agg = [
            'can_view_all' => false,
            'can_create_company' => false,
            'can_manage_holidays' => false,
            'can_manage_shifts' => false,
            'can_manage_leave' => false,
            'can_manage_projects' => false,
            'can_manage_payroll' => false,
            'can_manage_permissions' => false,
            'can_invite_anyone' => false,
            'allowed_categories' => ['personal', 'meeting', 'custom'],
        ];

        $boolKeys = [
            'can_view_all', 'can_create_company', 'can_manage_holidays', 'can_manage_shifts',
            'can_manage_leave', 'can_manage_projects', 'can_manage_payroll', 'can_manage_permissions', 'can_invite_anyone'
        ];

        foreach ($roles as $rKey) {
            if (!isset($matrix[$rKey])) {
                continue;
            }
            $row = $matrix[$rKey];
            foreach ($boolKeys as $bk) {
                if (!empty($row[$bk])) {
                    $agg[$bk] = true;
                }
            }
            if (!empty($row['allowed_categories'])) {
                $cats = array_filter(array_map('trim', explode(',', (string) $row['allowed_categories'])));
                $agg['allowed_categories'] = array_values(array_unique(array_merge($agg['allowed_categories'], $cats)));
            }
        }

        $active = activeRole();
        $persona = $active;
        if ($active === 'employee' && !empty($managedGroupIds)) {
            $persona = 'project_manager';
        }
        if ($active === 'project_manager' || in_array('project_manager', $roles, true) && $active !== 'admin' && $active !== 'hr' && $active !== 'accountant') {
            $persona = 'project_manager';
        }

        $agg['roles'] = array_values(array_unique($roles));
        $agg['persona'] = $persona;
        $agg['managed_group_ids'] = array_map('intval', $managedGroupIds);
        $agg['member_group_ids'] = array_map('intval', array_unique(array_merge($memberGroupIds, $managedGroupIds)));
        return $agg;
    }

    private function formatHolidayEvent(array $h, string $dateStr, array $caps): array
    {
        $hType = $h['holiday_type'] ?? 'public';
        $color = $hType === 'company' ? '#0ea5e9' : ($hType === 'observance' ? '#14b8a6' : '#ef4444');
        return [
            'id' => 'holiday-' . $h['id'] . '-' . $dateStr,
            'title' => ($hType === 'company' ? 'Company Day: ' : 'Holiday: ') . $h['name'],
            'start' => $dateStr,
            'allDay' => true,
            'color' => $color,
            'editable' => false,
            'extendedProps' => [
                'source' => 'holiday',
                'entity_id' => (int) $h['id'],
                'type' => 'holiday',
                'category' => 'holiday',
                'holiday_type' => $hType,
                'priority' => 'high',
                'status' => 'scheduled',
                'role_scope' => 'all',
                'description' => !empty($h['description']) ? $h['description'] : ucfirst($hType) . ' Holiday' . ($h['is_recurring'] ? ' (Annual)' : ''),
                'can_edit' => false,
                'can_delete' => $caps['can_manage_holidays'],
            ],
        ];
    }

    private function fetchAccessibleCustomEvents(
        Database $db,
        array $user,
        array $caps,
        array $schemaState,
        string $rangeStartDt,
        string $rangeEndDt
    ): array {
        $userId = (int) $user['id'];
        $sql = "SELECT e.*, u.name AS owner_name
                FROM calendar_events e
                LEFT JOIN users u ON e.owner_id = u.id
                WHERE (
                    e.start_datetime BETWEEN ? AND ?
                    OR (e.end_datetime IS NOT NULL AND e.start_datetime <= ? AND e.end_datetime >= ?)";
        $params = [$rangeStartDt, $rangeEndDt, $rangeEndDt, $rangeStartDt];

        if ($schemaState['calendar_extended']) {
            $sql .= " OR (e.recurrence_type != 'none' AND e.start_datetime <= ? AND (e.recurrence_end_date IS NULL OR e.recurrence_end_date >= ?))";
            $params[] = $rangeEndDt;
            $params[] = substr($rangeStartDt, 0, 10);
        }
        $sql .= ")";

        if (!$caps['can_view_all']) {
            $conds = ["e.visibility = 'company'", "e.owner_id = ?"];
            $params[] = $userId;

            if ($schemaState['calendar_extended']) {
                $conds[] = "(e.visibility != 'self' AND e.role_scope = 'all')";
                foreach ($caps['roles'] as $r) {
                    $conds[] = "(e.visibility != 'self' AND e.role_scope = ?)";
                    $params[] = $r;
                }
            }
            if (!empty($caps['member_group_ids'])) {
                $inG = implode(',', array_map('intval', $caps['member_group_ids']));
                $conds[] = "(e.visibility = 'group' AND e.group_id IN ({$inG}))";
            }
            if ($schemaState['participants']) {
                $conds[] = "e.id IN (SELECT event_id FROM calendar_event_participants WHERE user_id = ?)";
                $params[] = $userId;
            }
            $sql .= " AND (" . implode(' OR ', $conds) . ")";
        } else {
            // Even Admin/HR with can_view_all cannot see another user's strictly private ('self') schedules/tasks
            if ($schemaState['participants']) {
                $sql .= " AND (e.visibility != 'self' OR e.owner_id = ? OR e.id IN (SELECT event_id FROM calendar_event_participants WHERE user_id = ?))";
                $params[] = $userId;
                $params[] = $userId;
            } else {
                $sql .= " AND (e.visibility != 'self' OR e.owner_id = ?)";
                $params[] = $userId;
            }
        }

        $sql .= " ORDER BY e.start_datetime ASC";
        return $db->fetchAll($sql, $params);
    }

    private function expandOccurrences(array $ev, string $rangeStartDate, string $rangeEndDate): array
    {
        $recType = $ev['recurrence_type'] ?? 'none';
        $baseStart = (string) $ev['start_datetime'];
        $baseEnd = !empty($ev['end_datetime']) ? (string) $ev['end_datetime'] : null;

        if ($recType === 'none' || $recType === '') {
            return [['start' => $baseStart, 'end' => $baseEnd]];
        }

        $startTs = strtotime($baseStart);
        if (!$startTs) {
            return [['start' => $baseStart, 'end' => $baseEnd]];
        }
        $duration = $baseEnd ? max(0, strtotime($baseEnd) - $startTs) : 0;
        $interval = max(1, (int) ($ev['recurrence_interval'] ?? 1));
        $recEndTs = !empty($ev['recurrence_end_date']) ? strtotime($ev['recurrence_end_date'] . ' 23:59:59') : strtotime($rangeEndDate . ' 23:59:59');
        $limitEndTs = min(strtotime($rangeEndDate . ' 23:59:59'), $recEndTs);
        $rangeStartTs = strtotime($rangeStartDate . ' 00:00:00');
        $maxCount = !empty($ev['recurrence_count']) ? (int) $ev['recurrence_count'] : 180;

        $allowedDays = [];
        if (!empty($ev['recurrence_days'])) {
            $allowedDays = array_filter(array_map('intval', explode(',', (string) $ev['recurrence_days'])));
        }

        $out = [];
        $count = 0;
        $guard = 0;
        $cursor = $startTs;
        $timeOfDay = date('H:i:s', $startTs);

        if ($recType === 'custom' && !empty($allowedDays)) {
            // Walk day by day for selected ISO weekdays (`1`=Mon .. `7`=Sun) respecting weekly interval
            $baseWeekStart = strtotime('monday this week', $startTs);
            $dayCursor = $startTs;
            while ($dayCursor <= $limitEndTs && $guard < 750 && count($out) < $maxCount) {
                $guard++;
                $isoDow = (int) date('N', $dayCursor);
                $curWeekStart = strtotime('monday this week', $dayCursor);
                $weeksDiff = (int) round(($curWeekStart - $baseWeekStart) / 604800);
                if ($weeksDiff % $interval === 0 && in_array($isoDow, $allowedDays, true)) {
                    $count++;
                    $occStartTs = strtotime(date('Y-m-d', $dayCursor) . ' ' . $timeOfDay);
                    if ($occStartTs >= $rangeStartTs || ($occStartTs + $duration) >= $rangeStartTs) {
                        $out[] = [
                            'start' => date('Y-m-d H:i:s', $occStartTs),
                            'end' => $duration > 0 ? date('Y-m-d H:i:s', $occStartTs + $duration) : null,
                        ];
                    }
                }
                $dayCursor = strtotime('+1 day', $dayCursor);
            }
            return $out ?: [['start' => $baseStart, 'end' => $baseEnd]];
        }

        while ($cursor <= $limitEndTs && $guard < 365 && $count < $maxCount) {
            $guard++;
            $count++;
            if ($cursor >= $rangeStartTs || ($cursor + $duration) >= $rangeStartTs) {
                $out[] = [
                    'start' => date('Y-m-d H:i:s', $cursor),
                    'end' => $duration > 0 ? date('Y-m-d H:i:s', $cursor + $duration) : null,
                ];
            }
            if ($recType === 'daily') {
                $cursor = strtotime("+{$interval} days", $cursor);
            } elseif ($recType === 'weekly' || $recType === 'custom') {
                $cursor = strtotime("+{$interval} weeks", $cursor);
            } elseif ($recType === 'monthly') {
                $cursor = strtotime("+{$interval} months", $cursor);
            } elseif ($recType === 'yearly') {
                $cursor = strtotime("+{$interval} years", $cursor);
            } else {
                break;
            }
        }

        return $out;
    }

    private function extractEventPayload(): array
    {
        $isJson = stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
        $src = $isJson ? (json_decode((string) file_get_contents('php://input'), true) ?: []) : $_POST;

        $allDay = !empty($src['all_day']);
        $startRaw = trim((string) ($src['start_datetime'] ?? ($src['start'] ?? '')));
        $endRaw   = trim((string) ($src['end_datetime'] ?? ($src['end'] ?? '')));

        $participants = $src['participant_ids'] ?? [];
        if (is_string($participants)) {
            $participants = array_filter(array_map('intval', explode(',', $participants)));
        } elseif (is_array($participants)) {
            $participants = array_filter(array_map('intval', $participants));
        }

        $reminders = $src['reminders'] ?? [];
        if (is_string($reminders)) {
            $reminders = array_filter(array_map('intval', explode(',', $reminders)));
        } elseif (is_array($reminders)) {
            $reminders = array_filter(array_map('intval', $reminders));
        }

        $recDays = $src['recurrence_days'] ?? '';
        if (is_array($recDays)) {
            $recDays = implode(',', array_filter(array_map('intval', $recDays)));
        }

        $removeAtt = $src['remove_attachment_ids'] ?? [];
        if (is_string($removeAtt)) {
            $removeAtt = array_filter(array_map('intval', explode(',', $removeAtt)));
        }

        $category = trim((string) ($src['category'] ?? ($src['event_type'] ?? 'personal')));
        $priority = in_array($src['priority'] ?? '', ['low', 'medium', 'high', 'urgent'], true) ? $src['priority'] : 'medium';
        $status   = in_array($src['status'] ?? '', ['scheduled', 'tentative', 'cancelled', 'completed'], true) ? $src['status'] : 'scheduled';
        $vis      = in_array($src['visibility'] ?? '', ['self', 'group', 'company'], true) ? $src['visibility'] : 'self';
        $roleScope = in_array($src['role_scope'] ?? '', ['all', 'admin', 'hr', 'project_manager', 'accountant', 'employee'], true)
            ? $src['role_scope']
            : 'employee';
        $recType = in_array($src['recurrence_type'] ?? '', ['none', 'daily', 'weekly', 'monthly', 'yearly', 'custom'], true)
            ? $src['recurrence_type']
            : 'none';

        return [
            'title' => trim((string) ($src['title'] ?? '')),
            'description' => trim((string) ($src['description'] ?? '')),
            'category' => $category,
            'priority' => $priority,
            'status' => $status,
            'start_datetime' => $this->normalizeDatetimeForMysql($startRaw, $allDay),
            'end_datetime' => $endRaw !== '' ? $this->normalizeDatetimeForMysql($endRaw, $allDay) : '',
            'all_day' => $allDay,
            'color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($src['color'] ?? '')) ? $src['color'] : $this->defaultColorForCategory($category),
            'visibility' => $vis,
            'role_scope' => $roleScope,
            'group_id' => !empty($src['group_id']) ? (int) $src['group_id'] : null,
            'project_id' => !empty($src['project_id']) ? (int) $src['project_id'] : null,
            'location' => trim((string) ($src['location'] ?? '')),
            'video_link' => trim((string) ($src['video_link'] ?? '')),
            'auto_jitsi' => !empty($src['auto_jitsi']),
            'notes' => trim((string) ($src['notes'] ?? '')),
            'timezone' => $this->sanitizeTimezone((string) ($src['timezone'] ?? 'Asia/Colombo')),
            'recurrence_type' => $recType,
            'recurrence_interval' => max(1, (int) ($src['recurrence_interval'] ?? 1)),
            'recurrence_days' => trim((string) $recDays),
            'recurrence_end_date' => trim((string) ($src['recurrence_end_date'] ?? '')),
            'recurrence_count' => !empty($src['recurrence_count']) ? max(1, (int) $src['recurrence_count']) : null,
            'participant_ids' => array_values(array_unique($participants)),
            'reminders' => array_values(array_unique($reminders)),
            'notify_email' => !array_key_exists('notify_email', $src) || !empty($src['notify_email']),
            'notify_push' => !array_key_exists('notify_push', $src) || !empty($src['notify_push']),
            'sync_to_holidays' => !empty($src['sync_to_holidays']),
            'remove_attachment_ids' => is_array($removeAtt) ? $removeAtt : [],
        ];
    }

    private function validateEventWritePermission(array $data, array $caps): ?string
    {
        if (in_array('admin', $caps['roles'], true)) {
            return null;
        }
        $cat = $data['category'];

        // Every user can create personal tasks, personal schedules, meetings, or custom private events for themselves
        if ($data['visibility'] === 'self' && in_array($cat, ['personal', 'task', 'meeting', 'custom'], true)) {
            return null;
        }

        if ($cat === 'holiday' && !$caps['can_manage_holidays']) {
            return 'You do not have permission to manage public or company holidays.';
        }
        if (in_array($cat, ['shift', 'attendance', 'interview', 'onboarding', 'leave'], true)
            && !$caps['can_manage_shifts'] && !$caps['can_manage_leave'] && !in_array('hr', $caps['roles'], true)) {
            return 'HR or Admin permissions are required to schedule HR, shift, interview, or onboarding events.';
        }
        if (in_array($cat, ['payroll', 'salary', 'payment', 'financial_report', 'audit'], true)
            && !$caps['can_manage_payroll']) {
            return 'Accountant or Admin permissions are required for payroll, payment, and audit schedules.';
        }
        if (in_array($cat, ['project', 'sprint', 'milestone'], true)
            && !$caps['can_manage_projects']) {
            return 'Project Manager or Admin permissions are required for project milestones and sprints.';
        }
        if ($data['visibility'] === 'company' && !$caps['can_create_company']) {
            return 'You do not have permission to broadcast company-wide calendar events.';
        }
        return null;
    }

    private function canModifyCustomEvent(array $ev, array $user, array $caps): bool
    {
        $userId = (int) $user['id'];
        // Private ('self') schedules/tasks can ONLY be edited/rescheduled/deleted by their creator
        if (($ev['visibility'] ?? 'self') === 'self') {
            return (int) ($ev['owner_id'] ?? 0) === $userId;
        }
        if (in_array('admin', $caps['roles'], true)) {
            return true;
        }
        if ((int) ($ev['owner_id'] ?? 0) === $userId) {
            return true;
        }
        $cat = $ev['category'] ?? $ev['event_type'] ?? '';
        if (in_array('hr', $caps['roles'], true) && in_array($cat, ['company', 'holiday', 'shift', 'attendance', 'interview', 'onboarding', 'leave'], true)) {
            return true;
        }
        if ($caps['can_manage_payroll'] && in_array($cat, ['payroll', 'salary', 'payment', 'financial_report', 'audit'], true)) {
            return true;
        }
        if ($caps['can_manage_projects'] && !empty($ev['group_id']) && in_array((int) $ev['group_id'], $caps['managed_group_ids'], true)) {
            return true;
        }
        return false;
    }

    private function canViewCustomEvent(Database $db, array $ev, int $eventId, array $user, array $caps, array $schemaState): bool
    {
        $userId = (int) $user['id'];
        // Strict privacy: private ('self') events are only visible to owner or explicitly invited attendees
        if (($ev['visibility'] ?? 'self') === 'self') {
            if ((int) ($ev['owner_id'] ?? 0) === $userId) {
                return true;
            }
            if ($schemaState['participants']) {
                return (bool) $db->fetch("SELECT id FROM calendar_event_participants WHERE event_id = ? AND user_id = ?", [$eventId, $userId]);
            }
            return false;
        }

        if ($caps['can_view_all']) {
            return true;
        }
        if ((int) ($ev['owner_id'] ?? 0) === $userId || ($ev['visibility'] ?? '') === 'company' || ($ev['role_scope'] ?? '') === 'all') {
            return true;
        }
        if (!empty($ev['group_id']) && in_array((int) $ev['group_id'], $caps['member_group_ids'], true)) {
            return true;
        }
        if (!empty($ev['role_scope']) && in_array($ev['role_scope'], $caps['roles'], true)) {
            return true;
        }
        if ($schemaState['participants']) {
            $p = $db->fetch("SELECT id FROM calendar_event_participants WHERE event_id = ? AND user_id = ?", [$eventId, $userId]);
            if ($p) {
                return true;
            }
        }
        return false;
    }

    private function syncParticipants(Database $db, array $schemaState, int $eventId, int $ownerId, array $participantIds, array $caps): array
    {
        if (!$schemaState['participants']) {
            return [];
        }
        if (!$caps['can_invite_anyone'] && !empty($participantIds)) {
            // Restrict non-privileged employees to themselves or their team group members
            $teamUsers = !empty($caps['member_group_ids'])
                ? array_column($db->fetchAll("SELECT DISTINCT user_id FROM group_members WHERE group_id IN (" . implode(',', $caps['member_group_ids']) . ")"), 'user_id')
                : [$ownerId];
            $participantIds = array_values(array_intersect($participantIds, array_map('intval', $teamUsers)));
        }

        // Preserve existing RSVPs where possible
        $existingMap = [];
        foreach ($db->fetchAll("SELECT user_id, rsvp_status FROM calendar_event_participants WHERE event_id = ?", [$eventId]) as $row) {
            $existingMap[(int) $row['user_id']] = $row['rsvp_status'];
        }

        $db->delete('calendar_event_participants', ['event_id' => $eventId]);

        $db->insert('calendar_event_participants', [
            'event_id' => $eventId,
            'user_id' => $ownerId,
            'participant_role' => 'organizer',
            'rsvp_status' => 'accepted',
            'responded_at' => date('Y-m-d H:i:s'),
        ]);

        $invited = [];
        foreach ($participantIds as $pid) {
            $pid = (int) $pid;
            if ($pid <= 0 || $pid === $ownerId) {
                continue;
            }
            $db->insert('calendar_event_participants', [
                'event_id' => $eventId,
                'user_id' => $pid,
                'participant_role' => 'attendee',
                'rsvp_status' => $existingMap[$pid] ?? 'pending',
            ]);
            $invited[] = $pid;
        }
        return $invited;
    }

    private function syncReminders(Database $db, int $eventId, array $userIds, array $minutesList, bool $email, bool $push): void
    {
        $db->delete('calendar_event_reminders', ['event_id' => $eventId]);
        if (empty($minutesList)) {
            return;
        }
        foreach ($userIds as $uid) {
            $uid = (int) $uid;
            if ($uid <= 0) {
                continue;
            }
            foreach ($minutesList as $min) {
                $min = max(1, (int) $min);
                $db->insert('calendar_event_reminders', [
                    'event_id' => $eventId,
                    'user_id' => $uid,
                    'minutes_before' => $min,
                    'channel_in_app' => 1,
                    'channel_email' => $email ? 1 : 0,
                    'channel_push' => $push ? 1 : 0,
                ]);
            }
        }
    }

    private function handleUploadedFiles(Database $db, int $eventId, int $userId, array $files): void
    {
        if (empty($files['name'])) {
            return;
        }
        $uploadDir = dirname(__DIR__, 2) . '/storage/uploads/calendar/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $names = is_array($files['name']) ? $files['name'] : [$files['name']];
        $tmps  = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
        $errs  = is_array($files['error']) ? $files['error'] : [$files['error']];
        $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

        foreach ($names as $i => $origName) {
            if (($errs[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($tmps[$i]) || !is_uploaded_file($tmps[$i])) {
                continue;
            }
            if (($sizes[$i] ?? 0) > self::MAX_ATTACHMENT_BYTES) {
                continue;
            }
            $ext = strtolower(pathinfo((string) $origName, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_UPLOAD_EXT, true)) {
                continue;
            }
            $stored = 'cal_' . $eventId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file($tmps[$i], $uploadDir . $stored)) {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($uploadDir . $stored) ?: 'application/octet-stream';
                $db->insert('calendar_event_attachments', [
                    'event_id' => $eventId,
                    'uploaded_by' => $userId,
                    'original_name' => basename((string) $origName),
                    'stored_name' => $stored,
                    'file_path' => 'storage/uploads/calendar/' . $stored,
                    'mime_type' => $mime,
                    'file_size' => (int) ($sizes[$i] ?? 0),
                ]);
            }
        }
    }

    private function getEventParticipants(Database $db, int $eventId): array
    {
        return $db->fetchAll(
            "SELECT p.user_id, p.participant_role, p.rsvp_status, p.response_note, u.name, u.email, u.avatar_path, u.position
             FROM calendar_event_participants p
             JOIN users u ON u.id = p.user_id
             WHERE p.event_id = ?
             ORDER BY FIELD(p.participant_role,'organizer','attendee','optional'), u.name ASC",
            [$eventId]
        );
    }

    private function getEventAttachments(Database $db, int $eventId): array
    {
        $rows = $db->fetchAll(
            "SELECT id, original_name, mime_type, file_size, created_at
             FROM calendar_event_attachments
             WHERE event_id = ?
             ORDER BY id ASC",
            [$eventId]
        );
        foreach ($rows as &$r) {
            $r['download_url'] = url('shared/calendar/attachment/' . $r['id']);
        }
        return $rows;
    }

    private function getEventUserReminders(Database $db, int $eventId, int $userId): array
    {
        $rows = $db->fetchAll(
            "SELECT minutes_before FROM calendar_event_reminders WHERE event_id = ? AND user_id = ? ORDER BY minutes_before ASC",
            [$eventId, $userId]
        );
        return array_map(fn($r) => (int) $r['minutes_before'], $rows);
    }

    private function buildUpcomingFeed(Database $db, array $user, array $caps, array $schemaState): array
    {
        $today = date('Y-m-d');
        $limit = date('Y-m-d', strtotime('+14 days'));
        $items = [];

        foreach ($db->fetchAll("SELECT * FROM holidays WHERE date BETWEEN ? AND ? ORDER BY date ASC", [$today, $limit]) as $h) {
            $items[] = [
                'id' => 'holiday-' . $h['id'],
                'title' => $h['name'],
                'category' => 'holiday',
                'date_label' => date('M d, Y', strtotime($h['date'])),
                'time_label' => 'All Day',
                'color' => '#ef4444',
                'sort_ts' => strtotime($h['date']),
            ];
        }

        $custom = $this->fetchAccessibleCustomEvents($db, $user, $caps, $schemaState, $today . ' 00:00:00', $limit . ' 23:59:59');
        foreach (array_slice($custom, 0, 12) as $ev) {
            $ts = strtotime($ev['start_datetime']);
            $items[] = [
                'id' => 'event-' . $ev['id'],
                'title' => $ev['title'],
                'category' => $ev['category'] ?? $ev['event_type'] ?? 'custom',
                'date_label' => date('M d, Y', $ts),
                'time_label' => !empty($ev['all_day']) ? 'All Day' : date('g:i A', $ts),
                'color' => $ev['color'] ?: $this->defaultColorForCategory($ev['category'] ?? 'custom'),
                'sort_ts' => $ts,
            ];
        }

        usort($items, fn($a, $b) => $a['sort_ts'] <=> $b['sort_ts']);
        return array_slice($items, 0, 8);
    }

    private function normalizeDatetimeForMysql(string $input, bool $allDay = false, bool $isEnd = false): string
    {
        $ts = strtotime($input);
        if (!$ts) {
            return date('Y-m-d H:i:s');
        }
        if ($allDay) {
            if ($isEnd && strlen(trim($input)) <= 10) {
                $ts = strtotime('-1 day', $ts);
            }
            return date('Y-m-d 00:00:00', $ts);
        }
        return date('Y-m-d H:i:s', $ts);
    }

    private function convertToDisplayIso(string $mysqlDatetime, string $sourceTz, string $displayTz): string
    {
        try {
            $src = new \DateTimeZone($this->sanitizeTimezone($sourceTz));
            $dst = new \DateTimeZone($this->sanitizeTimezone($displayTz));
            $dt = new \DateTimeImmutable($mysqlDatetime, $src);
            return $dt->setTimezone($dst)->format('Y-m-d\TH:i:s');
        } catch (\Throwable $e) {
            return str_replace(' ', 'T', substr($mysqlDatetime, 0, 19));
        }
    }

    private function sanitizeTimezone(string $tz): string
    {
        static $valid = null;
        if ($valid === null) {
            $valid = array_flip(\DateTimeZone::listIdentifiers());
        }
        return isset($valid[$tz]) ? $tz : 'Asia/Colombo';
    }

    private function mapCategoryToEventType(string $cat): string
    {
        return match ($cat) {
            'shift', 'attendance' => 'shift',
            'meeting', 'interview' => 'meeting',
            'leave' => 'leave',
            'holiday', 'company' => 'holiday',
            'task', 'deadline', 'milestone', 'sprint', 'payroll', 'salary', 'payment', 'financial_report', 'audit' => 'deadline',
            default => 'custom',
        };
    }

    private function defaultColorForCategory(string $cat): string
    {
        return match ($cat) {
            'holiday' => '#ef4444',
            'company', 'onboarding' => '#0ea5e9',
            'shift', 'attendance' => '#059669',
            'interview' => '#14b8a6',
            'leave' => '#8b5cf6',
            'meeting' => '#3b82f6',
            'project', 'sprint', 'milestone' => '#6366f1',
            'task', 'deadline' => '#ea580c',
            'payroll', 'salary', 'payment', 'financial_report', 'audit' => '#d97706',
            default => '#10b981',
        };
    }

    private function matchesMacroCategory(string $cat, array $filters): bool
    {
        $groups = [
            'hr_group' => ['shift', 'attendance', 'interview', 'onboarding', 'leave', 'holiday', 'company'],
            'pm_group' => ['project', 'sprint', 'milestone', 'task', 'deadline'],
            'finance_group' => ['payroll', 'salary', 'payment', 'financial_report', 'audit'],
        ];
        foreach ($filters as $f) {
            if (isset($groups[$f]) && in_array($cat, $groups[$f], true)) {
                return true;
            }
        }
        return false;
    }

    private function generateJitsiUrl(string $title): string
    {
        $domain = $_ENV['JITSI_DOMAIN'] ?? 'meet.jit.si';
        if ($domain === 'meet.yourcompany.com' || empty($domain)) {
            $domain = 'meet.jit.si';
        }
        $slug = 'UFOSE-' . preg_replace('/[^a-zA-Z0-9]/', '', substr($title, 0, 16)) . '-' . bin2hex(random_bytes(3));
        return 'https://' . trim($domain, '/') . '/' . $slug;
    }

    private function getCategoryDefinitions(): array
    {
        return [
            'personal' => ['label' => 'Personal Schedule', 'color' => '#10b981', 'role' => 'employee'],
            'meeting' => ['label' => 'Team / Client Meeting', 'color' => '#3b82f6', 'role' => 'all'],
            'company' => ['label' => 'Company-Wide Event', 'color' => '#0ea5e9', 'role' => 'admin'],
            'holiday' => ['label' => 'Public / Company Holiday', 'color' => '#ef4444', 'role' => 'hr'],
            'shift' => ['label' => 'Shift / Roster', 'color' => '#059669', 'role' => 'hr'],
            'attendance' => ['label' => 'Attendance Review', 'color' => '#0d9488', 'role' => 'hr'],
            'interview' => ['label' => 'Candidate Interview', 'color' => '#14b8a6', 'role' => 'hr'],
            'onboarding' => ['label' => 'Employee Onboarding', 'color' => '#0284c7', 'role' => 'hr'],
            'leave' => ['label' => 'Leave / Absence', 'color' => '#8b5cf6', 'role' => 'hr'],
            'project' => ['label' => 'Project Deadline', 'color' => '#6366f1', 'role' => 'project_manager'],
            'sprint' => ['label' => 'Sprint Planning / Review', 'color' => '#4f46e5', 'role' => 'project_manager'],
            'milestone' => ['label' => 'Project Milestone', 'color' => '#7c3aed', 'role' => 'project_manager'],
            'task' => ['label' => 'Task Assignment', 'color' => '#ea580c', 'role' => 'project_manager'],
            'payroll' => ['label' => 'Payroll Processing Date', 'color' => '#d97706', 'role' => 'accountant'],
            'salary' => ['label' => 'Salary Disbursement', 'color' => '#b45309', 'role' => 'accountant'],
            'payment' => ['label' => 'Payment / Tax Deadline', 'color' => '#ca8a04', 'role' => 'accountant'],
            'financial_report' => ['label' => 'Financial Reporting', 'color' => '#92400e', 'role' => 'accountant'],
            'audit' => ['label' => 'Audit Schedule', 'color' => '#be123c', 'role' => 'accountant'],
            'custom' => ['label' => 'Other Event', 'color' => '#64748b', 'role' => 'employee'],
        ];
    }

    private function getSupportedTimezones(): array
    {
        return [
            'Asia/Colombo' => 'Asia/Colombo (UTC+05:30)',
            'UTC' => 'UTC (UTC+00:00)',
            'Asia/Kolkata' => 'Asia/Kolkata (UTC+05:30)',
            'Asia/Dubai' => 'Asia/Dubai (UTC+04:00)',
            'Asia/Singapore' => 'Asia/Singapore (UTC+08:00)',
            'Asia/Tokyo' => 'Asia/Tokyo (UTC+09:00)',
            'Europe/London' => 'Europe/London (GMT/BST)',
            'Europe/Berlin' => 'Europe/Berlin (CET/CEST)',
            'America/New_York' => 'America/New_York (EST/EDT)',
            'America/Los_Angeles' => 'America/Los_Angeles (PST/PDT)',
            'Australia/Sydney' => 'Australia/Sydney (AEST/AEDT)',
        ];
    }
}
