<?php
$serverTs = time();
$activeCount = 0;
foreach ($attendance as $row) {
    if (in_array($row['status'], ['clocked_in', 'on_break'], true)) {
        $activeCount++;
    }
}
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Live Attendance Monitor</h2>
        <p class="text-secondary mb-0 fs-sm">Real-time work duration, break tracking, and shift status</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-semibold">
            <i class="bi bi-broadcast me-1"></i> <?= $activeCount ?> Active Now
        </span>
    </div>
</div>

<div class="hr-glass-card fade-in">
    <div class="hr-glass-card-header">
        <div class="hr-glass-card-title">
            <span class="hr-title-icon"><i class="bi bi-clock-history"></i></span>
            <span>Recent Attendance Records</span>
        </div>
        <span class="fs-xs text-muted fw-semibold"><?= count($attendance) ?> Entries</span>
    </div>

    <div class="table-responsive px-3 pb-3 pt-2">
        <table class="table hr-table align-middle">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Clock In</th>
                    <th>Clock Out</th>
                    <th>Break Duration</th>
                    <th>Worked Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($attendance)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No attendance logs registered yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($attendance as $log):
                        $workedSec = calculateWorkedSeconds($log, $serverTs);
                        $breakSec  = calculateBreakSeconds($log, $serverTs);
                        $isWorking = ($log['status'] === 'clocked_in');
                        $isOnBreak = ($log['status'] === 'on_break');
                    ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= avatar($log['avatar_path'] ?? null) ?>" alt="" class="hr-emp-avatar">
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark text-truncate"><?= e($log['employee_name']) ?></div>
                                        <div class="text-muted fs-xxs text-truncate"><?= e($log['employee_email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="fw-semibold text-success"><?= $log['clock_in_at'] ? formatDateTime($log['clock_in_at']) : '—' ?></td>
                            <td class="fw-semibold text-danger"><?= $log['clock_out_at'] ? formatDateTime($log['clock_out_at']) : '—' ?></td>
                            <td>
                                <?php if ($isOnBreak): ?>
                                    <span class="live-break-timer fw-bold text-warning" data-base-sec="<?= $breakSec ?>" style="font-family: monospace;">
                                        <?= formatDurationClock($breakSec) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-secondary fw-medium"><?= $breakSec > 0 ? e(formatDurationHuman($breakSec)) : '0m' ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold">
                                <?php if ($isWorking): ?>
                                    <span class="live-work-timer text-success" data-base-sec="<?= $workedSec ?>" style="font-family: monospace;">
                                        <?= formatDurationClock($workedSec) ?>
                                    </span>
                                    <span class="badge bg-success ms-1 rounded-pill" style="font-size:10px;">LIVE</span>
                                <?php elseif ($isOnBreak): ?>
                                    <span class="text-warning" style="font-family: monospace;">
                                        <?= formatDurationClock($workedSec) ?>
                                    </span>
                                    <span class="badge bg-warning text-dark ms-1 rounded-pill" style="font-size:10px;">PAUSED</span>
                                <?php else: ?>
                                    <span class="text-dark" title="<?= e(formatDurationClock($workedSec)) ?>">
                                        <?= e(formatDurationHuman($workedSec, true)) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <?= statusBadge($log['status']) ?>
                                    <?= statusBadge($log['attendance_status'] ?: 'on_time') ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(() => {
    const bootMs = Date.now();
    const pad = n => String(n).padStart(2, '0');
    const fmt = sec => {
        const s = Math.max(0, Math.floor(sec));
        return `${pad(Math.floor(s / 3600))}:${pad(Math.floor((s % 3600) / 60))}:${pad(s % 60)}`;
    };
    setInterval(() => {
        const elapsed = Math.floor((Date.now() - bootMs) / 1000);
        document.querySelectorAll('.live-work-timer, .live-break-timer').forEach(el => {
            const base = parseInt(el.dataset.baseSec || '0', 10);
            el.textContent = fmt(base + elapsed);
        });
    }, 1000);
})();
</script>
