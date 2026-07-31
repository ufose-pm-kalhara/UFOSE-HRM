<div class="row fade-in mb-4">
    <div class="col-12">
        <div class="dashboard-hero-card">
            <div class="hero-content">
                <p class="hero-greeting">Project Manager Dashboard</p>
                <h1 class="hero-title">Welcome to <span class="hero-brand">Group Management</span></h1>
                <div class="hero-divider"></div>
                <p class="hero-description">Manage your assigned groups, team members, assign tasks, schedule group meetings,<br>and plan project development phases.</p>
            </div>
            <div class="hero-image-container">
                <img src="<?= asset('img/loginbgre.png') ?>" alt="Illustration" class="hero-bg-img">
            </div>
        </div>
    </div>
</div>

<!-- Stat Cards -->
<div class="row mb-4 fade-in stagger-item g-3">
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-people-fill"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= count($managedGroups) ?></div>
                <div class="stat-label">MANAGED GROUPS</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-staff">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-person-workspace"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= count($members) ?></div>
                <div class="stat-label">GROUP MEMBERS</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-shifts">
            <div class="stat-icon-wrapper icon-shifts">
                <i class="bi bi-kanban"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= count($tasks) ?></div>
                <div class="stat-label">ASSIGNED TASKS</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-pending">
            <div class="stat-icon-wrapper icon-pending">
                <i class="bi bi-diagram-3-fill"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= count($projects) ?></div>
                <div class="stat-label">GROUP PROJECTS</div>
            </div>
        </div>
    </div>
</div>

<!-- Managed Groups Overview & Quick Actions -->
<div class="row g-4 fade-in mb-4">
    <div class="col-lg-6">
        <div class="audit-logs-card h-100 p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold text-dark-title mb-0"><i class="bi bi-people text-success me-2"></i>My Managed Groups</h5>
                <a href="<?= url('project-manager/members') ?>" class="btn btn-sm btn-outline-success">Manage Members</a>
            </div>
            <div class="list-group">
                <?php foreach ($managedGroups as $g): ?>
                    <div class="list-group-item bg-body-tertiary border-0 mb-2 rounded-3 p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-1 text-primary"><?= e($g['name']) ?></h6>
                            <p class="fs-xs text-muted mb-0"><?= e($g['description'] ?: 'No description') ?></p>
                        </div>
                        <a href="<?= url('project-manager/members') ?>" class="btn btn-sm btn-ghost text-accent fw-bold">
                            View <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="audit-logs-card h-100 p-4">
            <h5 class="fw-bold text-dark-title mb-3"><i class="bi bi-lightning-charge text-warning me-2"></i>Project Manager Quick Actions</h5>
            <div class="d-grid gap-2">
                <a href="<?= url('project-manager/tasks') ?>" class="btn btn-outline-primary py-2.5 text-start d-flex align-items-center gap-3">
                    <i class="bi bi-plus-square-fill fs-5"></i>
                    <div>
                        <div class="fw-bold">Assign Task to Group Member</div>
                        <div class="fs-xs opacity-75">Create new assignments for team members</div>
                    </div>
                </a>
                <a href="<?= url('shared/meetings/create') ?>" class="btn btn-outline-success py-2.5 text-start d-flex align-items-center gap-3">
                    <i class="bi bi-camera-video-fill fs-5"></i>
                    <div>
                        <div class="fw-bold">Schedule Group Meeting</div>
                        <div class="fs-xs opacity-75">Setup video calls and team syncing sessions</div>
                    </div>
                </a>
                <a href="<?= url('project-manager/projects') ?>" class="btn btn-outline-info py-2.5 text-start d-flex align-items-center gap-3">
                    <i class="bi bi-diagram-3-fill fs-5"></i>
                    <div>
                        <div class="fw-bold">Plan Project Development Phases</div>
                        <div class="fs-xs opacity-75">Define roadmap phases & track progress</div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>
