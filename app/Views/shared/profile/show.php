<div class="row justify-content-center fade-in">
    <div class="col-lg-8">
        <div class="card mb-4" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-body p-4 text-center">
                <div class="position-relative d-inline-block mb-3">
                    <img src="<?= avatar($user['avatar_path'] ?? null) ?>" alt="Avatar" class="rounded-circle border border-success border-3" style="width: 120px; height: 120px; object-fit: cover;">
                </div>
                <h2 class="h4 text-primary fw-bold mb-1"><?= e($user['name']) ?></h2>
                <p class="text-accent fs-sm fw-medium mb-3"><?= e($user['position'] ?: 'Team Member') ?></p>
                <div class="d-flex justify-content-center gap-2">
                    <span class="badge bg-success-subtle text-success px-3 py-1.5 rounded-pill border border-success-subtle"><?= e(ucfirst($user['role'])) ?></span>
                    <span class="badge bg-secondary px-3 py-1.5 rounded-pill"><?= e(ucfirst($user['status'])) ?></span>
                </div>
            </div>
        </div>

        <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color d-flex justify-content-between align-items-center">
                <h3 class="card-title h6 mb-0 text-accent"><i class="bi bi-person-fill me-2"></i>Personal Details</h3>
                <a href="<?= url('shared/profile/edit') ?>" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-pencil me-1"></i> Edit Profile
                </a>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <span class="text-muted fs-xs d-block tracking-wide">EMAIL ADDRESS</span>
                        <span class="fw-semibold text-primary"><?= e($user['email']) ?></span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted fs-xs d-block tracking-wide">PHONE NUMBER</span>
                        <span class="fw-semibold text-primary"><?= e($user['phone'] ?: 'Not Provided') ?></span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted fs-xs d-block tracking-wide">DATE OF BIRTH</span>
                        <span class="fw-semibold text-primary"><?= $user['date_of_birth'] ? formatDate($user['date_of_birth']) : 'Not Provided' ?></span>
                    </div>
                    <div class="col-md-6">
                        <span class="text-muted fs-xs d-block tracking-wide">HIRE DATE</span>
                        <span class="fw-semibold text-primary"><?= $user['hire_date'] ? formatDate($user['hire_date']) : 'Not Provided' ?></span>
                    </div>
                    <div class="col-md-12">
                        <span class="text-muted fs-xs d-block tracking-wide">DEPARTMENTS / GROUPS</span>
                        <span class="fw-semibold text-primary"><?= !empty($groupNames) ? e(implode(', ', $groupNames)) : 'None Assigned' ?></span>
                    </div>
                    <div class="col-md-12">
                        <span class="text-muted fs-xs d-block tracking-wide">HOME ADDRESS</span>
                        <span class="fw-semibold text-primary"><?= e($user['address'] ?: 'Not Provided') ?></span>
                    </div>
                    <div class="col-md-12">
                        <span class="text-muted fs-xs d-block tracking-wide">EMERGENCY CONTACT</span>
                        <span class="fw-semibold text-primary"><?= e($user['emergency_contact'] ?: 'Not Provided') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
