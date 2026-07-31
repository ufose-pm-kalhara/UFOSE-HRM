<!-- Header Banner / Title -->
<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Users & Role Management</h2>
        <p class="text-secondary mb-0 fs-sm">Manage staff credentials, approvals, and system permissions</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/users') ?>" class="btn btn-sm btn-custom-filter <?= !$statusFilter ? 'active' : '' ?>">All Users</a>
        <a href="<?= url('admin/users?status=pending_invite') ?>" class="btn btn-sm btn-custom-filter <?= $statusFilter === 'pending_invite' ? 'active' : '' ?>">Pending Approval</a>
        <a href="<?= url('admin/users?status=active') ?>" class="btn btn-sm btn-custom-filter <?= $statusFilter === 'active' ? 'active' : '' ?>">Active</a>
        <a href="<?= url('admin/users?status=suspended') ?>" class="btn btn-sm btn-custom-filter <?= $statusFilter === 'suspended' ? 'active' : '' ?>">Suspended</a>
    </div>
</div>

<!-- Table Card -->
<div class="row fade-in">
    <div class="col-12">
        <div class="audit-logs-card">
            <div class="audit-card-header">
                <div class="header-icon-box">
                    <i class="bi bi-people-fill"></i>
                </div>
                <h5 class="header-title">User Accounts</h5>
            </div>
            <div class="audit-card-body">
                <?php if (empty($usersData['data'])): ?>
                    <div class="empty-state py-5 text-center">
                        <i class="bi bi-people fs-1 text-muted"></i>
                        <h5 class="mt-3">No users found</h5>
                        <p class="text-muted fs-sm">There are no registered users matching your criteria.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table custom-audit-table">
                            <thead>
                                <tr>
                                    <th>USER</th>
                                    <th>EMAIL</th>
                                    <th>PHONE</th>
                                    <th>POSITION</th>
                                    <th>ROLE</th>
                                    <th>STATUS</th>
                                    <th>JOINED</th>
                                    <th>ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($usersData['data'] as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= avatar($user['avatar_path']) ?>" alt="Avatar" class="rounded-circle" style="width: 34px; height: 34px; object-fit: cover; border: 2px solid #00e676;">
                                                <span class="col-user"><?= e($user['name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="col-timestamp"><?= e($user['email']) ?></td>
                                        <td class="col-ip"><?= e($user['phone'] ?: '—') ?></td>
                                        <td class="col-timestamp"><?= e($user['position'] ?: '—') ?></td>
                                        <td><span class="badge bg-secondary"><?= e(ucfirst($user['role'])) ?></span></td>
                                        <td><?= statusBadge($user['status']) ?></td>
                                        <td class="col-timestamp"><?= formatDate($user['created_at']) ?></td>
                                        <td>
                                            <a href="<?= url('admin/users/' . $user['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary me-1" title="Edit Profile">
                                                <i class="bi bi-pencil me-1"></i> Edit
                                            </a>
                                            <?php if ($user['status'] === 'pending_invite'): ?>
                                                <form action="<?= url('admin/users/' . $user['id'] . '/activate') ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="bi bi-check-lg me-1"></i> Approve
                                                    </button>
                                                </form>
                                            <?php elseif ($user['status'] === 'active' && $user['role'] !== 'admin'): ?>
                                                <form action="<?= url('admin/users/' . $user['id'] . '/suspend') ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-danger">
                                                        <i class="bi bi-slash-circle me-1"></i> Suspend
                                                    </button>
                                                </form>
                                            <?php elseif ($user['status'] === 'suspended'): ?>
                                                <form action="<?= url('admin/users/' . $user['id'] . '/activate') ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        <i class="bi bi-play-fill me-1"></i> Activate
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted fs-xs">System Admin</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($usersData['total_pages'] > 1): ?>
                        <nav class="d-flex justify-content-center p-3 border-top border-light-subtle">
                            <ul class="pagination mb-0">
                                <?php for ($i = 1; $i <= $usersData['total_pages']; $i++): ?>
                                    <li class="page-item <?= $usersData['current_page'] === $i ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= url('admin/users?page=' . $i . ($statusFilter ? '&status=' . $statusFilter : '')) ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
