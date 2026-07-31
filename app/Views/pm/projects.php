<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Project Plans & Development Phases</h2>
        <p class="text-secondary mb-0 fs-sm">Create project roadmaps and define development phases for your team</p>
    </div>
    <button class="btn btn-success d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createProjectModal">
        <i class="bi bi-diagram-3-fill"></i>
        <span>Create Project Plan</span>
    </button>
</div>

<div class="row fade-in">
    <?php if (empty($projects)): ?>
        <div class="col-12">
            <div class="audit-logs-card p-5 text-center">
                <i class="bi bi-diagram-3 fs-1 text-muted"></i>
                <h5 class="mt-3">No project plans created yet</h5>
                <p class="text-muted fs-sm">Click "Create Project Plan" to define development phases for your group.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($projects as $p): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="audit-logs-card h-100 p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-bold">
                            <?= e($p['group_name'] ?: 'My Group') ?>
                        </span>
                        <span class="badge bg-<?= $p['status'] === 'active' ? 'success' : ($p['status'] === 'completed' ? 'info' : 'warning') ?> text-capitalize"><?= e($p['status']) ?></span>
                    </div>

                    <a href="<?= url("project-manager/projects/{$p['id']}") ?>" class="text-decoration-none">
                        <h4 class="h5 fw-bold mb-1 text-dark-title"><?= e($p['name']) ?></h4>
                    </a>
                    <p class="text-secondary fs-xs mb-3">Client: <b><?= e($p['client_name'] ?: 'Internal') ?></b></p>

                    <div class="bg-body-tertiary rounded-3 p-3 mb-3">
                        <div class="d-flex justify-content-between fs-xs mb-1">
                            <span class="text-muted">Development Phases:</span>
                            <span class="fw-bold text-success"><?= $p['completed_phase_count'] ?> / <?= $p['phase_count'] ?> Completed</span>
                        </div>
                        <?php $pct = $p['phase_count'] > 0 ? round(($p['completed_phase_count'] / $p['phase_count']) * 100) : 0; ?>
                        <div class="progress" style="height: 6px; border-radius: 3px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pct ?>%" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>

                    <div class="border-top border-light-subtle pt-3 mt-auto d-flex justify-content-between align-items-center">
                        <a href="<?= url("project-manager/projects/{$p['id']}") ?>" class="btn btn-sm btn-success d-flex align-items-center gap-1">
                            <i class="bi bi-eye"></i>
                            <span>Manage Phases</span>
                        </a>
                        <span class="fs-xs text-muted">Started: <b><?= $p['start_date'] ? date('M d, Y', strtotime($p['start_date'])) : 'N/A' ?></b></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal: Create Project Plan -->
<div class="modal fade" id="createProjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-diagram-3 text-success me-2"></i>Create Project Plan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('project-manager/projects/store') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="p_name" class="form-label fs-xs fw-bold text-uppercase text-secondary">Project Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="p_name" name="name" placeholder="e.g. Mobile App Revamp & Backend API" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="p_client" class="form-label fs-xs fw-bold text-uppercase text-secondary">Client Name</label>
                            <input type="text" class="form-control" id="p_client" name="client_name" placeholder="e.g. Enterprise Client">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="p_group" class="form-label fs-xs fw-bold text-uppercase text-secondary">Assigned Group <span class="text-danger">*</span></label>
                            <select name="group_id" id="p_group" class="form-select" required>
                                <?php foreach ($managedGroups as $g): ?>
                                    <option value="<?= $g['id'] ?>"><?= e($g['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="p_start" class="form-label fs-xs fw-bold text-uppercase text-secondary">Start Date</label>
                            <input type="date" class="form-control" id="p_start" name="start_date" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="p_status" class="form-label fs-xs fw-bold text-uppercase text-secondary">Status</label>
                            <select name="status" id="p_status" class="form-select">
                                <option value="planning" selected>Planning</option>
                                <option value="active">Active</option>
                                <option value="on_hold">On Hold</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i> Save & Generate Phases</button>
                </div>
            </form>
        </div>
    </div>
</div>
