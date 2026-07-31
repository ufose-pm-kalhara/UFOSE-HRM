<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold">Live Attendance Monitor</h2>
</div>

<div class="card fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary border-color" style="border-bottom: 2px solid var(--border-color);">
                        <th class="ps-4">Employee</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th>IP Address (In/Out)</th>
                        <th>Break Duration</th>
                        <th>Total Hours</th>
                        <th class="pe-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attendance)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No attendance logs registered today.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attendance as $log): ?>
                            <tr class="border-color">
                                <td class="ps-4">
                                    <div class="fw-bold text-primary"><?= e($log['employee_name']) ?></div>
                                    <div class="text-muted fs-xs"><?= e($log['employee_email']) ?></div>
                                </td>
                                <td class="fw-medium text-success"><?= $log['clock_in_at'] ? formatDateTime($log['clock_in_at']) : '—' ?></td>
                                <td class="fw-medium text-danger"><?= $log['clock_out_at'] ? formatDateTime($log['clock_out_at']) : '—' ?></td>
                                <td class="fs-sm">
                                    <div class="text-success"><i class="bi bi-box-arrow-in-right me-1"></i><?= e($log['clock_in_ip']) ?></div>
                                    <?php if ($log['clock_out_ip']): ?>
                                        <div class="text-danger"><i class="bi bi-box-arrow-left me-1"></i><?= e($log['clock_out_ip']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="fs-sm"><?= e($log['break_minutes'] ?: 0) ?> mins</td>
                                <td class="fw-bold"><?= $log['total_hours'] !== null ? e($log['total_hours']) . ' hrs' : '—' ?></td>
                                <td class="pe-4">
                                    <?php if ($log['attendance_status'] === 'on_time'): ?>
                                        <span class="badge bg-success">On Time</span>
                                    <?php elseif ($log['attendance_status'] === 'late'): ?>
                                        <span class="badge bg-danger">Late</span>
                                    <?php elseif ($log['attendance_status'] === 'early_leave'): ?>
                                        <span class="badge bg-warning">Early Leave</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= e(ucfirst($log['attendance_status'] ?: 'unknown')) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
