<!-- Edit Project Header -->
<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 fs-xs">
                <li class="breadcrumb-item"><a href="<?= url('accountant/projects') ?>" class="text-success">Projects</a></li>
                <li class="breadcrumb-item"><a href="<?= url("accountant/projects/{$project['id']}") ?>" class="text-success"><?= e($project['name']) ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit</li>
            </ol>
        </nav>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Edit Project</h2>
        <p class="text-secondary mb-0 fs-sm">Update project details, budget, and timeline</p>
    </div>
    <a href="<?= url("accountant/projects/{$project['id']}") ?>" class="btn btn-outline-secondary d-flex align-items-center gap-2">
        <i class="bi bi-arrow-left"></i>
        <span>Back to Project</span>
    </a>
</div>

<!-- Edit Form -->
<div class="audit-logs-card fade-in">
    <div class="audit-card-header">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box">
                <i class="bi bi-pencil-square"></i>
            </div>
            <h5 class="header-title">Project Information</h5>
        </div>
    </div>
    <div class="audit-card-body p-4">
        <form action="<?= url("accountant/projects/{$project['id']}/update") ?>" method="POST">
            <?= csrf_field() ?>

            <div class="row g-3">
                <div class="col-md-8 mb-3">
                    <label for="name" class="form-label fs-xs fw-bold text-uppercase text-secondary">Project Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="name" name="name" value="<?= e($project['name']) ?>" placeholder="e.g. Website Redesign & Mobile App" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="status" class="form-label fs-xs fw-bold text-uppercase text-secondary">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="active" <?= $project['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="planning" <?= $project['status'] === 'planning' ? 'selected' : '' ?>>Planning</option>
                        <option value="on_hold" <?= $project['status'] === 'on_hold' ? 'selected' : '' ?>>On Hold</option>
                        <option value="completed" <?= $project['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                    </select>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6 mb-3">
                    <label for="client_name" class="form-label fs-xs fw-bold text-uppercase text-secondary">Client Name</label>
                    <input type="text" class="form-control" id="client_name" name="client_name" value="<?= e($project['client_name']) ?>" placeholder="e.g. Acme Corp">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="budget" class="form-label fs-xs fw-bold text-uppercase text-secondary">Allocated Budget (Rs) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" class="form-control" id="budget" name="budget" value="<?= e($project['budget']) ?>" required>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6 mb-3">
                    <label for="start_date" class="form-label fs-xs fw-bold text-uppercase text-secondary">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?= e($project['start_date']) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="end_date" class="form-label fs-xs fw-bold text-uppercase text-secondary">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?= e($project['end_date']) ?>">
                </div>
            </div>

            <div class="border-top border-light-subtle pt-4 mt-3 d-flex justify-content-end gap-2">
                <a href="<?= url("accountant/projects/{$project['id']}") ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                <button type="submit" class="btn btn-success px-4">
                    <i class="bi bi-check-circle me-1"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
