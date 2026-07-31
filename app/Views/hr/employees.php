<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold">Employee Management</h2>
    <a href="<?= url('hr/employees/invite') ?>" class="btn btn-success d-flex align-items-center gap-2">
        <i class="bi bi-person-plus-fill"></i>
        <span>Invite Employee</span>
    </a>
</div>

<div class="card mb-4 fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body">
        <form method="GET" action="<?= url('hr/employees') ?>" class="row g-3">
            <div class="col-md-4">
                <label for="status" class="form-label fs-xs text-muted">Filter Status</label>
                <select name="status" id="status" class="form-select bg-input border-color text-primary" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="active" <?= ($statusFilter ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="suspended" <?= ($statusFilter ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    <option value="pending_invite" <?= ($statusFilter ?? '') === 'pending_invite' ? 'selected' : '' ?>>Pending Invite</option>
                </select>
            </div>
            <div class="col-md-8 d-flex align-items-end justify-content-md-end">
                <?php if ($statusFilter): ?>
                    <a href="<?= url('hr/employees') ?>" class="btn btn-outline-secondary btn-sm">Clear Filter</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead>
                    <tr class="text-secondary border-color" style="border-bottom: 2px solid var(--border-color);">
                        <th class="ps-4">Employee</th>
                        <th>Email</th>
                        <th>Position</th>
                        <th>Status</th>
                        <th>Groups / Teams</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usersData['data'])): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No employees found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usersData['data'] as $emp): ?>
                            <tr class="border-color">
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <img src="<?= avatar($emp['avatar_path'] ?? null) ?>" alt="Avatar" class="avatar-sm rounded-circle me-3" style="width:40px; height:40px; object-fit:cover;">
                                        <div>
                                            <div class="fw-bold text-primary"><?= e($emp['name']) ?></div>
                                            <div class="text-muted fs-xs"><?= e($emp['phone'] ?: 'No phone number') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($emp['email']) ?></td>
                                <td><span class="badge bg-secondary"><?= e($emp['position'] ?: 'Employee') ?></span></td>
                                <td>
                                    <?php if ($emp['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php elseif ($emp['status'] === 'suspended'): ?>
                                        <span class="badge bg-danger">Suspended</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Pending Invite</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fs-sm"><?= e($emp['group_names'] ?: 'None') ?></span>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-flex gap-2 justify-content-end">
                                        <a href="<?= url("hr/employees/{$emp['id']}/edit") ?>" class="btn btn-sm btn-ghost" title="Edit">
                                            <i class="bi bi-pencil-fill text-accent"></i>
                                        </a>

                                        <?php if ($emp['status'] === 'active'): ?>
                                            <form action="<?= url("hr/employees/{$emp['id']}/suspend") ?>" method="POST" class="d-inline" onsubmit="return confirm('Suspend employee account?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-ghost" title="Suspend">
                                                    <i class="bi bi-slash-circle-fill text-warning"></i>
                                                </button>
                                            </form>
                                        <?php elseif ($emp['status'] === 'suspended'): ?>
                                            <form action="<?= url("hr/employees/{$emp['id']}/activate") ?>" method="POST" class="d-inline" onsubmit="return confirm('Activate employee account?')">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-ghost" title="Activate">
                                                    <i class="bi bi-check-circle-fill text-success"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form action="<?= url("hr/employees/{$emp['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this employee? This action is irreversible.')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-ghost" title="Delete">
                                                <i class="bi bi-trash3-fill text-danger"></i>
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

<?php if ($usersData['total_pages'] > 1): ?>
    <div class="d-flex justify-content-center mt-4">
        <nav>
            <ul class="pagination">
                <li class="page-item <?= !$usersData['has_prev'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= url('hr/employees') ?>?page=<?= $usersData['current_page'] - 1 ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $usersData['total_pages']; $i++): ?>
                    <li class="page-item <?= $usersData['current_page'] === $i ? 'active' : '' ?>">
                        <a class="page-link" href="<?= url('hr/employees') ?>?page=<?= $i ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= !$usersData['has_next'] ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= url('hr/employees') ?>?page=<?= $usersData['current_page'] + 1 ?><?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
<?php endif; ?>
