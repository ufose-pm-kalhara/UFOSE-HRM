<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Groups & Departments</h2>
        <p class="text-secondary mb-0 fs-sm">Organize teams, assign group leaders, and manage department tasks</p>
    </div>
    <a href="<?= url('admin/groups/create') ?>" class="btn btn-success d-flex align-items-center gap-2">
        <i class="bi bi-plus-lg"></i>
        <span>Create Group</span>
    </a>
</div>

<div class="row fade-in">
    <?php if (empty($groups)): ?>
        <div class="col-12">
            <div class="audit-logs-card p-5 text-center">
                <i class="bi bi-diagram-3 fs-1 text-muted"></i>
                <h5 class="mt-3">No groups created yet</h5>
                <p class="text-muted fs-sm">Create teams to organize employee departments.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($groups as $group): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="audit-logs-card h-100 p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-bold">
                            <i class="bi bi-people-fill me-1"></i> <?= e($group['member_count']) ?> Members
                        </span>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-ghost" data-bs-toggle="dropdown" aria-label="Group Actions">
                                <i class="bi bi-three-dots-vertical text-secondary fs-5"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                <li>
                                    <a href="<?= url("admin/groups/{$group['id']}/edit") ?>" class="dropdown-item">
                                        <i class="bi bi-pencil-square me-2 text-primary"></i> Edit / Members
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="<?= url("admin/groups/{$group['id']}/delete") ?>" method="POST" onsubmit="return confirm('Are you sure you want to delete this group?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-trash me-2"></i> Delete Group
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <h4 class="h5 fw-bold mb-2 text-dark-title"><?= e($group['name']) ?></h4>
                    <p class="text-secondary fs-sm mb-3" style="min-height: 40px;">
                        <?= e($group['description'] ?: 'No description provided.') ?>
                    </p>

                    <div class="mb-3">
                        <span class="fs-xs text-muted d-block mb-1">PROJECT MANAGER / LEAD</span>
                        <?php if (!empty($group['manager_name'])): ?>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill fw-semibold fs-xs">
                                <i class="bi bi-person-badge-fill me-1"></i><?= e($group['manager_name']) ?>
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1.5 rounded-pill fw-normal fs-xs">
                                Not Assigned
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="border-top border-light-subtle pt-3 mt-auto d-flex justify-content-between align-items-center">
                        <span class="fs-xs text-muted">Created by: <b><?= e($group['creator_name'] ?: 'System') ?></b></span>
                        <a href="<?= url("admin/groups/{$group['id']}/edit") ?>" class="btn btn-sm text-success fw-bold p-0">Manage <i class="bi bi-arrow-right me-1"></i></a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
