<!-- Project & Phases Header -->
<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 fs-xs">
                <li class="breadcrumb-item"><a href="<?= url('project-manager/projects') ?>" class="text-success">Project Plans</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($project['name']) ?></li>
            </ol>
        </nav>
        <h2 class="h4 mb-1 fw-bold text-dark-title"><?= e($project['name']) ?></h2>
        <p class="text-secondary mb-0 fs-sm">
            Group: <b><?= e($project['group_name'] ?: 'My Group') ?></b>
            <span class="badge bg-<?= $project['status'] === 'active' ? 'success' : ($project['status'] === 'completed' ? 'info' : 'warning') ?> ms-2 text-capitalize"><?= e($project['status']) ?></span>
        </p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-success d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addPhaseModal">
            <i class="bi bi-plus-lg"></i>
            <span>Add Development Phase</span>
        </button>
        <a href="<?= url('project-manager/tasks') ?>" class="btn btn-outline-primary d-flex align-items-center gap-2">
            <i class="bi bi-list-task"></i>
            <span>Assign Tasks</span>
        </a>
    </div>
</div>

<!-- Development Phases Timeline Card -->
<div class="audit-logs-card mb-4 fade-in">
    <div class="audit-card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box">
                <i class="bi bi-diagram-3-fill"></i>
            </div>
            <h5 class="header-title">Development Phases & Roadmap</h5>
        </div>
        <span class="badge bg-secondary"><?= count($phases) ?> Total Phases</span>
    </div>
    <div class="audit-card-body p-4">
        <?php if (empty($phases)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-diagram-3 fs-1 d-block mb-2"></i>
                No development phases added for this project yet. Click "Add Development Phase" to begin planning.
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($phases as $idx => $ph): ?>
                    <div class="col-12">
                        <div class="p-3 border rounded-3 bg-body-tertiary d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-<?= $ph['status'] === 'completed' ? 'success' : ($ph['status'] === 'in_progress' ? 'primary' : 'secondary') ?> rounded-circle p-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                                    <i class="bi bi-<?= $ph['status'] === 'completed' ? 'check-lg' : ($ph['status'] === 'in_progress' ? 'play-fill' : 'clock') ?> fs-5"></i>
                                </span>
                                <div>
                                    <h6 class="fw-bold text-dark-title mb-1"><?= e($ph['name']) ?></h6>
                                    <div class="fs-xs text-muted"><?= e($ph['description'] ?: 'Development phase milestone.') ?></div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <form action="<?= url("project-manager/phases/{$ph['id']}/update") ?>" method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <select name="status" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                                        <option value="planning" <?= $ph['status'] === 'planning' ? 'selected' : '' ?>>Planning</option>
                                        <option value="in_progress" <?= $ph['status'] === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                        <option value="completed" <?= $ph['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                        <option value="on_hold" <?= $ph['status'] === 'on_hold' ? 'selected' : '' ?>>On Hold</option>
                                    </select>
                                </form>

                                <form action="<?= url("project-manager/phases/{$ph['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this phase?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Phase"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Add Phase -->
<div class="modal fade" id="addPhaseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-plus-circle text-success me-2"></i>Add Development Phase</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url("project-manager/projects/{$project['id']}/phases/store") ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="ph_name" class="form-label fs-xs fw-bold text-uppercase text-secondary">Phase Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ph_name" name="name" placeholder="e.g. Phase 6: Performance Optimization & Security Audit" required>
                    </div>

                    <div class="mb-3">
                        <label for="ph_desc" class="form-label fs-xs fw-bold text-uppercase text-secondary">Description / Objectives</label>
                        <textarea class="form-control" id="ph_desc" name="description" rows="2" placeholder="Phase goals and deliverables..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="ph_status" class="form-label fs-xs fw-bold text-uppercase text-secondary">Initial Status</label>
                        <select name="status" id="ph_status" class="form-select">
                            <option value="planning" selected>Planning</option>
                            <option value="in_progress">In Progress</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-save me-1"></i> Save Phase</button>
                </div>
            </form>
        </div>
    </div>
</div>
