<?php
/**
 * Shared Calendar & Scheduling Suite (Google Calendar-grade + Frosted 3D Bento Theme)
 * Supports Month, Week, Day, Agenda, and Team Timeline views with role-based permissions.
 */

$activeR = activeRole();
$persona = $capabilities['persona'] ?? $activeR;
$personaLabels = [
    'admin' => 'Administrator (Full Access)',
    'hr' => 'HR Manager Schedule',
    'project_manager' => 'Project Manager Schedule',
    'accountant' => 'Accountant & Payroll',
    'employee' => 'Employee Schedule',
];
$personaBadgeText = $personaLabels[$persona] ?? ucfirst($persona);
$defaultTz = $userPrefs['timezone'] ?? 'Asia/Colombo';
$defaultView = $userPrefs['default_view'] ?? 'timeline';
$pushEnabled = !empty($userPrefs['push_notifications']);
$emailEnabled = !isset($userPrefs['email_notifications']) || !empty($userPrefs['email_notifications']);

$meId = (int) (auth()['id'] ?? 0);
$meList = array_values(array_filter($allUsers ?? [], fn($u) => (int) $u['id'] === $meId));
$othersList = array_values(array_filter($allUsers ?? [], fn($u) => (int) $u['id'] !== $meId));
$teamMembers = array_slice(array_merge($meList, $othersList), 0, 12);
$stackUsers = array_slice($allUsers ?? [], 0, 3);
$extraUsersCount = max(0, count($allUsers ?? []) - 3);
$todayDate = date('Y-m-d');

$avatarUrlFor = function (?string $avatarPath): string {
    if (!empty($avatarPath)) {
        return url('storage/uploads/' . ltrim($avatarPath, '/'));
    }
    return asset('img/default-avatar.svg');
};

$allowedCats = $capabilities['allowed_categories'] ?? ['personal', 'meeting', 'custom'];
$isAdminRole = in_array('admin', $capabilities['roles'] ?? [], true);
$isHrOrAdmin = $isAdminRole || !empty($capabilities['can_manage_shifts']);
$canManageHolidays = !empty($capabilities['can_manage_holidays']);
$canManageProjects = !empty($capabilities['can_manage_projects']);
$canManagePerms = !empty($capabilities['can_manage_permissions']) || $activeR === 'admin';
?>

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>

<div id="calToastStack" class="cal-toast-stack"></div>

<?php if (empty($upgradeReady) && ($isAdminRole || $activeR === 'hr')): ?>
<div class="cal-upgrade-banner" id="calUpgradeNotice">
    <div>
        <i class="bi bi-database-exclamation me-2"></i>
        <strong>Database Upgrade Ready:</strong> Import <code>database/calendar_upgrade.sql</code> in <strong>phpMyAdmin</strong> to enable recurring rules, participant RSVPs, attachments, reminders, and role permission management.
    </div>
    <button type="button" class="btn-close btn-sm" onclick="document.getElementById('calUpgradeNotice').remove()"></button>
</div>
<?php endif; ?>

<div class="cal-bento-shell">

    <!-- Top Glass Toolbar -->
    <div class="cal-top-strip">
        <div class="cal-top-left">
            <div class="cal-view-switch" role="group" aria-label="Calendar views">
                <button type="button" class="cal-switch-btn <?= $defaultView === 'timeline' ? 'active' : '' ?>" data-cal-view="timeline">
                    <i class="bi bi-bar-chart-steps me-1"></i>Timeline
                </button>
                <button type="button" class="cal-switch-btn <?= $defaultView === 'dayGridMonth' ? 'active' : '' ?>" data-cal-view="dayGridMonth">
                    <i class="bi bi-calendar3 me-1"></i>Month
                </button>
                <button type="button" class="cal-switch-btn <?= $defaultView === 'timeGridWeek' ? 'active' : '' ?>" data-cal-view="timeGridWeek">
                    <i class="bi bi-calendar-week me-1"></i>Week
                </button>
                <button type="button" class="cal-switch-btn <?= $defaultView === 'timeGridDay' ? 'active' : '' ?>" data-cal-view="timeGridDay">
                    <i class="bi bi-calendar-day me-1"></i>Day
                </button>
                <button type="button" class="cal-switch-btn <?= $defaultView === 'listWeek' ? 'active' : '' ?>" data-cal-view="listWeek">
                    <i class="bi bi-list-check me-1"></i>Agenda
                </button>
            </div>
            <span class="cal-role-pill">
                <i class="bi bi-shield-check"></i> <?= e($personaBadgeText) ?>
            </span>
        </div>

        <div class="cal-top-right">
            <?php if (!empty($stackUsers)): ?>
            <div class="cal-avatar-stack" title="Active Team">
                <?php foreach ($stackUsers as $su): ?>
                    <img src="<?= $avatarUrlFor($su['avatar_path'] ?? null) ?>" alt="<?= e($su['name']) ?>">
                <?php endforeach; ?>
                <?php if ($extraUsersCount > 0): ?>
                    <span class="cal-avatar-more"><?= $extraUsersCount ?>+</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <button type="button" id="calPushToggleBtn" class="cal-action-btn secondary" title="Configure Notifications & Push Alerts" onclick="openPreferencesModal()">
                <i class="bi <?= $pushEnabled ? 'bi-bell-fill text-success' : 'bi-bell' ?>"></i>
                <span class="d-none d-md-inline">Alerts &amp; TZ</span>
            </button>

            <?php if ($canManagePerms): ?>
            <button type="button" id="calPermissionsBtn" class="cal-action-btn secondary" onclick="openPermissionsModal()">
                <i class="bi bi-sliders2"></i> Permissions
            </button>
            <?php endif; ?>

            <?php if ($isHrOrAdmin): ?>
            <button type="button" class="cal-action-btn secondary" data-bs-toggle="modal" data-bs-target="#createShiftModal">
                <i class="bi bi-clock-history"></i> Shift
            </button>
            <?php endif; ?>

            <button type="button" class="cal-action-btn secondary" data-bs-toggle="modal" data-bs-target="#createTaskModal">
                <i class="bi bi-check2-square"></i> New Task
            </button>

            <button type="button" class="cal-action-btn primary" onclick="openEventComposer()">
                <i class="bi bi-plus-lg"></i> New Event
            </button>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="cal-toolbar-wrap">
        <div class="cal-search-group">
            <div class="position-relative">
                <input type="text" id="calSearchInput" class="cal-glass-input" style="min-width: 230px; padding-left: 32px;" placeholder="Search events, locations, notes...">
                <i class="bi bi-search text-muted" style="position:absolute; left:11px; top:50%; transform:translateY(-50%); font-size:12px;"></i>
            </div>

            <select id="calRoleScopeFilter" class="cal-glass-select" title="Filter by Role Schedule">
                <option value="">All Role Schedules</option>
                <option value="all">Company-Wide</option>
                <option value="hr">HR Schedules</option>
                <option value="project_manager">Project Manager</option>
                <option value="accountant">Accountant / Payroll</option>
                <option value="employee">Personal / Employee</option>
            </select>

            <select id="calPriorityFilter" class="cal-glass-select" title="Filter by Priority">
                <option value="">All Priorities</option>
                <option value="urgent">Urgent</option>
                <option value="high">High</option>
                <option value="medium">Medium</option>
                <option value="low">Low</option>
            </select>

            <?php if (!empty($capabilities['can_view_all'])): ?>
            <select id="calUserFilter" class="cal-glass-select" title="Filter by Employee">
                <option value="0">All Employees</option>
                <?php foreach ($allUsers as $u): ?>
                    <option value="<?= (int) $u['id'] ?>"><?= e($u['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
        </div>

        <div class="cal-search-group">
            <select id="calTimezoneSelect" class="cal-glass-select" title="Display Timezone">
                <?php foreach ($commonTimezones as $tzKey => $tzLabel): ?>
                    <option value="<?= e($tzKey) ?>" <?= $defaultTz === $tzKey ? 'selected' : '' ?>><?= e($tzLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="cal-action-btn secondary" onclick="resetCalendarFilters()" title="Reset all filters">
                <i class="bi bi-arrow-counterclockwise"></i>
            </button>
        </div>
    </div>

    <!-- Main Calendar Glass Card -->
    <div class="hr-glass-card cal-main-card">
        <div class="cal-card-head">
            <div>
                <h2 class="hr-section-title mb-0" id="calMainHeading">Interactive Schedule &amp; Events</h2>
                <span class="fs-xxs text-muted">Click any date/slot to create &bull; Drag &amp; resize events to reschedule</span>
            </div>
            <div class="cal-head-controls">
                <div id="timelineControls" class="d-none align-items-center gap-2 flex-wrap">
                    <button type="button" class="cal-nav-btn" id="tlPrevBtn" title="Previous 14 Days">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <button type="button" class="cal-date-pill" id="tlRangePill">
                        <i class="bi bi-calendar3"></i>
                        <span id="tlRangeLabel"><?= date('F Y') ?></span>
                    </button>
                    <button type="button" class="cal-nav-btn" id="tlNextBtn" title="Next 14 Days">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
                <button type="button" class="cal-pill-filter" id="calJumpTodayBtn">
                    <i class="bi bi-crosshair"></i> Today
                </button>
            </div>
        </div>

        <!-- Category Quick-Filter Chips -->
        <div class="cal-filter-chips" id="calCategoryChips">
            <button type="button" class="cal-chip-filter active" data-macro="holiday,company">
                <span class="cal-chip-dot" style="background:#ef4444;"></span> Holidays &amp; Company
            </button>
            <button type="button" class="cal-chip-filter active" data-macro="shift,attendance,interview,onboarding">
                <span class="cal-chip-dot" style="background:#059669;"></span> HR &amp; Shifts
            </button>
            <button type="button" class="cal-chip-filter active" data-macro="meeting">
                <span class="cal-chip-dot" style="background:#3b82f6;"></span> Meetings
            </button>
            <button type="button" class="cal-chip-filter active" data-macro="project,sprint,milestone,task,deadline">
                <span class="cal-chip-dot" style="background:#6366f1;"></span> Projects &amp; Tasks
            </button>
            <button type="button" class="cal-chip-filter active" data-macro="payroll,salary,payment,financial_report,audit">
                <span class="cal-chip-dot" style="background:#d97706;"></span> Payroll &amp; Finance
            </button>
            <button type="button" class="cal-chip-filter active" data-macro="leave">
                <span class="cal-chip-dot" style="background:#8b5cf6;"></span> Leaves
            </button>
            <button type="button" class="cal-chip-filter active" data-macro="personal,custom">
                <span class="cal-chip-dot" style="background:#10b981;"></span> Personal
            </button>
        </div>

        <!-- Mode A: FullCalendar Grid (Month / Week / Day / Agenda) -->
        <div id="gridViewWrapper" class="cal-fc-wrap">
            <div id="calendar"></div>
        </div>

        <!-- Mode B: Team Absences & Schedule Timeline -->
        <div id="timelineViewWrapper" class="cal-timeline-container d-none">
            <div class="cal-timeline-scroll">
                <div id="timelineGrid" class="cal-timeline-board">
                    <div class="cal-timeline-loading">
                        <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                        Loading schedule timeline...
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom 3-Card Bento Row -->
    <div class="cal-bottom-grid">

        <!-- Card 1: Upcoming Events -->
        <div class="hr-glass-card cal-sub-card cal-widget-card">
            <div class="cal-sub-head">
                <h3 class="hr-section-title mb-0">Upcoming Events</h3>
                <button type="button" class="cal-view-all-btn" onclick="switchCalendarMode('listWeek')">
                    Agenda View <i class="bi bi-arrow-up-right"></i>
                </button>
            </div>
            <div class="cal-future-list">
                <?php if (empty($upcomingEvents)): ?>
                    <div class="cal-empty-note">
                        <i class="bi bi-calendar-check text-success mb-1 fs-5 d-block"></i>
                        No upcoming events in the next 14 days.
                    </div>
                <?php else: ?>
                    <?php foreach (array_slice($upcomingEvents, 0, 5) as $idx => $ue): ?>
                        <div class="cal-future-item <?= $idx === 0 ? 'is-featured' : '' ?>" onclick="switchCalendarMode('listWeek')">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <span class="cal-future-title"><?= e($ue['title']) ?></span>
                                <span class="cal-future-chip" style="border-left: 3px solid <?= e($ue['color']) ?>;">
                                    <?= e(ucfirst(str_replace('_', ' ', $ue['category']))) ?>
                                </span>
                            </div>
                            <div class="cal-future-meta mt-2">
                                <span class="cal-meta-pill"><i class="bi bi-clock"></i> <?= e($ue['time_label']) ?></span>
                                <span class="cal-meta-pill"><i class="bi bi-calendar-event"></i> <?= e($ue['date_label']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Card 2: Team Overview -->
        <div class="hr-glass-card cal-sub-card cal-widget-card">
            <div class="cal-sub-head">
                <h3 class="hr-section-title mb-0">Team Availability</h3>
                <span class="badge bg-success rounded-pill px-2 py-1"><?= count($allUsers) ?> Active</span>
            </div>
            <div class="cal-team-grid">
                <?php foreach (array_slice($teamMembers, 0, 4) as $tm): ?>
                    <div class="cal-team-tile">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <img src="<?= $avatarUrlFor($tm['avatar_path'] ?? null) ?>" class="cal-team-avatar" alt="<?= e($tm['name']) ?>">
                            <div class="min-w-0">
                                <div class="cal-team-name"><?= e($tm['name']) ?></div>
                                <div class="cal-team-role"><?= e($tm['position'] ?: ucfirst($tm['role'])) ?></div>
                            </div>
                        </div>
                        <div class="cal-task-chip">
                            <i class="bi bi-person-badge"></i>
                            <span><?= e(ucfirst($tm['role'])) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Card 3: Fozzy Assistant -->
        <div class="hr-glass-card cal-sub-card cal-widget-card cal-ai-card">
            <div class="cal-ai-top">
                <div class="cal-ai-orb" aria-hidden="true">
                    <div class="cal-ai-orb-shine"></div>
                </div>
                <div class="cal-ai-title">Hi, <?= e(explode(' ', auth()['name'] ?? 'Partner')[0]) ?>!</div>
                <div class="cal-ai-sub">Need help scheduling or checking deadlines?</div>
            </div>

            <div class="cal-ai-shortcuts">
                <button type="button" class="cal-ai-chip" onclick="openEventComposer()">
                    <i class="bi bi-calendar-plus text-success"></i> New Event
                </button>
                <a href="<?= url('shared/meetings/create') ?>" class="cal-ai-chip">
                    <i class="bi bi-camera-video text-primary"></i> Book Meeting
                </a>
                <a href="<?= url('employee/leave/apply') ?>" class="cal-ai-chip">
                    <i class="bi bi-airplane text-info"></i> Apply Leave
                </a>
            </div>

            <div id="calAiReplyBox" class="cal-ai-reply d-none"></div>

            <form id="calAiQuickForm" class="cal-ai-prompt-box" onsubmit="return askCalendarFozzy(event);">
                <input type="text" id="calAiPromptInput" class="cal-ai-input" maxlength="250" placeholder="Ask Fozzy about schedule...">
                <button type="submit" id="calAiSendBtn" class="cal-ai-send" title="Ask Fozzy">
                    <i class="bi bi-send-fill"></i>
                </button>
            </form>
        </div>

    </div>
</div>

<!-- ====================================================================== -->
<!-- MODAL 1: CREATE / EDIT GOOGLE CALENDAR EVENT                            -->
<!-- ====================================================================== -->
<div class="modal fade" id="calendarEventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="calendarEventForm" class="modal-content border-0 shadow-lg" style="border-radius:20px; overflow:hidden;" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" id="evId" name="id" value="">

            <div class="modal-header border-0 px-4 pt-4 pb-2" style="background:linear-gradient(135deg,#059669,#0ea5e9); color:#fff;">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="calEventModalTitle"><i class="bi bi-calendar2-plus me-2"></i>Schedule Event</h5>
                    <small class="opacity-75">Role-aware event, recurrence, participants &amp; reminders</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body px-4 py-3">
                <div class="row g-3">
                    <!-- Title & Category & Color -->
                    <div class="col-md-7">
                        <label class="form-label fw-bold small">Event Title *</label>
                        <input type="text" name="title" id="evTitle" class="form-control" required placeholder="e.g. Q4 Sprint Planning / Monthly Payroll Run">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Category</label>
                        <select name="category" id="evCategory" class="form-select" onchange="onCategoryChanged(this.value)">
                            <?php foreach ($roleCategories as $catKey => $catMeta):
                                if (!$isAdminRole && !in_array($catKey, $allowedCats, true)) continue;
                            ?>
                                <option value="<?= e($catKey) ?>" data-color="<?= e($catMeta['color']) ?>">
                                    <?= e($catMeta['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold small">Color</label>
                        <input type="color" name="color" id="evColor" class="form-control form-control-color w-100" value="#10b981">
                    </div>

                    <!-- Date / Time / All-day / Timezone -->
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Start Date &amp; Time *</label>
                        <input type="datetime-local" name="start_datetime" id="evStart" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">End Date &amp; Time</label>
                        <input type="datetime-local" name="end_datetime" id="evEnd" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold small">Timezone &amp; All-Day</label>
                        <div class="d-flex align-items-center gap-2">
                            <select name="timezone" id="evTimezone" class="form-select form-select-sm">
                                <?php foreach ($commonTimezones as $tzKey => $tzLabel): ?>
                                    <option value="<?= e($tzKey) ?>" <?= $defaultTz === $tzKey ? 'selected' : '' ?>><?= e($tzKey) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-check form-switch mb-0 text-nowrap">
                                <input class="form-check-input" type="checkbox" id="evAllDay" name="all_day" value="1">
                                <label class="form-check-label small fw-semibold" for="evAllDay">All day</label>
                            </div>
                        </div>
                    </div>

                    <!-- Priority, Status, Visibility, Role Scope -->
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Priority</label>
                        <select name="priority" id="evPriority" class="form-select form-select-sm">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Status</label>
                        <select name="status" id="evStatus" class="form-select form-select-sm">
                            <option value="scheduled">Confirmed / Scheduled</option>
                            <option value="tentative">Tentative</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Visibility</label>
                        <select name="visibility" id="evVisibility" class="form-select form-select-sm" onchange="onVisibilityChanged(this.value)">
                            <option value="self">Personal / Invitees</option>
                            <option value="group">Specific Team / Group</option>
                            <?php if (!empty($capabilities['can_create_company'])): ?>
                                <option value="company">Company-Wide</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold small">Role Scope</label>
                        <select name="role_scope" id="evRoleScope" class="form-select form-select-sm">
                            <option value="employee">Personal / Employee</option>
                            <?php if (!empty($capabilities['can_view_all']) || !empty($capabilities['can_create_company'])): ?>
                                <option value="all">All Roles</option>
                            <?php endif; ?>
                            <?php if ($isHrOrAdmin): ?><option value="hr">HR Department</option><?php endif; ?>
                            <?php if ($isAdminRole || $canManageProjects): ?><option value="project_manager">Project Manager</option><?php endif; ?>
                            <?php if ($isAdminRole || !empty($capabilities['can_manage_payroll'])): ?><option value="accountant">Accountant / Payroll</option><?php endif; ?>
                            <?php if ($isAdminRole): ?><option value="admin">Admin Only</option><?php endif; ?>
                        </select>
                    </div>

                    <!-- Optional Group & Project & Holiday Sync -->
                    <div class="col-md-6 d-none" id="evGroupWrap">
                        <label class="form-label fw-bold small">Target Team / Group</label>
                        <select name="group_id" id="evGroupId" class="form-select form-select-sm">
                            <option value="">-- Select Group --</option>
                            <?php foreach ($groups as $g): ?>
                                <option value="<?= (int) $g['id'] ?>"><?= e($g['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (!empty($projects) && ($isAdminRole || $canManageProjects)): ?>
                    <div class="col-md-6" id="evProjectWrap">
                        <label class="form-label fw-bold small">Linked Project (Optional)</label>
                        <select name="project_id" id="evProjectId" class="form-select form-select-sm">
                            <option value="">-- None --</option>
                            <?php foreach ($projects as $pr): ?>
                                <option value="<?= (int) $pr['id'] ?>"><?= e($pr['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <?php if ($canManageHolidays): ?>
                    <div class="col-12 d-none" id="evHolidaySyncWrap">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="evSyncHoliday" name="sync_to_holidays" value="1">
                            <label class="form-check-label small fw-bold text-danger" for="evSyncHoliday">
                                Publish directly as official Public/Company Holiday (all employees)
                            </label>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Location & Video Meeting Link -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold small"><i class="bi bi-geo-alt me-1"></i>Location / Room</label>
                        <input type="text" name="location" id="evLocation" class="form-control form-control-sm" placeholder="Board Room B / Colombo HQ">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small"><i class="bi bi-camera-video me-1"></i>Video Meeting Link</label>
                        <div class="input-group input-group-sm">
                            <input type="url" name="video_link" id="evVideoLink" class="form-control" placeholder="https://meet.jit.si/...">
                            <button type="button" class="btn btn-outline-primary" onclick="autoFillJitsiLink()">
                                Auto Jitsi
                            </button>
                        </div>
                    </div>

                    <!-- Recurrence Builder -->
                    <div class="col-12">
                        <div class="p-3 rounded-3" style="background:rgba(16,185,129,0.06); border:1px solid rgba(16,185,129,0.18);">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small mb-1"><i class="bi bi-arrow-repeat me-1"></i>Recurrence</label>
                                    <select name="recurrence_type" id="evRecType" class="form-select form-select-sm" onchange="onRecurrenceChanged(this.value)">
                                        <option value="none">Does not repeat</option>
                                        <option value="daily">Daily</option>
                                        <option value="weekly">Weekly</option>
                                        <option value="monthly">Monthly</option>
                                        <option value="yearly">Yearly</option>
                                        <option value="custom">Custom Days of Week</option>
                                    </select>
                                </div>
                                <div class="col-md-2 d-none rec-extra">
                                    <label class="form-label fw-bold small mb-1">Every N</label>
                                    <input type="number" name="recurrence_interval" id="evRecInterval" class="form-control form-control-sm" min="1" max="52" value="1">
                                </div>
                                <div class="col-md-3 d-none rec-extra">
                                    <label class="form-label fw-bold small mb-1">Ends On</label>
                                    <input type="date" name="recurrence_end_date" id="evRecEndDate" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-3 d-none rec-extra">
                                    <label class="form-label fw-bold small mb-1">Max Occurrences</label>
                                    <input type="number" name="recurrence_count" id="evRecCount" class="form-control form-control-sm" min="1" max="180" placeholder="Optional">
                                </div>
                                <div class="col-12 d-none" id="evRecCustomDaysWrap">
                                    <label class="form-label fw-bold small mb-1">Repeat On Days</label>
                                    <div class="cal-weekday-pills" id="evWeekdayPills">
                                        <?php foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $dNum => $dLabel): ?>
                                            <button type="button" class="cal-weekday-btn" data-day="<?= $dNum ?>"><?= $dLabel ?></button>
                                        <?php endforeach; ?>
                                    </div>
                                    <input type="hidden" name="recurrence_days" id="evRecDaysInput" value="">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Participants & Live Availability Checker -->
                    <div class="col-md-7">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold small mb-0"><i class="bi bi-people me-1"></i>Invite Participants</label>
                            <button type="button" class="btn btn-xs btn-outline-success py-0 px-2" style="font-size:11px;" onclick="runAvailabilityCheck()">
                                <i class="bi bi-shield-check me-1"></i>Check Availability
                            </button>
                        </div>
                        <input type="text" id="evParticipantSearch" class="form-control form-control-sm mb-1" placeholder="Filter people..." oninput="filterParticipantRows(this.value)">
                        <div class="cal-participant-picker" id="evParticipantList">
                            <?php foreach ($allUsers as $u): ?>
                                <label class="cal-participant-row" data-name="<?= e(strtolower($u['name'] . ' ' . ($u['position'] ?? ''))) ?>">
                                    <span class="d-flex align-items-center gap-2">
                                        <input type="checkbox" class="form-check-input mt-0 ev-part-chk" name="participant_ids[]" value="<?= (int) $u['id'] ?>">
                                        <span class="fw-semibold"><?= e($u['name']) ?></span>
                                        <small class="text-muted">(<?= e($u['position'] ?: ucfirst($u['role'])) ?>)</small>
                                    </span>
                                    <span class="badge bg-light text-secondary avail-badge" data-uid="<?= (int) $u['id'] ?>"></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Reminders & Notification Channels -->
                    <div class="col-md-5">
                        <label class="form-label fw-bold small"><i class="bi bi-alarm me-1"></i>Reminders</label>
                        <div class="p-2 rounded-3 border bg-light-subtle small">
                            <div class="form-check mb-1">
                                <input class="form-check-input ev-rem-chk" type="checkbox" name="reminders[]" value="15" id="rem15" checked>
                                <label class="form-check-label" for="rem15">15 minutes before</label>
                            </div>
                            <div class="form-check mb-1">
                                <input class="form-check-input ev-rem-chk" type="checkbox" name="reminders[]" value="60" id="rem60">
                                <label class="form-check-label" for="rem60">1 hour before</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input ev-rem-chk" type="checkbox" name="reminders[]" value="1440" id="rem1440">
                                <label class="form-check-label" for="rem1440">1 day before</label>
                            </div>
                            <hr class="my-2">
                            <div class="form-check form-switch mb-1">
                                <input type="hidden" name="notify_email" value="0">
                                <input class="form-check-input" type="checkbox" name="notify_email" value="1" id="evNotifyEmail" checked>
                                <label class="form-check-label" for="evNotifyEmail">Send Email Alerts</label>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input type="hidden" name="notify_push" value="0">
                                <input class="form-check-input" type="checkbox" name="notify_push" value="1" id="evNotifyPush" checked>
                                <label class="form-check-label" for="evNotifyPush">Browser Push Alert</label>
                            </div>
                        </div>
                    </div>

                    <!-- Description, Notes & Attachments -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Description / Agenda</label>
                        <textarea name="description" id="evDescription" class="form-control form-control-sm" rows="3" placeholder="Meeting agenda, key points, or deliverables..."></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small">Internal Notes</label>
                        <textarea name="notes" id="evNotes" class="form-control form-control-sm" rows="3" placeholder="Private prep notes or instructions..."></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-bold small"><i class="bi bi-paperclip me-1"></i>Attachments (PDF, Docs, Sheets, Images — max 5 MB each)</label>
                        <input type="file" name="attachments[]" id="evAttachmentsInput" class="form-control form-control-sm" multiple>
                        <div id="evExistingAttachments" class="mt-2 d-flex flex-wrap gap-2"></div>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-0 px-4 pb-4 pt-2 justify-content-between">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" id="evSaveBtn" class="btn btn-success rounded-pill px-4 fw-bold">
                    <i class="bi bi-check2-circle me-1"></i> Save Event
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ====================================================================== -->
<!-- MODAL 2: EVENT DETAILS, RSVP, ATTACHMENTS & QUICK ACTIONS               -->
<!-- ====================================================================== -->
<div class="modal fade" id="eventDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header border-0 text-white px-4 py-3" id="edHeader" style="background: #10b981;">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-white text-dark bg-opacity-75" id="edTypeBadge">Event</span>
                        <span class="badge bg-dark bg-opacity-50" id="edPriorityBadge">Medium</span>
                        <span class="badge bg-light text-dark d-none" id="edRecurrenceBadge"><i class="bi bi-arrow-repeat"></i> Recurring</span>
                    </div>
                    <h5 class="modal-title fw-bold mb-0" id="edTitle">Event Title</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-7">
                        <div class="d-flex align-items-start gap-2 mb-2 text-secondary small">
                            <i class="bi bi-clock-fill text-success mt-1"></i>
                            <div id="edTime" class="fw-semibold text-dark"></div>
                        </div>
                        <div class="d-flex align-items-start gap-2 mb-2 text-secondary small d-none" id="edLocationRow">
                            <i class="bi bi-geo-alt-fill text-danger mt-1"></i>
                            <div id="edLocation" class="fw-semibold text-dark"></div>
                        </div>
                        <div class="mb-3">
                            <div class="small fw-bold text-uppercase text-muted mb-1">Description</div>
                            <p id="edDesc" class="text-secondary small mb-0" style="white-space:pre-line;"></p>
                        </div>
                        <div class="mb-3 d-none" id="edNotesRow">
                            <div class="small fw-bold text-uppercase text-muted mb-1">Notes</div>
                            <div id="edNotes" class="p-2 rounded bg-light small text-dark" style="white-space:pre-line;"></div>
                        </div>
                        <div class="d-none" id="edAttachmentsWrap">
                            <div class="small fw-bold text-uppercase text-muted mb-1">Attachments</div>
                            <div id="edAttachmentsList" class="d-flex flex-wrap gap-2"></div>
                        </div>
                    </div>

                    <div class="col-md-5 border-start">
                        <div class="mb-3">
                            <div class="small fw-bold text-uppercase text-muted mb-2">Participants &amp; RSVP</div>
                            <div id="edParticipantsList" class="small d-flex flex-column gap-1" style="max-height:170px; overflow-y:auto;"></div>
                        </div>
                        <div id="edRsvpActions" class="d-none pt-2 border-top">
                            <div class="small fw-bold mb-1">Your Response</div>
                            <div class="btn-group btn-group-sm w-100">
                                <button type="button" class="btn btn-outline-success" onclick="submitEventRsvp('accepted')">Accept</button>
                                <button type="button" class="btn btn-outline-warning" onclick="submitEventRsvp('maybe')">Maybe</button>
                                <button type="button" class="btn btn-outline-danger" onclick="submitEventRsvp('declined')">Decline</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light px-4 py-3 justify-content-between">
                <div class="d-flex gap-2">
                    <button type="button" id="edEditBtn" class="btn btn-outline-primary btn-sm rounded-pill px-3 d-none" onclick="editCurrentDetailEvent()">
                        <i class="bi bi-pencil me-1"></i> Edit
                    </button>
                    <button type="button" id="edDeleteBtn" class="btn btn-outline-danger btn-sm rounded-pill px-3 d-none" onclick="deleteCurrentDetailEvent()">
                        <i class="bi bi-trash me-1"></i> Delete
                    </button>
                </div>
                <div class="d-flex gap-2">
                    <a id="edVideoBtn" href="#" target="_blank" class="btn btn-primary btn-sm rounded-pill px-3 d-none">
                        <i class="bi bi-camera-video-fill me-1"></i> Join Video Call
                    </a>
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================================== -->
<!-- MODAL 3: USER TIMEZONE & NOTIFICATION PREFERENCES                       -->
<!-- ====================================================================== -->
<div class="modal fade" id="calendarPrefsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="calPrefsForm" class="modal-content border-0 shadow-lg" style="border-radius:20px;" onsubmit="return saveCalendarPreferences(event);">
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <h5 class="modal-title fw-bold"><i class="bi bi-bell-fill text-success me-2"></i>Calendar Alerts &amp; Timezone</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Preferred Display Timezone</label>
                    <select id="prefTimezone" class="form-select">
                        <?php foreach ($commonTimezones as $tzKey => $tzLabel): ?>
                            <option value="<?= e($tzKey) ?>" <?= $defaultTz === $tzKey ? 'selected' : '' ?>><?= e($tzLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Default Calendar View</label>
                    <select id="prefView" class="form-select">
                        <option value="timeline" <?= $defaultView === 'timeline' ? 'selected' : '' ?>>Team Timeline (Default)</option>
                        <option value="dayGridMonth" <?= $defaultView === 'dayGridMonth' ? 'selected' : '' ?>>Month</option>
                        <option value="timeGridWeek" <?= $defaultView === 'timeGridWeek' ? 'selected' : '' ?>>Week</option>
                        <option value="timeGridDay" <?= $defaultView === 'timeGridDay' ? 'selected' : '' ?>>Day</option>
                        <option value="listWeek" <?= $defaultView === 'listWeek' ? 'selected' : '' ?>>Agenda</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Default Reminder Lead Time</label>
                    <select id="prefReminderMin" class="form-select">
                        <option value="15" <?= (int)($userPrefs['default_reminder_minutes'] ?? 15) === 15 ? 'selected' : '' ?>>15 minutes before</option>
                        <option value="60" <?= (int)($userPrefs['default_reminder_minutes'] ?? 15) === 60 ? 'selected' : '' ?>>1 hour before</option>
                        <option value="1440" <?= (int)($userPrefs['default_reminder_minutes'] ?? 15) === 1440 ? 'selected' : '' ?>>1 day before</option>
                    </select>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="prefEmail" <?= $emailEnabled ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="prefEmail">Email Notifications (Invites, Updates, Reminders)</label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" id="prefPush" <?= $pushEnabled ? 'checked' : '' ?> onchange="if(this.checked) requestBrowserPushPermission();">
                    <label class="form-check-label small fw-semibold" for="prefPush">Desktop Browser Push Notifications</label>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">Save Settings</button>
            </div>
        </form>
    </div>
</div>

<?php if ($canManagePerms): ?>
<!-- ====================================================================== -->
<!-- MODAL 4: ADMIN ROLE PERMISSIONS MATRIX                                  -->
<!-- ====================================================================== -->
<div class="modal fade" id="calendarPermissionsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:20px;">
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div>
                    <h5 class="modal-title fw-bold"><i class="bi bi-shield-lock-fill text-success me-2"></i>Role-Based Calendar Permissions</h5>
                    <small class="text-muted">Control calendar visibility, scheduling scope &amp; privilege boundaries across roles</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4">
                <div class="table-responsive">
                    <table class="table table-sm align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start">Role</th>
                                <th>View All</th>
                                <th>Company Events</th>
                                <th>Holidays</th>
                                <th>Shifts</th>
                                <th>Leave</th>
                                <th>Projects</th>
                                <th>Payroll</th>
                                <th>Invite Anyone</th>
                            </tr>
                        </thead>
                        <tbody id="permMatrixBody">
                            <tr><td colspan="9" class="py-4 text-muted">Loading permissions...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" onclick="saveRolePermissions()">Save Role Matrix</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($isHrOrAdmin): ?>
<!-- ====================================================================== -->
<!-- EXISTING MODAL: HR / ADMIN ASSIGN SHIFT                                 -->
<!-- ====================================================================== -->
<div class="modal fade" id="createShiftModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= url(($activeR === 'admin' ? 'admin' : 'hr') . '/shifts/create') ?>" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <?= csrf_field() ?>
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <h5 class="modal-title fw-bold"><i class="bi bi-clock-fill text-success me-2"></i>Assign Work Shift</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Employee</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">-- Choose Employee --</option>
                        <?php foreach ($allUsers as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= e($u['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Scheduled Date</label>
                        <input type="date" name="scheduled_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Shift Type</label>
                        <select name="shift_type_id" class="form-select" required>
                            <?php if (empty($shiftTypes)): ?>
                                <option value="">No active shift types</option>
                            <?php else: ?>
                                <?php foreach ($shiftTypes as $st): ?>
                                    <option value="<?= (int) $st['id'] ?>">
                                        <?= e($st['name']) ?> (<?= substr($st['start_time'], 0, 5) ?>-<?= substr($st['end_time'], 0, 5) ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success rounded-pill px-4">Assign Shift</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ====================================================================== -->
<!-- MODAL: CREATE TASK (EVERY USER: PRIVATE PERSONAL OR TEAM ASSIGN)        -->
<!-- ====================================================================== -->
<div class="modal fade" id="createTaskModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form id="createTaskForm" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <?= csrf_field() ?>
            <div class="modal-header border-0 px-4 pt-4 pb-2">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-check2-circle text-success me-2"></i>Add New Task</h5>
                    <small class="text-muted">Private personal tasks are visible &amp; editable only by you</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Task Title *</label>
                    <input type="text" name="title" id="taskTitleInput" class="form-control" required placeholder="e.g. Review sprint deliverables">
                </div>
                <?php if ($isAdminRole || $canManageProjects): ?>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Visibility / Assign To</label>
                    <select name="assigned_to_user_id" id="taskAssigneeSelect" class="form-select" onchange="document.getElementById('taskIsPrivateInput').value = this.value === '0' ? '1' : '0';">
                        <option value="0" selected>Private Personal Task (Only me — hidden from everyone else)</option>
                        <?php foreach ($allUsers as $u): ?>
                            <?php if ((int) $u['id'] === $meId) continue; ?>
                            <option value="<?= (int) $u['id'] ?>">Assign to Team Member: <?= e($u['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="is_private" id="taskIsPrivateInput" value="1">
                </div>
                <?php else: ?>
                    <input type="hidden" name="assigned_to_user_id" value="0">
                    <input type="hidden" name="is_private" value="1">
                    <div class="alert alert-success py-2 px-3 small mb-3 rounded-3">
                        <i class="bi bi-lock-fill me-1"></i> This task is <strong>private to you</strong> — only you can see and adjust it.
                    </div>
                <?php endif; ?>
                <div class="row g-2 mb-3">
                    <div class="col-5">
                        <label class="form-label small fw-bold">Due Date *</label>
                        <input type="date" name="due_date" id="taskDueDateInput" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-bold">Priority</label>
                        <select name="priority" id="taskPriorityInput" class="form-select">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div class="col-3">
                        <label class="form-label small fw-bold">Color</label>
                        <input type="color" name="color" id="taskColorInput" class="form-control form-control-color w-100" value="#6366f1" title="Pick task color">
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-3">
                    <small class="text-muted me-1 align-self-center">Quick colors:</small>
                    <?php foreach (['#10b981', '#3b82f6', '#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#ef4444', '#06b6d4'] as $swatch): ?>
                        <button type="button" class="btn btn-sm p-0 rounded-circle border" style="width:20px;height:20px;background:<?= $swatch ?>;" onclick="document.getElementById('taskColorInput').value='<?= $swatch ?>'"></button>
                    <?php endforeach; ?>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold">Description / Notes</label>
                    <textarea name="description" id="taskDescInput" class="form-control" rows="2" placeholder="Optional details..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" id="taskSaveBtn" class="btn btn-success rounded-pill px-4 fw-bold">Save Task</button>
            </div>
        </form>
    </div>
</div>

<script>
const CAL_CSRF = <?= json_encode(csrf_token()) ?>;
const CAL_BASE_URL = <?= json_encode(rtrim(url(''), '/')) ?>;
const CAL_INITIAL_VIEW = <?= json_encode($defaultView) ?>;
const CAL_USER_CAPS = <?= json_encode($capabilities) ?>;
const CAL_INITIAL_REMINDERS = <?= json_encode($dueReminders ?? []) ?>;
const CAL_TEAM_MEMBERS = <?= json_encode(array_map(function($u) use ($avatarUrlFor) {
    return [
        'id' => (int) $u['id'],
        'name' => $u['name'],
        'position' => $u['position'] ?: ucfirst($u['role']),
        'avatar' => $avatarUrlFor($u['avatar_path'] ?? null),
    ];
}, $teamMembers)) ?>;

let calendarInstance = null;
let currentMode = CAL_INITIAL_VIEW || 'timeline';
let timelineStartDate = startOfWeekMonday(new Date());
let cachedEvents = [];
let activeDetailEvent = null;

function calUrl(path) {
    return CAL_BASE_URL + '/' + String(path || '').replace(/^\/+/, '');
}

function showCalendarToast(msg, type = 'success') {
    const stack = document.getElementById('calToastStack');
    if (!stack) return;
    const div = document.createElement('div');
    div.className = 'cal-toast-item' + (type === 'error' ? ' error' : '');
    div.textContent = msg;
    stack.appendChild(div);
    setTimeout(() => { div.style.opacity = '0'; setTimeout(() => div.remove(), 300); }, 4500);
}
window.showCalendarToast = showCalendarToast;

function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function startOfWeekMonday(d) {
    const dt = new Date(d.getFullYear(), d.getMonth(), d.getDate());
    const day = dt.getDay();
    const diff = day === 0 ? -6 : 1 - day;
    dt.setDate(dt.getDate() + diff);
    return dt;
}

function isoDate(d) {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

function getSelectedCategoryFilterString() {
    const activeChips = Array.from(document.querySelectorAll('#calCategoryChips .cal-chip-filter.active'));
    const allChips = document.querySelectorAll('#calCategoryChips .cal-chip-filter');
    if (activeChips.length === 0) return '__none__';
    if (activeChips.length === allChips.length) return '';
    return activeChips.map(c => c.dataset.macro).join(',');
}

function buildFilterQuery(startIso, endIso) {
    const params = new URLSearchParams({
        start: startIso,
        end: endIso,
        search: (document.getElementById('calSearchInput')?.value || '').trim(),
        categories: getSelectedCategoryFilterString(),
        priority: document.getElementById('calPriorityFilter')?.value || '',
        role_scope: document.getElementById('calRoleScopeFilter')?.value || '',
        user_id: document.getElementById('calUserFilter')?.value || '0',
        timezone: document.getElementById('calTimezoneSelect')?.value || 'Asia/Colombo',
    });
    return params.toString();
}

function switchCalendarMode(mode) {
    currentMode = mode;
    document.querySelectorAll('.cal-switch-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.calView === mode);
    });

    const tlControls = document.getElementById('timelineControls');
    const gridWrap = document.getElementById('gridViewWrapper');
    const tlWrap = document.getElementById('timelineViewWrapper');

    if (mode === 'timeline') {
        gridWrap.classList.add('d-none');
        tlWrap.classList.remove('d-none');
        tlControls.classList.remove('d-none');
        tlControls.classList.add('d-flex');
        loadTimelineEvents();
    } else {
        tlWrap.classList.add('d-none');
        tlControls.classList.add('d-none');
        tlControls.classList.remove('d-flex');
        gridWrap.classList.remove('d-none');
        initOrSwitchFullCalendar(mode);
    }
}

function initOrSwitchFullCalendar(viewName) {
    const calEl = document.getElementById('calendar');
    if (!calEl) return;

    if (calendarInstance) {
        calendarInstance.changeView(viewName);
        calendarInstance.updateSize();
        calendarInstance.refetchEvents();
        return;
    }

    calendarInstance = new FullCalendar.Calendar(calEl, {
        initialView: viewName || 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next title',
            center: '',
            right: ''
        },
        height: 'auto',
        navLinks: true,
        selectable: true,
        selectMirror: true,
        editable: true,
        eventDisplay: 'block',
        dayMaxEvents: 4,
        eventContent: function(arg) {
            const p = arg.event.extendedProps || {};
            const iconCls = getEventIconClass(p);
            const timeText = arg.timeText ? `<span class="cal-fc-time">${escapeHtml(arg.timeText)}</span> ` : '';
            return {
                html: `<div class="cal-fc-pill-inner"><i class="bi ${iconCls} me-1"></i>${timeText}<span class="cal-fc-pill-title">${escapeHtml(arg.event.title)}</span></div>`
            };
        },
        events: function(fetchInfo, successCb, failureCb) {
            const qs = buildFilterQuery(fetchInfo.startStr, fetchInfo.endStr);
            fetch(calUrl('api/calendar/events?' + qs))
                .then(r => r.json())
                .then(data => {
                    cachedEvents = Array.isArray(data) ? data : [];
                    successCb(cachedEvents);
                })
                .catch(err => failureCb(err));
        },
        select: function(info) {
            openEventComposer({
                start: info.startStr,
                end: info.endStr,
                allDay: info.allDay
            });
        },
        eventDrop: function(info) {
            handleCalendarDragOrResize(info);
        },
        eventResize: function(info) {
            handleCalendarDragOrResize(info);
        },
        eventClick: function(info) {
            showEventDetailModal(info.event);
        }
    });

    calendarInstance.render();
}

function handleCalendarDragOrResize(info) {
    const props = info.event.extendedProps || {};
    fetch(calUrl('api/calendar/events/reschedule'), {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CAL_CSRF
        },
        body: JSON.stringify({
            source: props.source || 'calendar_event',
            entity_id: props.entity_id || 0,
            start: info.event.start ? info.event.start.toISOString() : info.event.startStr,
            end: info.event.end ? info.event.end.toISOString() : '',
            all_day: info.event.allDay ? 1 : 0
        })
    })
    .then(async res => ({ ok: res.ok, data: await res.json().catch(() => ({})) }))
    .then(({ ok, data }) => {
        if (!ok || data.error) {
            info.revert();
            showCalendarToast(data.error || 'Could not reschedule event.', 'error');
        } else {
            showCalendarToast(data.message || 'Event rescheduled.');
        }
    })
    .catch(() => {
        info.revert();
        showCalendarToast('Network error while rescheduling.', 'error');
    });
}

function reloadActiveCalendar() {
    if (currentMode === 'timeline') {
        loadTimelineEvents();
    } else if (calendarInstance) {
        calendarInstance.refetchEvents();
    }
}

function resetCalendarFilters() {
    document.getElementById('calSearchInput').value = '';
    document.getElementById('calPriorityFilter').value = '';
    document.getElementById('calRoleScopeFilter').value = '';
    const uf = document.getElementById('calUserFilter');
    if (uf) uf.value = '0';
    document.querySelectorAll('#calCategoryChips .cal-chip-filter').forEach(c => c.classList.add('active'));
    reloadActiveCalendar();
}

/* ---------- Timeline Renderer ---------- */
async function loadTimelineEvents() {
    const startDt = new Date(timelineStartDate);
    const endDt = new Date(timelineStartDate);
    endDt.setDate(endDt.getDate() + 13);

    const lbl = document.getElementById('tlRangeLabel');
    if (lbl) {
        lbl.textContent = startDt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
            + ' – ' + endDt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    // Always render calendar dates & team rows immediately so header dates never disappear
    renderTimelineGrid(startDt, Array.isArray(cachedEvents) ? cachedEvents : []);

    try {
        const qs = buildFilterQuery(isoDate(startDt), isoDate(endDt));
        const res = await fetch(calUrl('api/calendar/events?' + qs));
        if (!res.ok) {
            throw new Error('HTTP ' + res.status);
        }
        const json = await res.json();
        cachedEvents = Array.isArray(json) ? json : [];
        renderTimelineGrid(startDt, cachedEvents);
    } catch (e) {
        showCalendarToast('Calendar dates loaded, but events failed to sync.', 'error');
    }
}

function getEventIconClass(p) {
    if (p.visibility === 'self' && (p.category === 'task' || p.category === 'personal')) return 'bi-lock-fill';
    if (p.source === 'task' || p.category === 'task') return 'bi-check2-circle';
    if (p.source === 'meeting' || p.category === 'meeting') return 'bi-camera-video-fill';
    if (p.source === 'shift' || p.category === 'shift') return 'bi-clock-fill';
    if (p.source === 'leave' || p.category === 'leave') return 'bi-airplane-fill';
    if (p.source === 'holiday' || p.category === 'holiday') return 'bi-star-fill';
    if (['payroll', 'salary', 'payment', 'financial_report', 'audit'].includes(p.category)) return 'bi-cash-coin';
    return 'bi-calendar2-event-fill';
}

function buildDynamicBarStyle(hex) {
    const clean = /^#[0-9a-fA-F]{6}$/.test(hex || '') ? hex : '#10b981';
    const r = parseInt(clean.slice(1, 3), 16);
    const g = parseInt(clean.slice(3, 5), 16);
    const b = parseInt(clean.slice(5, 7), 16);
    const dr = Math.max(0, Math.round(r * 0.82));
    const dg = Math.max(0, Math.round(g * 0.82));
    const db = Math.max(0, Math.round(b * 0.82));
    const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
    const textColor = luminance > 0.72 ? '#0f172a' : '#ffffff';
    return `background:linear-gradient(135deg, ${clean} 0%, rgb(${dr},${dg},${db}) 100%); color:${textColor}; box-shadow:0 8px 18px -6px rgba(${r},${g},${b},0.48), inset 0 1px 0 rgba(255,255,255,0.28);`;
}

function renderTimelineGrid(startDt, events) {
    const container = document.getElementById('timelineGrid');
    const days = [];
    for (let i = 0; i < 14; i++) {
        const d = new Date(startDt);
        d.setDate(d.getDate() + i);
        days.push({
            iso: isoDate(d),
            dayName: d.toLocaleDateString('en-US', { weekday: 'short' }),
            dayNum: d.getDate(),
            isWeekend: d.getDay() === 0 || d.getDay() === 6,
            isToday: isoDate(d) === <?= json_encode($todayDate) ?>
        });
    }

    container.style.setProperty('--days', String(days.length));

    let html = `<div class="cal-tl-header"><div class="cal-tl-emp-head">Team Member</div><div class="cal-tl-days-head" style="--days:${days.length};">`;
    days.forEach(d => {
        html += `<div class="cal-tl-day-head ${d.isToday ? 'is-today' : ''}"><span class="dow">${d.dayName}</span><strong class="dom">${d.dayNum}</strong></div>`;
    });
    html += `</div></div><div class="cal-tl-body">`;

    const todayIdx = days.findIndex(d => d.isToday);
    if (todayIdx !== -1) {
        const pct = ((todayIdx + 0.5) / days.length) * 100;
        html += `<div class="cal-tl-today-line" style="left:calc(210px + (100% - 210px) * ${pct / 100});"></div>`;
    }

    const rows = CAL_TEAM_MEMBERS.length ? CAL_TEAM_MEMBERS : [{ id: 0, name: 'My Schedule', position: 'Employee', avatar: '' }];
    rows.forEach(emp => {
        const rangeStartIso = days[0].iso;
        const rangeEndIso = days[13].iso;

        const matched = events.filter(ev => {
            const p = ev.extendedProps || {};
            const isOwnerOrPart = Number(p.user_id) === emp.id || Number(p.owner_id) === emp.id || p.role_scope === 'all' || p.visibility === 'company' || p.source === 'holiday';
            if (!isOwnerOrPart) return false;
            const sIso = String(ev.start || '').slice(0, 10);
            const eIso = ev.end ? String(ev.end).slice(0, 10) : sIso;
            return sIso <= rangeEndIso && eIso >= rangeStartIso;
        });

        // Allocate non-overlapping lanes so multiple tasks on the same day stack cleanly
        const laneEnds = [];
        const laidOut = matched.map(ev => {
            const sIso = String(ev.start || '').slice(0, 10);
            let eIso = ev.end ? String(ev.end).slice(0, 10) : sIso;
            if (ev.allDay && ev.end && eIso > sIso) {
                const prevDay = new Date(eIso + 'T00:00:00');
                prevDay.setDate(prevDay.getDate() - 1);
                eIso = isoDate(prevDay);
            }
            const startIdx = Math.max(0, days.findIndex(d => d.iso >= sIso));
            let endIdx = days.findIndex(d => d.iso > eIso);
            if (endIdx === -1) endIdx = days.length;
            const span = Math.max(1, endIdx - startIdx);

            let lane = laneEnds.findIndex(lastEnd => lastEnd <= startIdx);
            if (lane === -1) {
                lane = laneEnds.length;
                laneEnds.push(startIdx + span);
            } else {
                laneEnds[lane] = startIdx + span;
            }
            return { ev, startIdx, span, lane };
        });

        const laneCount = Math.max(1, laneEnds.length);
        const trackHeight = Math.max(52, laneCount * 35 + 10);

        html += `<div class="cal-tl-row" style="min-height:${trackHeight + 2}px;"><div class="cal-tl-emp-cell">
            ${emp.avatar ? `<img src="${escapeHtml(emp.avatar)}" class="cal-tl-avatar">` : ''}
            <div class="min-w-0"><div class="cal-tl-emp-name">${escapeHtml(emp.name)}</div><div class="cal-tl-emp-role">${escapeHtml(emp.position)}</div></div>
        </div><div class="cal-tl-cells-track" style="--days:${days.length}; height:${trackHeight}px;">`;

        days.forEach(d => {
            html += `<div class="cal-tl-cell ${d.isWeekend ? 'is-weekend' : ''} ${d.isToday ? 'is-today-col' : ''} is-clickable" onclick="openEventComposer({start:'${d.iso}T09:00:00', end:'${d.iso}T10:00:00', allDay:false})"></div>`;
        });

        laidOut.forEach(({ ev, startIdx, span, lane }) => {
            const p = ev.extendedProps || {};
            const leftPct = (startIdx / days.length) * 100;
            const widthPct = (span / days.length) * 100;
            const iconCls = getEventIconClass(p);

            const isPendingLeave = p.source === 'leave' && p.status === 'pending';
            const barStyle = isPendingLeave ? '' : buildDynamicBarStyle(ev.color);
            const barCls = isPendingLeave ? 'bar-leave-pending' : '';
            const statusBadge = (span >= 2 && p.status)
                ? `<span class="cal-tl-ev-status">${escapeHtml(String(p.status).replace('_', ' '))}</span>`
                : '';

            html += `<button type="button" class="cal-tl-event ${barCls}"
                style="left:calc(${leftPct}% + 2px); width:calc(${widthPct}% - 4px); top:${6 + (lane * 35)}px; ${barStyle}"
                onclick="openDetailById('${escapeHtml(ev.id)}')" title="${escapeHtml(ev.title)}">
                <span class="cal-tl-ev-left"><i class="bi ${iconCls} flex-shrink-0"></i><span class="text-truncate">${escapeHtml(ev.title)}</span></span>
                ${statusBadge}
            </button>`;
        });

        html += `</div></div>`;
    });

    html += `</div>`;
    container.innerHTML = html;
}

function openDetailById(evId) {
    const raw = cachedEvents.find(e => e.id === evId);
    if (!raw) return;
    showEventDetailModal({
        id: raw.id,
        title: raw.title,
        start: raw.start ? new Date(raw.start) : null,
        end: raw.end ? new Date(raw.end) : null,
        allDay: !!raw.allDay,
        backgroundColor: raw.color,
        extendedProps: raw.extendedProps || {}
    });
}

/* ---------- Event Detail & RSVP ---------- */
function showEventDetailModal(fcEvent) {
    activeDetailEvent = fcEvent;
    const p = fcEvent.extendedProps || {};
    document.getElementById('edTitle').textContent = fcEvent.title;
    document.getElementById('edTypeBadge').textContent = String(p.category || p.type || 'event').replace('_', ' ').toUpperCase();
    document.getElementById('edPriorityBadge').textContent = 'Priority: ' + String(p.priority || 'medium').toUpperCase();
    document.getElementById('edHeader').style.background = fcEvent.backgroundColor || '#10b981';

    const recBadge = document.getElementById('edRecurrenceBadge');
    recBadge.classList.toggle('d-none', !p.recurrence_type || p.recurrence_type === 'none');

    const startTxt = fcEvent.start ? fcEvent.start.toLocaleString() : '';
    const endTxt = fcEvent.end ? ' → ' + fcEvent.end.toLocaleString() : '';
    document.getElementById('edTime').textContent = startTxt + endTxt + (p.timezone ? ` (${p.timezone})` : '');

    const locRow = document.getElementById('edLocationRow');
    if (p.location) {
        locRow.classList.remove('d-none');
        document.getElementById('edLocation').textContent = p.location;
    } else {
        locRow.classList.add('d-none');
    }

    document.getElementById('edDesc').textContent = p.description || 'No description provided.';

    const notesRow = document.getElementById('edNotesRow');
    if (p.notes) {
        notesRow.classList.remove('d-none');
        document.getElementById('edNotes').textContent = p.notes;
    } else {
        notesRow.classList.add('d-none');
    }

    // Attachments
    const attWrap = document.getElementById('edAttachmentsWrap');
    const attList = document.getElementById('edAttachmentsList');
    if (Array.isArray(p.attachments) && p.attachments.length) {
        attWrap.classList.remove('d-none');
        attList.innerHTML = p.attachments.map(a =>
            `<a href="${escapeHtml(a.download_url)}" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="bi bi-file-earmark-arrow-down me-1"></i>${escapeHtml(a.original_name)}</a>`
        ).join('');
    } else {
        attWrap.classList.add('d-none');
    }

    // Participants & RSVP
    const partList = document.getElementById('edParticipantsList');
    const rsvpBox = document.getElementById('edRsvpActions');
    if (Array.isArray(p.participants) && p.participants.length) {
        partList.innerHTML = p.participants.map(pt => {
            const cls = pt.rsvp_status === 'accepted' ? 'bg-success' : (pt.rsvp_status === 'declined' ? 'bg-danger' : (pt.rsvp_status === 'maybe' ? 'bg-warning text-dark' : 'bg-secondary'));
            return `<div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                <span>${escapeHtml(pt.name)}</span>
                <span class="badge ${cls}">${escapeHtml(pt.rsvp_status)}</span>
            </div>`;
        }).join('');
        rsvpBox.classList.toggle('d-none', p.source !== 'calendar_event');
    } else {
        partList.innerHTML = '<span class="text-muted">No external invitees</span>';
        rsvpBox.classList.add('d-none');
    }

    // Video Join Link
    const vidBtn = document.getElementById('edVideoBtn');
    if (p.video_link) {
        vidBtn.href = p.video_link;
        vidBtn.classList.remove('d-none');
    } else {
        vidBtn.classList.add('d-none');
    }

    // Edit & Delete permissions
    document.getElementById('edEditBtn').classList.toggle('d-none', !p.can_edit || p.source !== 'calendar_event');
    document.getElementById('edDeleteBtn').classList.toggle('d-none', !p.can_delete);

    bootstrap.Modal.getOrCreateInstance(document.getElementById('eventDetailsModal')).show();
}

function submitEventRsvp(status) {
    if (!activeDetailEvent) return;
    const id = activeDetailEvent.extendedProps?.entity_id;
    if (!id) return;

    fetch(calUrl(`api/calendar/events/${id}/rsvp`), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CAL_CSRF },
        body: JSON.stringify({ rsvp_status: status })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showCalendarToast('RSVP updated: ' + status.toUpperCase());
            bootstrap.Modal.getInstance(document.getElementById('eventDetailsModal'))?.hide();
            reloadActiveCalendar();
        } else {
            showCalendarToast(d.error || 'Failed to save RSVP.', 'error');
        }
    });
}

function deleteCurrentDetailEvent() {
    if (!activeDetailEvent || !confirm('Delete this event and notify participants?')) return;
    const p = activeDetailEvent.extendedProps || {};
    fetch(calUrl(`api/calendar/events/${p.entity_id}/delete`), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CAL_CSRF },
        body: JSON.stringify({ source: p.source || 'calendar_event' })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showCalendarToast(d.message || 'Deleted.');
            bootstrap.Modal.getInstance(document.getElementById('eventDetailsModal'))?.hide();
            reloadActiveCalendar();
        } else {
            showCalendarToast(d.error || 'Delete failed.', 'error');
        }
    });
}

function editCurrentDetailEvent() {
    if (!activeDetailEvent) return;
    bootstrap.Modal.getInstance(document.getElementById('eventDetailsModal'))?.hide();
    openEventComposer(null, activeDetailEvent);
}

/* ---------- Create / Edit Event Composer ---------- */
function toDatetimeLocalValue(dtOrStr, fallbackOffsetHours = 0) {
    let d = dtOrStr ? new Date(dtOrStr) : new Date();
    if (isNaN(d.getTime())) d = new Date();
    if (fallbackOffsetHours && !dtOrStr) d.setHours(d.getHours() + fallbackOffsetHours);
    const pad = n => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

function openEventComposer(rangeSelection = null, existingEvent = null) {
    const form = document.getElementById('calendarEventForm');
    form.reset();
    document.getElementById('evId').value = '';
    document.getElementById('evExistingAttachments').innerHTML = '';
    document.querySelectorAll('.avail-badge').forEach(b => { b.textContent = ''; b.className = 'badge bg-light text-secondary avail-badge'; });

    if (existingEvent) {
        const p = existingEvent.extendedProps || {};
        document.getElementById('calEventModalTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Edit Event';
        document.getElementById('evId').value = p.entity_id || '';
        document.getElementById('evTitle').value = existingEvent.title || '';
        document.getElementById('evCategory').value = p.category || 'personal';
        document.getElementById('evColor').value = existingEvent.backgroundColor || '#10b981';
        document.getElementById('evStart').value = toDatetimeLocalValue(existingEvent.start);
        document.getElementById('evEnd').value = existingEvent.end ? toDatetimeLocalValue(existingEvent.end) : '';
        document.getElementById('evAllDay').checked = !!existingEvent.allDay;
        document.getElementById('evTimezone').value = p.timezone || document.getElementById('calTimezoneSelect').value;
        document.getElementById('evPriority').value = p.priority || 'medium';
        document.getElementById('evStatus').value = p.status || 'scheduled';
        document.getElementById('evVisibility').value = p.visibility || 'self';
        document.getElementById('evRoleScope').value = p.role_scope || 'employee';
        document.getElementById('evLocation').value = p.location || '';
        document.getElementById('evVideoLink').value = p.video_link || '';
        document.getElementById('evDescription').value = p.description || '';
        document.getElementById('evNotes').value = p.notes || '';
        document.getElementById('evRecType').value = p.recurrence_type || 'none';
        document.getElementById('evRecInterval').value = p.recurrence_interval || 1;
        document.getElementById('evRecEndDate').value = p.recurrence_end_date || '';
        document.getElementById('evRecDaysInput').value = p.recurrence_days || '';

        const gSel = document.getElementById('evGroupId');
        if (gSel && p.group_id) gSel.value = p.group_id;
        const prSel = document.getElementById('evProjectId');
        if (prSel && p.project_id) prSel.value = p.project_id;

        // Precheck participants & reminders
        const pIds = (p.participants || []).map(x => Number(x.user_id));
        document.querySelectorAll('.ev-part-chk').forEach(chk => {
            chk.checked = pIds.includes(Number(chk.value));
        });
        const rMins = (p.reminders || []).map(Number);
        document.querySelectorAll('.ev-rem-chk').forEach(chk => {
            chk.checked = rMins.includes(Number(chk.value));
        });

        // Existing attachments with delete checkbox
        if (Array.isArray(p.attachments) && p.attachments.length) {
            document.getElementById('evExistingAttachments').innerHTML = p.attachments.map(a =>
                `<label class="badge bg-light text-dark border p-2 d-inline-flex align-items-center gap-2">
                    <span>${escapeHtml(a.original_name)}</span>
                    <input type="checkbox" name="remove_attachment_ids[]" value="${a.id}"> <small class="text-danger">Remove</small>
                </label>`
            ).join('');
        }
    } else {
        document.getElementById('calEventModalTitle').innerHTML = '<i class="bi bi-calendar2-plus me-2"></i>Schedule Event';
        const nowStart = rangeSelection?.start ? toDatetimeLocalValue(rangeSelection.start) : toDatetimeLocalValue(null);
        const nowEnd   = rangeSelection?.end ? toDatetimeLocalValue(rangeSelection.end) : toDatetimeLocalValue(null, 1);
        document.getElementById('evStart').value = nowStart;
        document.getElementById('evEnd').value = nowEnd;
        document.getElementById('evAllDay').checked = !!(rangeSelection?.allDay);
        document.getElementById('evTimezone').value = document.getElementById('calTimezoneSelect').value;
        onCategoryChanged(document.getElementById('evCategory').value);
    }

    onVisibilityChanged(document.getElementById('evVisibility').value);
    onRecurrenceChanged(document.getElementById('evRecType').value);
    syncWeekdayButtonsFromHidden();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('calendarEventModal')).show();
}

function onCategoryChanged(cat) {
    const opt = document.querySelector(`#evCategory option[value="${cat}"]`);
    if (opt?.dataset.color) {
        document.getElementById('evColor').value = opt.dataset.color;
    }
    const holidayWrap = document.getElementById('evHolidaySyncWrap');
    if (holidayWrap) holidayWrap.classList.toggle('d-none', cat !== 'holiday');
}

function onVisibilityChanged(vis) {
    document.getElementById('evGroupWrap').classList.toggle('d-none', vis !== 'group');
}

function onRecurrenceChanged(type) {
    const showExtra = type !== 'none';
    document.querySelectorAll('.rec-extra').forEach(el => el.classList.toggle('d-none', !showExtra));
    document.getElementById('evRecCustomDaysWrap').classList.toggle('d-none', type !== 'custom');
}

function syncWeekdayButtonsFromHidden() {
    const selected = String(document.getElementById('evRecDaysInput').value || '').split(',').filter(Boolean);
    document.querySelectorAll('#evWeekdayPills .cal-weekday-btn').forEach(btn => {
        btn.classList.toggle('active', selected.includes(btn.dataset.day));
    });
}

function autoFillJitsiLink() {
    const t = (document.getElementById('evTitle').value || 'Meeting').replace(/[^a-zA-Z0-9]/g, '').slice(0, 14);
    const rand = Math.random().toString(36).slice(2, 7);
    document.getElementById('evVideoLink').value = `https://meet.jit.si/UFOSE-${t || 'Room'}-${rand}`;
}

function filterParticipantRows(q) {
    const term = q.trim().toLowerCase();
    document.querySelectorAll('#evParticipantList .cal-participant-row').forEach(row => {
        row.style.display = !term || (row.dataset.name || '').includes(term) ? '' : 'none';
    });
}

function runAvailabilityCheck() {
    const checked = Array.from(document.querySelectorAll('.ev-part-chk:checked')).map(c => c.value);
    if (!checked.length) {
        showCalendarToast('Select at least one participant first.', 'error');
        return;
    }
    const qs = new URLSearchParams({
        user_ids: checked.join(','),
        start: document.getElementById('evStart').value,
        end: document.getElementById('evEnd').value,
        exclude_event_id: document.getElementById('evId').value || '0'
    });
    fetch(calUrl('api/calendar/availability?' + qs.toString()))
        .then(r => r.json())
        .then(data => {
            (data.availability || []).forEach(item => {
                const badge = document.querySelector(`.avail-badge[data-uid="${item.user_id}"]`);
                if (!badge) return;
                if (item.status === 'available') {
                    badge.className = 'badge bg-success-subtle text-success avail-badge';
                    badge.textContent = 'Available';
                } else {
                    badge.className = 'badge bg-danger-subtle text-danger avail-badge';
                    badge.textContent = item.conflicts[0] || 'Busy';
                }
            });
        });
}

/* ---------- Preferences, Push & Permissions ---------- */
function openPreferencesModal() {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('calendarPrefsModal')).show();
}

function requestBrowserPushPermission() {
    if (!('Notification' in window)) {
        showCalendarToast('This browser does not support desktop notifications.', 'error');
        return;
    }
    Notification.requestPermission().then(perm => {
        showCalendarToast(perm === 'granted' ? 'Push notifications enabled!' : 'Push permission denied in browser.', perm === 'granted' ? 'success' : 'error');
    });
}

function saveCalendarPreferences(e) {
    e.preventDefault();
    const tz = document.getElementById('prefTimezone').value;
    const view = document.getElementById('prefView').value;
    document.getElementById('calTimezoneSelect').value = tz;

    fetch(calUrl('api/calendar/preferences'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CAL_CSRF },
        body: JSON.stringify({
            timezone: tz,
            default_view: view,
            default_reminder_minutes: document.getElementById('prefReminderMin').value,
            email_notifications: document.getElementById('prefEmail').checked ? 1 : 0,
            push_notifications: document.getElementById('prefPush').checked ? 1 : 0,
        })
    })
    .then(r => r.json())
    .then(d => {
        showCalendarToast(d.message || 'Preferences saved.');
        bootstrap.Modal.getInstance(document.getElementById('calendarPrefsModal'))?.hide();
        reloadActiveCalendar();
    });
    return false;
}

function openPermissionsModal() {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('calendarPermissionsModal'));
    modal.show();
    fetch(calUrl('api/calendar/permissions'))
        .then(r => r.json())
        .then(data => {
            const tbody = document.getElementById('permMatrixBody');
            const cols = ['can_view_all','can_create_company','can_manage_holidays','can_manage_shifts','can_manage_leave','can_manage_projects','can_manage_payroll','can_invite_anyone'];
            tbody.innerHTML = (data.permissions || []).map(row => {
                const locked = row.role_key === 'admin' ? 'disabled' : '';
                return `<tr data-role-key="${escapeHtml(row.role_key)}">
                    <td class="text-start fw-bold text-capitalize">${escapeHtml(row.role_key.replace('_', ' '))}</td>
                    ${cols.map(c => `<td><input type="checkbox" class="form-check-input perm-chk" data-col="${c}" ${Number(row[c]) ? 'checked' : ''} ${locked}></td>`).join('')}
                </tr>`;
            }).join('');
        });
}

function saveRolePermissions() {
    const payload = [];
    document.querySelectorAll('#permMatrixBody tr[data-role-key]').forEach(tr => {
        const obj = { role_key: tr.dataset.roleKey };
        tr.querySelectorAll('.perm-chk').forEach(chk => {
            obj[chk.dataset.col] = chk.checked ? 1 : 0;
        });
        obj.can_manage_permissions = tr.dataset.roleKey === 'admin' ? 1 : 0;
        payload.push(obj);
    });

    fetch(calUrl('api/calendar/permissions'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CAL_CSRF },
        body: JSON.stringify({ permissions: payload })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showCalendarToast('Calendar role permissions updated!');
            bootstrap.Modal.getInstance(document.getElementById('calendarPermissionsModal'))?.hide();
        } else {
            showCalendarToast(d.error || 'Could not update permissions.', 'error');
        }
    });
}

function askCalendarFozzy(e) {
    e.preventDefault();
    const input = document.getElementById('calAiPromptInput');
    const replyBox = document.getElementById('calAiReplyBox');
    const prompt = (input?.value || '').trim();
    if (!prompt) return false;

    replyBox.classList.remove('d-none');
    replyBox.textContent = 'Checking schedule with Fozzy...';

    fetch(calUrl('api/fozzy/chat'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CAL_CSRF },
        body: JSON.stringify({ message: prompt, _csrf_token: CAL_CSRF })
    })
    .then(r => r.json())
    .then(data => {
        replyBox.textContent = data.reply || 'All caught up on your schedule!';
        input.value = '';
    })
    .catch(() => { replyBox.textContent = 'Busy right now — try again in a moment!'; });
    return false;
}

document.addEventListener('DOMContentLoaded', () => {
    // View switcher
    document.querySelectorAll('.cal-switch-btn').forEach(btn => {
        btn.addEventListener('click', () => switchCalendarMode(btn.dataset.calView));
    });

    // Category filter chips
    document.querySelectorAll('#calCategoryChips .cal-chip-filter').forEach(chip => {
        chip.addEventListener('click', () => {
            chip.classList.toggle('active');
            reloadActiveCalendar();
        });
    });

    // Live filters
    let searchTimer = null;
    document.getElementById('calSearchInput')?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(reloadActiveCalendar, 260);
    });
    ['calPriorityFilter', 'calRoleScopeFilter', 'calUserFilter', 'calTimezoneSelect'].forEach(id => {
        document.getElementById(id)?.addEventListener('change', reloadActiveCalendar);
    });

    // Today & Timeline navigation
    document.getElementById('calJumpTodayBtn')?.addEventListener('click', () => {
        if (currentMode === 'timeline') {
            timelineStartDate = startOfWeekMonday(new Date());
            loadTimelineEvents();
        } else if (calendarInstance) {
            calendarInstance.today();
        }
    });
    document.getElementById('tlPrevBtn')?.addEventListener('click', () => {
        timelineStartDate.setDate(timelineStartDate.getDate() - 14);
        loadTimelineEvents();
    });
    document.getElementById('tlNextBtn')?.addEventListener('click', () => {
        timelineStartDate.setDate(timelineStartDate.getDate() + 14);
        loadTimelineEvents();
    });

    // Custom weekday pills
    document.querySelectorAll('#evWeekdayPills .cal-weekday-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.classList.toggle('active');
            const vals = Array.from(document.querySelectorAll('#evWeekdayPills .cal-weekday-btn.active')).map(b => b.dataset.day);
            document.getElementById('evRecDaysInput').value = vals.join(',');
        });
    });

    // Submit Create / Edit Event Form via FormData (supports file attachments)
    document.getElementById('calendarEventForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const evId = document.getElementById('evId').value;
        const endpoint = evId ? `api/calendar/events/${evId}/update` : 'api/calendar/events/create';
        const btn = document.getElementById('evSaveBtn');
        btn.disabled = true;

        const fd = new FormData(this);
        fetch(calUrl(endpoint), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CAL_CSRF },
            body: fd
        })
        .then(r => r.json())
        .then(d => {
            btn.disabled = false;
            if (d.success) {
                showCalendarToast(d.message || 'Event saved!');
                bootstrap.Modal.getInstance(document.getElementById('calendarEventModal'))?.hide();
                reloadActiveCalendar();
            } else {
                showCalendarToast(d.error || 'Could not save event.', 'error');
            }
        })
        .catch(() => {
            btn.disabled = false;
            showCalendarToast('Network error saving event.', 'error');
        });
    });

    // Ensure Bootstrap modals sit directly under <body> so .app-wrapper stacking context never blocks them
    document.querySelectorAll('.content-area .modal').forEach(modalEl => {
        document.body.appendChild(modalEl);
    });

    // Submit Create Task Form via AJAX (private personal task for everyone + team assign for Admin/PM)
    document.getElementById('createTaskForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('taskSaveBtn');
        btn.disabled = true;
        const fd = new FormData(this);
        fetch(calUrl('api/calendar/tasks/create'), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': CAL_CSRF },
            body: fd
        })
        .then(r => r.json())
        .then(d => {
            btn.disabled = false;
            if (d.success) {
                showCalendarToast(d.message || 'Task added!');
                this.reset();
                document.getElementById('taskDueDateInput').value = <?= json_encode(date('Y-m-d')) ?>;
                bootstrap.Modal.getInstance(document.getElementById('createTaskModal'))?.hide();
                reloadActiveCalendar();
            } else {
                showCalendarToast(d.error || 'Could not add task.', 'error');
            }
        })
        .catch(() => {
            btn.disabled = false;
            showCalendarToast('Network error adding task.', 'error');
        });
    });

    // Fire any due reminders rendered on load
    if (Array.isArray(CAL_INITIAL_REMINDERS) && CAL_INITIAL_REMINDERS.length) {
        CAL_INITIAL_REMINDERS.forEach(r => showCalendarToast(r.title + ' — ' + r.body, 'info'));
    }

    // Boot default calendar mode
    switchCalendarMode(currentMode);
});
</script>
