<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold">Leave Requests</h2>
</div>

<div class="card fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary border-color">
                        <th class="ps-4">Employee</th>
                        <th>Type</th>
                        <th>Date Range</th>
                        <th>Total Days</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No leave requests found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $req): ?>
                            <tr class="border-color">
                                <td class="ps-4">
                                    <div class="fw-bold text-primary"><?= e($req['employee_name']) ?></div>
                                    <div class="text-muted fs-xs"><?= e($req['employee_email']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= e(ucfirst($req['leave_type'])) ?></span>
                                </td>
                                <td class="text-secondary fw-medium">
                                    <?= formatDate($req['start_date']) ?> to <?= formatDate($req['end_date']) ?>
                                </td>
                                <td class="fw-bold"><?= e($req['total_days']) ?> days</td>
                                <td class="fs-sm" style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= e($req['reason']) ?>">
                                    <?= e($req['reason'] ?: 'No reason provided') ?>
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
                                        <div class="d-flex justify-content-end gap-2">
                                            <!-- Approve Form -->
                                            <form action="<?= url("hr/leave-requests/{$req['id']}/approve") ?>" method="POST" class="d-inline" onsubmit="return confirm('Approve leave request?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-success py-1 px-3">
                                                    <i class="bi bi-check-lg me-1"></i> Approve
                                                </button>
                                            </form>
                                            
                                            <!-- Reject Form -->
                                            <form action="<?= url("hr/leave-requests/{$req['id']}/reject") ?>" method="POST" class="d-inline" onsubmit="return confirm('Reject leave request?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-danger py-1 px-3">
                                                    <i class="bi bi-x-lg me-1"></i> Reject
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <div class="fs-xs text-muted">
                                            Reviewed by: <b><?= e($req['reviewer_name'] ?: 'System') ?></b>
                                        </div>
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
