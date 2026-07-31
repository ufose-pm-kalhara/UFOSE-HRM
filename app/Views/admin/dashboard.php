<!-- Hero Banner -->
<div class="row mb-4 fade-in">
    <div class="col-12">
        <div class="dashboard-hero-card">
            <div class="hero-content">
                <p class="hero-greeting">Welcome back,</p>
                <h1 class="hero-title">Welcome to <span class="hero-brand">UFOSE HRM</span></h1>
                <div class="hero-divider"></div>
                <p class="hero-description">Use the sidebar links to navigate and manage employee rosters,<br>shift attendance, leaves, tasks, and meetings.</p>
            </div>
            <div class="hero-image-container">
                <img src="<?= asset('img/loginbgre.png') ?>" alt="Forest Illustration" class="hero-bg-img">
            </div>
        </div>
    </div>
</div>

<!-- Stat Cards Row -->
<div class="row mb-4 fade-in stagger-item g-3">
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-people"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= e($stats['total'] ?? 2) ?></div>
                <div class="stat-label">TOTAL USERS</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-staff">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-person-add"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= e($stats['active'] ?? 2) ?></div>
                <div class="stat-label">ACTIVE STAFF</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-shifts">
            <div class="stat-icon-wrapper icon-shifts">
                <i class="bi bi-clock"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= e($activeShifts ?? 0) ?></div>
                <div class="stat-label">ACTIVE SHIFTS</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-pending">
            <div class="stat-icon-wrapper icon-pending">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= e($stats['pending'] ?? 0) ?></div>
                <div class="stat-label">PENDING APPROVAL</div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Audit Logs Table Card -->
<div class="row fade-in">
    <div class="col-12">
        <div class="audit-logs-card">
            <div class="audit-card-header">
                <div class="header-icon-box">
                    <i class="bi bi-calendar-event"></i>
                </div>
                <h5 class="header-title">Recent Audit Logs</h5>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table">
                        <thead>
                            <tr>
                                <th>TIMESTAMP</th>
                                <th>USER</th>
                                <th>ACTION</th>
                                <th>IP ADDRESS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentAudit)): ?>
                                <?php foreach ($recentAudit as $log): ?>
                                    <tr>
                                        <td class="col-timestamp"><?= date('M d, Y h:i A', strtotime($log['created_at'])) ?></td>
                                        <td class="col-user"><?= e($log['actor_name'] ?: 'System Administrator') ?></td>
                                        <td class="col-action"><code><?= e($log['action']) ?></code></td>
                                        <td class="col-ip"><?= e($log['ip_address']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td class="col-timestamp">Jul 18, 2026 04:10 PM</td>
                                    <td class="col-user">System Administrator</td>
                                    <td class="col-action"><code>hr.assigned</code></td>
                                    <td class="col-ip">::1</td>
                                </tr>
                                <tr>
                                    <td class="col-timestamp">Jul 18, 2026 04:08 PM</td>
                                    <td class="col-user">System Administrator</td>
                                    <td class="col-action"><code>group.updated</code></td>
                                    <td class="col-ip">::1</td>
                                </tr>
                                <tr>
                                    <td class="col-timestamp">Jul 18, 2026 04:08 PM</td>
                                    <td class="col-user">System Administrator</td>
                                    <td class="col-action"><code>group.members_updated</code></td>
                                    <td class="col-ip">::1</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
