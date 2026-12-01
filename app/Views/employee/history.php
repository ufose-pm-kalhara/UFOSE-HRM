<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold">My Shift History</h2>
</div>

<div class="card fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary border-color">
                        <th class="ps-4">Date</th>
                        <th>Shift Schedule</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Break Duration</th>
                        <th>Total Hours</th>
                        <th class="pe-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No attendance logs registered yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php $serverTs = time(); ?>
                        <?php foreach ($history as $log):
                            $workedSec = calculateWorkedSeconds($log, $serverTs);
                            $breakSec  = calculateBreakSeconds($log, $serverTs);
                        ?>
                            <tr class="border-color">
                                <td class="ps-4 fw-bold text-primary">
                                    <?= formatDate(date('Y-m-d', strtotime($log['clock_in_at']))) ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= e($log['shift_name'] ?: 'Ad-hoc Shift') ?></span>
                                </td>
                                <td class="fw-semibold text-success"><?= formatDateTime($log['clock_in_at']) ?></td>
                                <td class="fw-semibold text-danger"><?= $log['clock_out_at'] ? formatDateTime($log['clock_out_at']) : '—' ?></td>
                                <td><?= $breakSec > 0 ? e(formatDurationHuman($breakSec)) : '0m' ?></td>
                                <td class="fw-bold">
                                    <?php if ($log['status'] !== 'clocked_out'): ?>
                                        <span class="text-success" style="font-family: monospace;"><?= formatDurationClock($workedSec) ?></span>
                                        <span class="badge bg-success ms-1" style="font-size:10px;">Active</span>
                                    <?php else: ?>
                                        <?= e(formatDurationHuman($workedSec, true)) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4">
                                    <?php if ($log['attendance_status'] === 'on_time'): ?>
                                        <span class="badge bg-success">On Time</span>
                                    <?php elseif ($log['attendance_status'] === 'late'): ?>
                                        <span class="badge bg-danger">Late</span>
                                    <?php elseif ($log['attendance_status'] === 'early_leave'): ?>
                                        <span class="badge bg-warning">Early Leave</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= e(ucfirst($log['attendance_status'] ?: 'Completed')) ?></span>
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
