<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Attendance Monitor</h2>
        <p class="text-secondary mb-0 fs-sm">View real-time clock-in/out records and employee shift statuses</p>
    </div>
</div>

<!-- Custom Stat Cards -->
<div class="row fade-in stagger-item mb-4 g-3">
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-people"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= e($dayStats['total']) ?></div>
                <div class="stat-label">TOTAL SHIFTS</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-staff">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-box-arrow-in-right"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= e($dayStats['clocked_in']) ?></div>
                <div class="stat-label">CLOCKED IN</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-shifts">
            <div class="stat-icon-wrapper icon-shifts">
                <i class="bi bi-cup-hot"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= e($dayStats['on_break']) ?></div>
                <div class="stat-label">ON BREAK</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-pending">
            <div class="stat-icon-wrapper icon-pending">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= e($dayStats['late']) ?></div>
                <div class="stat-label">LATE ARRIVALS</div>
            </div>
        </div>
    </div>
</div>

<!-- Filters Card -->
<div class="audit-logs-card mb-4 fade-in">
    <div class="audit-card-header">
        <div class="header-icon-box">
            <i class="bi bi-funnel"></i>
        </div>
        <h5 class="header-title">Filter Records</h5>
    </div>
    <div class="audit-card-body p-4">
        <form action="<?= url('admin/attendance') ?>" method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="date" class="form-label fs-xs fw-bold text-uppercase text-secondary">Date</label>
                <input type="date" class="form-control" id="date" name="date" value="<?= e($dateFilter) ?>">
            </div>
            <div class="col-md-5">
                <label for="status" class="form-label fs-xs fw-bold text-uppercase text-secondary">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="clocked_in" <?= $statusFilter === 'clocked_in' ? 'selected' : '' ?>>Clocked In</option>
                    <option value="on_break" <?= $statusFilter === 'on_break' ? 'selected' : '' ?>>On Break</option>
                    <option value="clocked_out" <?= $statusFilter === 'clocked_out' ? 'selected' : '' ?>>Clocked Out</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-success w-100"><i class="bi bi-search me-1"></i> Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Attendance Table Card -->
<div class="audit-logs-card fade-in">
    <div class="audit-card-header">
        <div class="header-icon-box">
            <i class="bi bi-clock-history"></i>
        </div>
        <h5 class="header-title">Attendance Logs</h5>
    </div>
    <div class="audit-card-body">
        <div class="table-responsive">
            <table class="table custom-audit-table align-middle">
                <thead>
                    <tr>
                        <th>EMPLOYEE</th>
                        <th>CLOCK IN</th>
                        <th>CLOCK OUT</th>
                        <th>IP ADDRESS (IN/OUT)</th>
                        <th>BREAK DURATION</th>
                        <th>WORKED TIME</th>
                        <th>STATUS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendance)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No attendance logs registered for this date.</td>
                        </tr>
                    <?php else: ?>
                        <?php $serverTs = time(); ?>
                        <?php foreach ($attendance as $log):
                            $workedSec = calculateWorkedSeconds($log, $serverTs);
                            $breakSec  = calculateBreakSeconds($log, $serverTs);
                            $isWorking = ($log['status'] === 'clocked_in');
                            $isOnBreak = ($log['status'] === 'on_break');
                        ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= avatar($log['avatar_path']) ?>" alt="" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover; border: 2px solid #00e676;">
                                        <div>
                                            <div class="col-user"><?= e($log['employee_name']) ?></div>
                                            <div class="col-ip fs-xs"><?= e($log['employee_email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-semibold text-success"><?= $log['clock_in_at'] ? formatDateTime($log['clock_in_at']) : '—' ?></td>
                                <td class="fw-semibold text-danger"><?= $log['clock_out_at'] ? formatDateTime($log['clock_out_at']) : '—' ?></td>
                                <td class="fs-sm">
                                    <div class="text-success"><i class="bi bi-box-arrow-in-right me-1"></i><?= e($log['clock_in_ip']) ?></div>
                                    <?php if ($log['clock_out_ip']): ?>
                                        <div class="text-danger"><i class="bi bi-box-arrow-left me-1"></i><?= e($log['clock_out_ip']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="col-timestamp">
                                    <?php if ($isOnBreak): ?>
                                        <span class="live-break-timer fw-bold text-warning" data-base-sec="<?= $breakSec ?>" style="font-family: monospace;">
                                            <?= formatDurationClock($breakSec) ?>
                                        </span>
                                    <?php else: ?>
                                        <?= $breakSec > 0 ? e(formatDurationHuman($breakSec)) : '0m' ?>
                                    <?php endif; ?>
                                </td>
                                <td class="col-user fw-bold">
                                    <?php if ($isWorking): ?>
                                        <span class="live-work-timer text-success" data-base-sec="<?= $workedSec ?>" style="font-family: monospace;">
                                            <?= formatDurationClock($workedSec) ?>
                                        </span>
                                        <span class="badge bg-success ms-1" style="font-size:10px;">LIVE</span>
                                    <?php elseif ($isOnBreak): ?>
                                        <span class="text-warning" style="font-family: monospace;">
                                            <?= formatDurationClock($workedSec) ?>
                                        </span>
                                        <span class="badge bg-warning text-dark ms-1" style="font-size:10px;">PAUSED</span>
                                    <?php else: ?>
                                        <?= e(formatDurationHuman($workedSec, true)) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= statusBadge($log['status']) ?>
                                    <span class="ms-1"><?= statusBadge($log['attendance_status'] ?: 'on_time') ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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
