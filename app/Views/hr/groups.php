<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <h2 class="h4 mb-0 fw-bold">Groups & Departments</h2>
    <a href="<?= url('hr/groups/create') ?>" class="btn btn-success d-flex align-items-center gap-2">
        <i class="bi bi-plus-lg"></i>
        <span>Create Group</span>
    </a>
</div>

<div class="row fade-in">
    <?php if (empty($groups)): ?>
        <div class="col-12">
            <div class="card p-5 text-center" style="background: var(--bg-card); border: 1px solid var(--border-color);">
                <p class="text-muted mb-0">No groups or teams created yet.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($groups as $group): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100" style="background: var(--bg-card); border: 1px solid var(--border-color); transition: all 0.2s;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-bold">
                                <?= e($group['member_count']) ?> Members
                            </span>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-ghost" data-bs-toggle="dropdown" aria-label="Group Actions">
                                    <i class="bi bi-three-dots-vertical text-secondary"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a href="<?= url("hr/groups/{$group['id']}/edit") ?>" class="dropdown-item">
                                            <i class="bi bi-pencil-square me-2"></i> Edit / Members
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <h4 class="h5 text-primary fw-bold mb-2"><?= e($group['name']) ?></h4>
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

                        <div class="border-top border-color pt-3 mt-auto d-flex justify-content-between align-items-center">
                            <span class="fs-xs text-muted">Created by: <b><?= e($group['creator_name'] ?: 'Admin') ?></b></span>
                            <a href="<?= url("hr/groups/{$group['id']}/edit") ?>" class="btn btn-sm btn-ghost text-accent fw-bold p-0">Manage <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
