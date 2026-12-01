<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-0 fw-bold">My Leave Requests</h2>
        <?php $etype = $employmentType ?? 'permanent'; ?>
        <span class="badge <?= $etype === 'temporary' ? 'bg-warning text-dark' : 'bg-info text-dark' ?> rounded-pill mt-1">
            <?= ucfirst($etype) ?> Employee
        </span>
    </div>
    <a href="<?= url('employee/leave/create') ?>" class="btn btn-success d-flex align-items-center gap-2">
        <i class="bi bi-calendar-plus-fill"></i>
        <span>Request Leave</span>
    </a>
</div>

<!-- Leave Balances -->
<div class="row mb-4 fade-in">
    <?php if (empty($leaveBalances)): ?>
        <div class="col-12">
            <div class="alert alert-warning border border-warning-subtle bg-warning-subtle text-dark mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill text-warning fs-5"></i>
                <span>HR has not assigned your leave quotas yet. You will be able to apply once HR allocates leave days to your account.</span>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($leaveBalances as $bal): ?>
            <div class="col-md-3 mb-3">
                <div class="card p-3 h-100" style="background: var(--bg-card); border: 1px solid var(--border-color);">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted fs-xxs tracking-wider uppercase"><?= e(leaveTypeLabel($bal['leave_type'])) ?> Leave</span>
                        <?php if (!empty($bal['is_custom_override'])): ?>
                            <span class="badge bg-primary-subtle text-primary" style="font-size:10px;">Specific Period</span>
                        <?php endif; ?>
                    </div>
                    <h3 class="h4 text-accent fw-bold mb-1"><?= e($bal['remaining_days']) ?> / <?= e($bal['total_days']) ?></h3>
                    <span class="text-secondary fs-xs">Days remaining</span>
                    <?php if (!empty($bal['period_start']) && !empty($bal['period_end'])): ?>
                        <div class="text-muted mt-1" style="font-size:11px;">
                            <i class="bi bi-calendar-range me-1"></i><?= formatDate($bal['period_start']) ?> – <?= formatDate($bal['period_end']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Leave History -->
<div class="card fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-header border-color">
        <h3 class="card-title h6 mb-0 text-primary">Leave Application History</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary border-color">
                        <th class="ps-4">Leave Type</th>
                        <th>Selected Dates</th>
                        <th>Duration</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($leaveRequests)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No leave requests filed yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($leaveRequests as $req): ?>
                            <tr class="border-color">
                                <td class="ps-4">
                                    <span class="badge bg-secondary"><?= e(leaveTypeLabel($req['leave_type'])) ?></span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1" style="max-width: 280px;">
                                        <?php foreach ($req['dates'] ?? [] as $dRow):
                                            $dCls = $dRow['status'] === 'approved' ? 'bg-success-subtle text-success border-success-subtle'
                                                  : ($dRow['status'] === 'rejected' ? 'bg-danger-subtle text-danger border-danger-subtle text-decoration-line-through'
                                                  : 'bg-warning-subtle text-dark border-warning-subtle');
                                        ?>
                                            <span class="badge border <?= $dCls ?>" style="font-size: 10.5px;" title="<?= !empty($dRow['review_note']) ? e($dRow['review_note']) : e(ucfirst($dRow['status'])) ?>">
                                                <?= date('M d', strtotime($dRow['leave_date'])) ?>
                                                <?php if ($dRow['status'] === 'rejected'): ?><i class="bi bi-x-circle ms-1"></i><?php endif; ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php foreach ($req['dates'] ?? [] as $dRow): ?>
                                        <?php if ($dRow['status'] === 'rejected' && !empty($dRow['review_note'])): ?>
                                            <div class="text-danger mt-1" style="font-size:11px;">
                                                <strong><?= date('M d', strtotime($dRow['leave_date'])) ?> rejected:</strong> <?= e($dRow['review_note']) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </td>
                                <td class="fw-bold"><?= e($req['total_days']) ?> day(s)</td>
                                <td class="fs-sm" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= e($req['reason']) ?>">
                                    <?= e($req['reason'] ?: 'No details provided') ?>
                                </td>
                                <td>
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <span class="badge bg-warning">Pending</span>
                                    <?php elseif ($req['status'] === 'approved'): ?>
                                        <span class="badge bg-success">Approved</span>
                                    <?php elseif ($req['status'] === 'rejected'): ?>
                                        <span class="badge bg-danger">Rejected</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= e(ucfirst($req['status'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if ($req['status'] === 'pending'): ?>
                                        <form action="<?= url("employee/leave/{$req['id']}/cancel") ?>" method="POST" onsubmit="return confirm('Are you sure you want to cancel this request?')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="fs-xs text-muted">
                                            <?php if ($req['status'] === 'approved'): ?>
                                                Approved by <b><?= e($req['reviewer_name'] ?: 'System') ?></b>
                                            <?php elseif ($req['status'] === 'rejected'): ?>
                                                Rejected by <b><?= e($req['reviewer_name'] ?: 'System') ?></b>
                                            <?php else: ?>
                                                Processed
                                            <?php endif; ?>
                                        </span>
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
