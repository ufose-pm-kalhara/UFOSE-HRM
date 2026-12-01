<?php
/**
 * CalendarNotificationService — Dispatches real-time in-app, email, and push-ready
 * calendar notifications (invitations, reminders, updates, RSVPs, deadlines, cancellations).
 */

namespace App\Services;

use App\Core\Database;
use PHPMailer\PHPMailer\PHPMailer;

class CalendarNotificationService
{
    /**
     * Send an email via PHPMailer using .env SMTP settings (fails safely if unconfigured).
     */
    public static function sendEmail(string $toEmail, string $toName, string $subject, string $htmlBody): bool
    {
        $smtpUser = trim((string)($_ENV['SMTP_USER'] ?? ''));
        $smtpPass = trim((string)($_ENV['SMTP_PASS'] ?? ''));
        $smtpHost = trim((string)($_ENV['SMTP_HOST'] ?? ''));
        if ($smtpHost === '' || $smtpUser === '' || $smtpPass === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (!class_exists(PHPMailer::class)) {
            return false;
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $smtpHost;
            $mail->SMTPAuth = true;
            $mail->Username = $smtpUser;
            $mail->Password = $smtpPass;
            $port = (int)($_ENV['SMTP_PORT'] ?? 587);
            $mail->Port = $port;
            $mail->SMTPSecure = ($port === 465) ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Timeout = 6;
            $mail->CharSet = 'UTF-8';

            $fromEmail = trim((string)($_ENV['SMTP_FROM_EMAIL'] ?? $smtpUser));
            $fromName  = trim((string)($_ENV['SMTP_FROM_NAME'] ?? 'UFOSE HRM'));
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = trim(strip_tags(str_replace(['<br>', '<br/>', '</p>'], "\n", $htmlBody)));

            return $mail->send();
        } catch (\Throwable $e) {
            error_log('Calendar email dispatch skipped: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get user notification preferences with safe fallback if SQL upgrade is not yet imported.
     */
    public static function getUserPreferences(int $userId): array
    {
        $defaults = [
            'timezone' => 'Asia/Colombo',
            'default_view' => 'timeline',
            'default_reminder_minutes' => 15,
            'email_notifications' => 1,
            'push_notifications' => 0,
            'in_app_notifications' => 1,
        ];

        try {
            $db = Database::getInstance();
            $row = $db->fetch("SELECT * FROM calendar_user_preferences WHERE user_id = ?", [$userId]);
            return $row ? array_merge($defaults, $row) : $defaults;
        } catch (\Throwable $e) {
            return $defaults;
        }
    }

    /**
     * Notify one user across in-app DB + optional email.
     */
    public static function dispatchToUser(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $link = null,
        bool $sendEmail = true
    ): void {
        try {
            $prefs = self::getUserPreferences($userId);

            if ((int)($prefs['in_app_notifications'] ?? 1) === 1) {
                NotificationService::notify($userId, $type, $title, $message, $link ?? url('shared/calendar'));
            }

            if ($sendEmail && (int)($prefs['email_notifications'] ?? 1) === 1) {
                $db = Database::getInstance();
                $user = $db->fetch("SELECT name, email FROM users WHERE id = ? AND status = 'active'", [$userId]);
                if ($user && !empty($user['email'])) {
                    $calendarUrl = htmlspecialchars($link ?? url('shared/calendar'), ENT_QUOTES, 'UTF-8');
                    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
                    $safeMsg   = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));
                    $html = "<div style='font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:20px;border:1px solid #d1fae5;border-radius:12px;'>"
                          . "<h2 style='color:#059669;margin-top:0;'>{$safeTitle}</h2>"
                          . "<p style='color:#1f2937;line-height:1.6;'>{$safeMsg}</p>"
                          . "<p style='margin-top:20px;'><a href='{$calendarUrl}' style='background:#10b981;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:bold;'>Open Calendar</a></p>"
                          . "</div>";
                    self::sendEmail($user['email'], $user['name'], "[UFOSE HRM] {$title}", $html);
                }
            }
        } catch (\Throwable $e) {
            error_log('Calendar dispatchToUser error: ' . $e->getMessage());
        }
    }

    /**
     * Notify participants & target audience of an event change (created/invited/updated/rescheduled/cancelled).
     */
    public static function notifyEventAction(
        array $event,
        string $action,
        int $actorId,
        array $recipientUserIds = [],
        string $extraNote = ''
    ): void {
        $recipientIds = array_values(array_unique(array_filter(array_map('intval', $recipientUserIds), fn($id) => $id > 0 && $id !== $actorId)));
        if (empty($recipientIds)) {
            return;
        }

        $titleText = (string)($event['title'] ?? 'Calendar Event');
        $startStr  = !empty($event['start_datetime']) ? date('M d, Y g:i A', strtotime($event['start_datetime'])) : '';
        $locStr    = !empty($event['location']) ? " | Location: {$event['location']}" : '';

        switch ($action) {
            case 'invited':
                $type = 'calendar_invite';
                $title = "Invitation: {$titleText}";
                $msg = "You have been invited to '{$titleText}' on {$startStr}.{$locStr}";
                break;
            case 'rescheduled':
                $type = 'calendar_rescheduled';
                $title = "Rescheduled: {$titleText}";
                $msg = "Schedule updated for '{$titleText}'. New time: {$startStr}.{$locStr}";
                break;
            case 'cancelled':
                $type = 'calendar_cancelled';
                $title = "Cancelled: {$titleText}";
                $msg = "'{$titleText}' scheduled for {$startStr} has been cancelled.";
                break;
            case 'rsvp':
                $type = 'calendar_rsvp';
                $title = "RSVP Update: {$titleText}";
                $msg = $extraNote ?: "A participant updated their RSVP for '{$titleText}'.";
                break;
            default:
                $type = 'calendar_updated';
                $title = "Updated: {$titleText}";
                $msg = "Details changed for '{$titleText}' ({$startStr}).{$locStr}";
                break;
        }

        if ($extraNote !== '' && $action !== 'rsvp') {
            $msg .= ' ' . $extraNote;
        }

        $link = url('shared/calendar') . '?event=' . (int)($event['id'] ?? 0);
        foreach ($recipientIds as $uid) {
            self::dispatchToUser($uid, $type, $title, $msg, $link, true);
        }
    }

    /**
     * Poll due reminders for the authenticated user.
     * Fires in-app notifications + optional emails, and returns push-ready items for browser alerts.
     */
    public static function processDueReminders(int $userId): array
    {
        $duePush = [];
        try {
            $db = Database::getInstance();
            // Verify upgraded table exists
            $exists = $db->fetchAll("SHOW TABLES LIKE 'calendar_event_reminders'");
            if (empty($exists)) {
                return [];
            }

            $rows = $db->fetchAll(
                "SELECT r.*, e.title, e.start_datetime, e.end_datetime, e.location, e.video_link, e.priority, e.category, e.recurrence_type, e.recurrence_interval
                 FROM calendar_event_reminders r
                 JOIN calendar_events e ON e.id = r.event_id
                 WHERE r.user_id = ?
                   AND e.status != 'cancelled'",
                [$userId]
            );

            $now = time();
            $prefs = self::getUserPreferences($userId);

            foreach ($rows as $row) {
                $occTs = self::nextOrActiveOccurrenceTimestamp($row, $now);
                if ($occTs === null) {
                    continue;
                }

                $minutes = max(1, (int)$row['minutes_before']);
                $triggerTs = $occTs - ($minutes * 60);
                // Due window: between trigger time and occurrence start (+ 2 mins grace)
                if ($now < $triggerTs || $now > ($occTs + 120)) {
                    continue;
                }

                $occKey = date('Y-m-d H:i:s', $occTs);
                if (!empty($row['sent_for_occurrence']) && $row['sent_for_occurrence'] === $occKey) {
                    continue;
                }

                $humanLead = $minutes >= 1440
                    ? round($minutes / 1440) . ' day(s)'
                    : ($minutes >= 60 ? round($minutes / 60) . ' hour(s)' : "{$minutes} minutes");

                $title = "Upcoming in {$humanLead}: {$row['title']}";
                $whenText = date('M d, Y g:i A', $occTs);
                $msg = "Starts at {$whenText}" . (!empty($row['location']) ? " ({$row['location']})" : '.');
                $link = url('shared/calendar') . '?event=' . (int)$row['event_id'];

                if ((int)$row['channel_in_app'] === 1 && (int)$prefs['in_app_notifications'] === 1) {
                    NotificationService::notify($userId, 'calendar_reminder', $title, $msg, $link);
                }
                if ((int)$row['channel_email'] === 1 && (int)$prefs['email_notifications'] === 1) {
                    $u = $db->fetch("SELECT name, email FROM users WHERE id = ?", [$userId]);
                    if ($u && !empty($u['email'])) {
                        self::sendEmail($u['email'], $u['name'], "[Reminder] {$row['title']}", "<p><strong>{$title}</strong></p><p>{$msg}</p>");
                    }
                }

                $db->update('calendar_event_reminders', [
                    'sent_for_occurrence' => $occKey,
                    'last_sent_at' => date('Y-m-d H:i:s'),
                ], ['id' => (int)$row['id']]);

                if ((int)$row['channel_push'] === 1) {
                    $duePush[] = [
                        'event_id' => (int)$row['event_id'],
                        'title' => $title,
                        'body' => $msg,
                        'link' => $link,
                        'priority' => $row['priority'] ?? 'medium',
                    ];
                }
            }
        } catch (\Throwable $e) {
            error_log('Calendar reminder poll failed: ' . $e->getMessage());
        }

        return $duePush;
    }

    /**
     * Resolve timestamp of current or next upcoming occurrence close to $now.
     */
    private static function nextOrActiveOccurrenceTimestamp(array $row, int $now): ?int
    {
        $baseTs = strtotime((string)$row['start_datetime']);
        if (!$baseTs) {
            return null;
        }
        $recType = $row['recurrence_type'] ?? 'none';
        $interval = max(1, (int)($row['recurrence_interval'] ?? 1));

        if ($recType === 'none') {
            return $baseTs;
        }

        $cursor = $baseTs;
        $guard = 0;
        while ($cursor < ($now - 120) && $guard < 400) {
            $guard++;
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
        return $cursor ?: null;
    }
}
