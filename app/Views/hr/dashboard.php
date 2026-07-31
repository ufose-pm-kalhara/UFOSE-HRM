<!-- Hero Banner -->
<div class="row mb-4 fade-in">
    <div class="col-12">
        <div class="dashboard-hero-card">
            <div class="hero-content">
                <div class="animated-greeting-box mb-2">
                    <span id="timeGreetingIcon">☀️</span>
                    <span id="timeGreetingText">Good Morning</span>,
                    <span class="animated-greeting-name"><?= e(auth()['name']) ?></span>
                </div>
                <h1 class="hero-title mb-2">
                    Welcome to <span class="hero-brand">HR Portal</span>
                </h1>
                <div class="hero-divider mb-3"></div>
                <p class="hero-description animated-subtext mb-0">
                    Manage employee directories, invitation flows, department structures, leave requests, and schedules from this control hub.
                </p>
            </div>
            <div class="hero-image-container">
                <img src="<?= asset('img/loginbgre.png') ?>" alt="Forest Banner" class="hero-bg-img">
            </div>
        </div>
    </div>
</div>

<div class="row fade-in stagger-item">
    <!-- Stat Cards -->
    <div class="col-xl-3 col-sm-6 mb-4">
        <div class="stat-card primary">
            <div class="stat-card-icon"><i class="bi bi-people"></i></div>
            <div class="stat-card-value"><?= e($totalEmployees) ?></div>
            <div class="stat-card-label">Active Employees</div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 mb-4">
        <div class="stat-card success">
            <div class="stat-card-icon"><i class="bi bi-calendar-check"></i></div>
            <div class="stat-card-value"><?= e($todayAttendance) ?></div>
            <div class="stat-card-label">Today's Attendance</div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 mb-4">
        <div class="stat-card warning">
            <div class="stat-card-icon"><i class="bi bi-calendar-x"></i></div>
            <div class="stat-card-value"><?= e($pendingLeaves) ?></div>
            <div class="stat-card-label">Pending Leaves</div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6 mb-4">
        <div class="stat-card danger">
            <div class="stat-card-icon"><i class="bi bi-envelope-open"></i></div>
            <div class="stat-card-value"><?= e($pendingInvites) ?></div>
            <div class="stat-card-label">Pending Invitations</div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recently Joined / Invited Employees -->
    <div class="col-md-12">
        <div class="card mb-4" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Employee Registrations & Invites</span>
                <a href="<?= url('hr/employees') ?>" class="btn btn-sm btn-outline-success">View Directory</a>
            </div>
            <div class="card-body">
                <?php if (empty($recentEmployees)): ?>
                    <p class="text-muted text-center my-3">No employees found.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Position</th>
                                    <th>Status</th>
                                    <th>Joined At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentEmployees as $emp): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?= avatar($emp['avatar_path'] ?? null) ?>" alt="Avatar" class="avatar-sm me-2 rounded-circle" style="width:32px; height:32px; object-fit:cover;">
                                                <span class="fw-bold"><?= e($emp['name']) ?></span>
                                            </div>
                                        </td>
                                        <td><?= e($emp['email']) ?></td>
                                        <td><span class="badge bg-secondary"><?= e($emp['position'] ?: 'Employee') ?></span></td>
                                        <td>
                                            <?php if ($emp['status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php elseif ($emp['status'] === 'suspended'): ?>
                                                <span class="badge bg-danger">Suspended</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Pending Invite</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted fs-sm"><?= formatDateTime($emp['created_at']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const hour = new Date().getHours();
    const greetingText = document.getElementById('timeGreetingText');
    const greetingIcon = document.getElementById('timeGreetingIcon');
    
    if (greetingText && greetingIcon) {
        if (hour >= 5 && hour < 12) {
            greetingText.textContent = 'Good Morning';
            greetingIcon.textContent = '☀️';
        } else if (hour >= 12 && hour < 17) {
            greetingText.textContent = 'Good Afternoon';
            greetingIcon.textContent = '🌤️';
        } else if (hour >= 17 && hour < 22) {
            greetingText.textContent = 'Good Evening';
            greetingIcon.textContent = '🌙';
        } else {
            greetingText.textContent = 'Good Night';
            greetingIcon.textContent = '✨';
        }
    }
});
</script>
