<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Manage User Roles</h2>
        <p class="text-secondary mb-0 fs-sm">Assign or revoke multiple roles (HR, Accountant) for system users</p>
    </div>
</div>

<div class="row fade-in">
    <!-- Active Users List -->
    <div class="col-lg-7 mb-4">
        <div class="audit-logs-card">
            <div class="audit-card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-person-gear"></i>
                    </div>
                    <h5 class="header-title">Active Staff & Assigned Roles</h5>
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
                                <th>ROLES</th>
                                <th>TOGGLE ROLES</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">No eligible users found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= avatar($u['avatar_path']) ?>" alt="" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover; border: 2px solid #00e676;">
                                                <div>
                                                    <div class="col-user fw-bold"><?= e($u['name']) ?></div>
                                                    <div class="col-ip fs-xs"><?= e($u['email']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="col-timestamp"><?= e($u['position'] ?: '—') ?></td>
                                        <td>
                                            <div class="d-flex gap-1 flex-wrap">
                                                <span class="badge bg-secondary fs-xs">Employee</span>
                                                <?php if (in_array('hr', $u['assigned_roles'], true) || $u['role'] === 'hr'): ?>
                                                    <span class="badge bg-warning text-dark fs-xs"><i class="bi bi-star-fill me-1"></i>HR</span>
                                                <?php endif; ?>
                                                <?php if (in_array('accountant', $u['assigned_roles'], true) || $u['role'] === 'accountant'): ?>
                                                    <span class="badge bg-info text-dark fs-xs"><i class="bi bi-calculator-fill me-1"></i>Accountant</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2 align-items-center">
                                                <!-- Toggle HR -->
                                                <?php $hasHR = in_array('hr', $u['assigned_roles'], true) || $u['role'] === 'hr'; ?>
                                                <form action="<?= url('admin/users/' . $u['id'] . '/toggle-role') ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="role" value="hr">
                                                    <button type="submit" class="btn btn-xs <?= $hasHR ? 'btn-warning text-dark' : 'btn-outline-secondary' ?> d-flex align-items-center gap-1" title="<?= $hasHR ? 'Remove HR Role' : 'Add HR Role' ?>">
                                                        <i class="bi bi-<?= $hasHR ? 'check-square-fill' : 'square' ?>"></i> HR
                                                    </button>
                                                </form>

                                                <!-- Toggle Accountant -->
                                                <?php $hasAcc = in_array('accountant', $u['assigned_roles'], true) || $u['role'] === 'accountant'; ?>
                                                <form action="<?= url('admin/users/' . $u['id'] . '/toggle-role') ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="role" value="accountant">
                                                    <button type="submit" class="btn btn-xs <?= $hasAcc ? 'btn-info text-dark' : 'btn-outline-secondary' ?> d-flex align-items-center gap-1" title="<?= $hasAcc ? 'Remove Accountant Role' : 'Add Accountant Role' ?>">
                                                        <i class="bi bi-<?= $hasAcc ? 'check-square-fill' : 'square' ?>"></i> Accountant
                                                    </button>
                                                </form>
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

    <!-- Role Assignment Log -->
    <div class="col-lg-5 mb-4">
        <div class="audit-logs-card">
            <div class="audit-card-header">
                <div class="header-icon-box">
                    <i class="bi bi-clock-history"></i>
                </div>
                <h5 class="header-title">Role Assignment Audit</h5>
            </div>
            <div class="audit-card-body p-0" style="max-height: 520px; overflow-y: auto;">
                <?php if (empty($assignmentLog)): ?>
                    <p class="text-muted text-center py-5 mb-0">No role changes recorded yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($assignmentLog as $log): ?>
                            <div class="list-group-item bg-transparent border-light-subtle px-4 py-3">
                                <div class="d-flex align-items-start gap-3">
                                    <?php $isAssigned = str_contains($log['action'], 'assigned'); ?>
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px; background: <?= $isAssigned ? 'rgba(0,128,0,0.15)' : 'rgba(239,68,68,0.15)' ?>;">
                                        <i class="bi <?= $isAssigned ? 'bi-arrow-up-circle text-success' : 'bi-arrow-down-circle text-danger' ?>" style="font-size: 16px;"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="col-user fs-sm"><?= e($log['target_name']) ?></div>
                                        <div class="col-ip fs-xs">
                                            <code><?= e($log['action']) ?></code> by <span class="text-success fw-bold"><?= e($log['admin_name']) ?></span>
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
