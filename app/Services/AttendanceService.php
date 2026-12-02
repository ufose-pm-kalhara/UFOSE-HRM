<?php
/**
 * AttendanceService — Shared attendance lifecycle utilities (including 24-hour auto clock-out).
 */

namespace App\Services;

use App\Core\Database;

class AttendanceService
{
    public const AUTO_CLOCKOUT_MAX_SECONDS = 86400; // 24 hours

    private static bool $sweptThisRequest = false;

    /**
     * Automatically clock out any active work sessions ('clocked_in' or 'on_break')
     * that have been open for 24 hours or longer (with or without a break).
     */
    public static function autoClockOutExpired(?Database $db = null, bool $force = false): int
    {
        if (self::$sweptThisRequest && !$force) {
            return 0;
        }
        self::$sweptThisRequest = true;

        try {
            $db = $db ?? Database::getInstance();
            $nowTs = time();
            $cutoff = date('Y-m-d H:i:s', $nowTs - self::AUTO_CLOCKOUT_MAX_SECONDS);

            $staleRows = $db->fetchAll(
                "SELECT * FROM attendance
                 WHERE status IN ('clocked_in', 'on_break')
                   AND clock_in_at IS NOT NULL
                   AND clock_in_at <= ?",
                [$cutoff]
            );

            if (empty($staleRows)) {
                return 0;
            }

            $closedCount = 0;
            foreach ($staleRows as $att) {
                if (self::closeExpiredRecord($db, $att)) {
                    $closedCount++;
                }
            }
            return $closedCount;
        } catch (\Throwable $e) {
            error_log('AttendanceService::autoClockOutExpired failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Close a single expired active attendance row at the 24-hour cap.
     */
    private static function closeExpiredRecord(Database $db, array $att): bool
    {
        $clockInTs = strtotime((string) ($att['clock_in_at'] ?? ''));
        if (!$clockInTs) {
            return false;
        }

        $autoClockOutTs = $clockInTs + self::AUTO_CLOCKOUT_MAX_SECONDS;
        $currentStatus  = (string) ($att['status'] ?? '');
        $breakMinutes   = (int) ($att['break_minutes'] ?? 0);

        $update = [
            'status'       => 'clocked_out',
            'clock_out_at' => date('Y-m-d H:i:s', $autoClockOutTs),
            'clock_out_ip' => 'AUTO-24H',
        ];

        if ($currentStatus === 'on_break' && !empty($att['break_start_at'])) {
            $breakStartTs = strtotime((string) $att['break_start_at']);
            if ($breakStartTs && $autoClockOutTs > $breakStartTs) {
                $breakMinutes += (int) round(($autoClockOutTs - $breakStartTs) / 60);
            }
            $update['break_end_at'] = date('Y-m-d H:i:s', $autoClockOutTs);
        }

        $grossSeconds  = max(0, $autoClockOutTs - $clockInTs);
        $workedSeconds = max(0, $grossSeconds - ($breakMinutes * 60));
        $totalHours    = round($workedSeconds / 3600, 2);

        $update['break_minutes'] = $breakMinutes;
        $update['total_hours']   = $totalHours;

        $existingNotes = trim((string) ($att['notes'] ?? ''));
        $autoNote = ($currentStatus === 'on_break')
            ? 'Auto clocked out after 24 hours (on break)'
            : 'Auto clocked out after 24 hours (no clock-out)';
        if ($existingNotes === '') {
            $update['notes'] = $autoNote;
        } elseif (stripos($existingNotes, 'Auto clocked out') === false) {
            $update['notes'] = $existingNotes . ' | ' . $autoNote;
        }

        $affected = $db->update('attendance', $update, [
            'id'     => $att['id'],
            'status' => $currentStatus,
        ]);

        if ($affected > 0) {
            AuditService::log(
                (int) ($att['user_id'] ?? 0) ?: null,
                'shift.auto_clock_out',
                'attendance',
                (int) $att['id'],
                [
                    'total_hours'    => $totalHours,
                    'worked_seconds' => $workedSeconds,
                    'reason'         => 'auto_24h_limit',
                ]
            );
            return true;
        }

        return false;
    }
}
