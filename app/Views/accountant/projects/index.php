<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Projects & Budget Allocation</h2>
        <p class="text-secondary mb-0 fs-sm">Create project accounts, assign budgets, and track spending</p>
    </div>
    <button class="btn btn-success d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createProjectModal">
        <i class="bi bi-plus-lg"></i>
        <span>Create Project</span>
    </button>
</div>

<div class="row fade-in">
    <?php if (empty($projects)): ?>
        <div class="col-12">
            <div class="audit-logs-card p-5 text-center">
                <i class="bi bi-folder2-open fs-1 text-muted"></i>
                <h5 class="mt-3">No projects created yet</h5>
                <p class="text-muted fs-sm">Click "Create Project" to setup a new project budget.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($projects as $p): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="audit-logs-card h-100 p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fw-bold font-monospace">
                            Budget: Rs <?= number_format($p['budget'], 2) ?>
                        </span>
                        <span class="badge bg-<?= $p['status'] === 'active' ? 'success' : ($p['status'] === 'completed' ? 'info' : ($p['status'] === 'on_hold' ? 'warning' : 'secondary')) ?> text-capitalize px-2.5 py-1.5"><?= e($p['status']) ?></span>
                    </div>

                    <a href="<?= url("accountant/projects/{$p['id']}") ?>" class="text-decoration-none">
                        <h4 class="h5 fw-bold mb-1 text-dark-title"><?= e($p['name']) ?></h4>
                    </a>
                    <p class="text-secondary fs-xs mb-3">Client: <b><?= e($p['client_name'] ?: 'Internal Company') ?></b></p>

                    <div class="bg-body-tertiary rounded-3 p-3 mb-3 border border-light-subtle">
                        <div class="d-flex justify-content-between fs-xs mb-1.5">
                            <span class="text-muted fw-medium">Expenses & Salaries:</span>
                            <span class="fw-bold font-monospace text-danger">Rs <?= number_format($p['total_expenses'] + $p['total_salaries'], 2) ?></span>
                        </div>
                        <div class="d-flex justify-content-between fs-xs">
                            <span class="text-muted fw-medium">Remaining Balance:</span>
                            <span class="fw-bold font-monospace text-success">Rs <?= number_format($p['budget'] - ($p['total_expenses'] + $p['total_salaries']), 2) ?></span>
                        </div>
                    </div>

                    <div class="border-top border-light-subtle pt-3 mt-auto d-flex justify-content-between align-items-center">
                        <div class="d-flex gap-1">
                            <a href="<?= url("accountant/projects/{$p['id']}") ?>" class="btn btn-sm btn-outline-success" title="View Details"><i class="bi bi-eye"></i></a>
                            <a href="<?= url("accountant/projects/{$p['id']}/edit") ?>" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form action="<?= url("accountant/projects/{$p['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this project and all associated records?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                        <span class="fs-xs text-muted">Created: <b><?= date('M d, Y', strtotime($p['created_at'])) ?></b></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal: Create Project -->
<div class="modal fade" id="createProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-folder-plus text-success me-2"></i>Create Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('accountant/projects/store') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="p_name" class="form-label fs-xs fw-bold text-uppercase text-secondary">Project Name</label>
                        <input type="text" class="form-control" id="p_name" name="name" placeholder="e.g. Website Redesign & Mobile App" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="p_client" class="form-label fs-xs fw-bold text-uppercase text-secondary">Client Name</label>
                            <input type="text" class="form-control" id="p_client" name="client_name" placeholder="e.g. Acme Corp">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="p_budget" class="form-label fs-xs fw-bold text-uppercase text-secondary">Allocated Budget (Rs)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="p_budget" name="budget" placeholder="15000.00" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="p_start" class="form-label fs-xs fw-bold text-uppercase text-secondary">Start Date</label>
                            <input type="date" class="form-control" id="p_start" name="start_date">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="p_status" class="form-label fs-xs fw-bold text-uppercase text-secondary">Status</label>
                            <select name="status" id="p_status" class="form-select">
                                <option value="active">Active</option>
                                <option value="planning">Planning</option>
                                <option value="on_hold">On Hold</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i> Save Project</button>
                </div>
            </form>
        </div>
    </div>
</div>
