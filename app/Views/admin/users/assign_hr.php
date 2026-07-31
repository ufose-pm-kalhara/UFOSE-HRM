<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Assign HR Role</h2>
        <p class="text-secondary mb-0 fs-sm">Promote employees to HR or revoke HR privileges</p>
    </div>
</div>

<div class="row fade-in">
    <!-- Active Users List -->
    <div class="col-lg-7 mb-4">
        <div class="audit-logs-card">
            <div class="audit-card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-person-badge-fill"></i>
                    </div>
                    <h5 class="header-title">Active Staff</h5>
                </div>
                <span class="badge bg-secondary"><?= count($users) ?> Users</span>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle">
                        <thead>
                            <tr>
                                <th>USER</th>
                                <th>POSITION</th>
                                <th>CURRENT ROLE</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">No eligible users found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= avatar($user['avatar_path']) ?>" alt="" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover; border: 2px solid #00e676;">
                                                <div>
                                                    <div class="col-user fw-bold"><?= e($user['name']) ?></div>
                                                    <div class="col-ip fs-xs"><?= e($user['email']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="col-timestamp"><?= e($user['position'] ?: '—') ?></td>
                                        <td>
                                            <?php if ($user['role'] === 'hr'): ?>
                                                <span class="badge bg-warning text-dark"><i class="bi bi-star-fill me-1"></i>HR</span>
                                            <?php elseif ($user['role'] === 'accountant'): ?>
                                                <span class="badge bg-info text-dark"><i class="bi bi-calculator-fill me-1"></i>Accountant</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Employee</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1 flex-wrap">
                                                <?php if ($user['role'] === 'hr'): ?>
                                                    <form action="<?= url('admin/users/' . $user['id'] . '/revoke-hr') ?>" method="POST" class="d-inline" onsubmit="return confirm('Revoke HR role from <?= e($user['name']) ?>?');">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-xs btn-outline-danger d-flex align-items-center gap-1">
                                                            <i class="bi bi-arrow-down-circle"></i> Revoke HR
                                                        </button>
                                                    </form>
                                                <?php elseif ($user['role'] === 'accountant'): ?>
                                                    <form action="<?= url('admin/users/' . $user['id'] . '/revoke-accountant') ?>" method="POST" class="d-inline" onsubmit="return confirm('Revoke Accountant role from <?= e($user['name']) ?>?');">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-xs btn-outline-danger d-flex align-items-center gap-1">
                                                            <i class="bi bi-arrow-down-circle"></i> Revoke Acc
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form action="<?= url('admin/users/' . $user['id'] . '/assign-hr') ?>" method="POST" class="d-inline" onsubmit="return confirm('Promote <?= e($user['name']) ?> to HR?');">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-xs btn-success d-flex align-items-center gap-1">
                                                            <i class="bi bi-arrow-up-circle"></i> Promote HR
                                                        </button>
                                                    </form>
                                                    <form action="<?= url('admin/users/' . $user['id'] . '/assign-accountant') ?>" method="POST" class="d-inline" onsubmit="return confirm('Promote <?= e($user['name']) ?> to Accountant?');">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-xs btn-primary d-flex align-items-center gap-1">
                                                            <i class="bi bi-calculator"></i> Make Acc
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Assignment History -->
    <div class="col-lg-5 mb-4">
        <div class="audit-logs-card">
            <div class="audit-card-header">
                <div class="header-icon-box">
                    <i class="bi bi-clock-history"></i>
                </div>
                <h5 class="header-title">Assignment History</h5>
            </div>
            <div class="audit-card-body p-0" style="max-height: 520px; overflow-y: auto;">
                <?php if (empty($assignmentLog)): ?>
                    <p class="text-muted text-center py-5 mb-0">No role changes recorded yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($assignmentLog as $log): ?>
                            <div class="list-group-item bg-transparent border-light-subtle px-4 py-3">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: <?= $log['action'] === 'assigned_hr' ? 'rgba(0,128,0,0.15)' : 'rgba(239,68,68,0.15)' ?>;">
                                        <i class="bi <?= $log['action'] === 'assigned_hr' ? 'bi-arrow-up-circle text-success' : 'bi-arrow-down-circle text-danger' ?>" style="font-size: 16px;"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="col-user fs-sm"><?= e($log['target_name']) ?></div>
                                        <div class="col-ip fs-xs">
                                            <?= $log['action'] === 'assigned_hr' ? 'Promoted to HR' : 'Revoked HR role' ?>
                                            by <span class="text-success fw-bold"><?= e($log['admin_name']) ?></span>
                                        </div>
                                        <div class="col-ip fs-xs mt-1">
                                            <i class="bi bi-clock me-1"></i><?= timeAgo($log['created_at']) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
