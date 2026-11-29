<!-- Hero Banner with Animated Robot Mascot -->
<div class="row mb-4 fade-in">
    <div class="col-12">
        <div class="hr-hero-banner">
            <div class="hr-hero-bg-wrap">
                <img src="<?= asset('img/loginbgre.png') ?>" alt="" class="hr-hero-bg-photo">
            </div>

            <div class="hr-hero-left">
                <div class="hr-greeting-pill">
                    <span class="hr-pill-icon" id="timeGreetingIcon">☀️</span>
                    <span><span id="timeGreetingText">Good Morning</span>, <?= e(auth()['name']) ?> 👋</span>
                </div>

                <h1 class="hr-hero-title">
                    Welcome to
                    <span class="hr-brand-accent">HR Portal</span>
                </h1>

                <p class="hr-hero-subtitle">
                    Manage employees, attendance, and more with ease and efficiency.
                </p>

                <a href="<?= url('hr/employees') ?>" class="hr-explore-btn">
                    <span>Explore Features</span>
                    <span class="hr-btn-arrow"><i class="bi bi-arrow-right"></i></span>
                </a>
            </div>

            <div class="hr-hero-robot-area">
                <div class="hr-robot-box" onclick="cycleHrRobotState()" title="Click to interact with UFOSE Assistant">
                    <?php
                    $robot = [
                        'state' => 'idle',
                        'auto'  => true,
                        'width' => '260px',
                        'label' => 'Animated robot mascot',
                    ];
                    include dirname(__DIR__) . '/partials/robot.php';
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Dashboard Grid: Left 9 Cols (Stats + Events + Recent Table) | Right 3 Cols (Quick Actions + Promo) -->
<div class="row g-4 fade-in stagger-item">
    <!-- Left / Main Area -->
    <div class="col-xl-9">
        <!-- 4 Stat Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="hr-stat-card">
                    <div class="hr-stat-top">
                        <div class="hr-stat-icon green"><i class="bi bi-people-fill"></i></div>
                        <span class="hr-trend-pill">↑ +0%</span>
                    </div>
                    <div class="hr-stat-value"><?= e($totalEmployees) ?></div>
                    <div class="hr-stat-label">Active Employees</div>
                    <svg class="hr-stat-wave" viewBox="0 0 300 50" preserveAspectRatio="none">
                        <path d="M0,38 C70,12 135,48 210,20 C255,4 285,18 300,14 L300,50 L0,50 Z" fill="rgba(22, 184, 75, 0.16)"/>
                    </svg>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="hr-stat-card">
                    <div class="hr-stat-top">
                        <div class="hr-stat-icon teal"><i class="bi bi-calendar-check-fill"></i></div>
                        <span class="hr-trend-pill">↑ +0%</span>
                    </div>
                    <div class="hr-stat-value"><?= e($todayAttendance) ?></div>
                    <div class="hr-stat-label">Today's Attendance</div>
                    <svg class="hr-stat-wave" viewBox="0 0 300 50" preserveAspectRatio="none">
                        <path d="M0,36 C80,45 150,10 225,26 C265,34 285,20 300,16 L300,50 L0,50 Z" fill="rgba(20, 184, 166, 0.16)"/>
                    </svg>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="hr-stat-card">
                    <div class="hr-stat-top">
                        <div class="hr-stat-icon amber"><i class="bi bi-send-fill"></i></div>
                        <span class="hr-trend-pill">↑ +0%</span>
                    </div>
                    <div class="hr-stat-value"><?= e($pendingLeaves) ?></div>
                    <div class="hr-stat-label">Pending Leaves</div>
                    <svg class="hr-stat-wave" viewBox="0 0 300 50" preserveAspectRatio="none">
                        <path d="M0,30 C70,48 160,12 230,28 C270,38 288,18 300,12 L300,50 L0,50 Z" fill="rgba(245, 158, 11, 0.16)"/>
                    </svg>
                </div>
            </div>

            <div class="col-md-3 col-sm-6">
                <div class="hr-stat-card">
                    <div class="hr-stat-top">
                        <div class="hr-stat-icon purple"><i class="bi bi-envelope-fill"></i></div>
                        <span class="hr-trend-pill">↑ +0%</span>
                    </div>
                    <div class="hr-stat-value"><?= e($pendingInvites) ?></div>
                    <div class="hr-stat-label">Pending Invitations</div>
                    <svg class="hr-stat-wave" viewBox="0 0 300 50" preserveAspectRatio="none">
                        <path d="M0,35 C85,15 155,45 235,22 C270,12 288,24 300,18 L300,50 L0,50 Z" fill="rgba(139, 92, 246, 0.16)"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Bottom Row: Upcoming Events & Recent Employee Registrations -->
        <div class="row g-4">
            <!-- Upcoming Events -->
            <div class="col-lg-5">
                <div class="hr-glass-card h-100">
                    <div class="hr-glass-card-header">
                        <div class="hr-glass-card-title">
                            <span class="hr-title-icon"><i class="bi bi-calendar-event-fill"></i></span>
                            <span>Upcoming Events</span>
                        </div>
                        <a href="<?= url('shared/calendar') ?>" class="hr-view-link">
                            View Calendar <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="p-3">
                        <?php if (empty($upcomingEvents)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-calendar2-check fs-2 d-block mb-2 text-success opacity-50"></i>
                                <div class="fs-sm fw-semibold text-dark">No upcoming events</div>
                                <div class="fs-xs">Check the calendar for scheduled meetings or holidays.</div>
                            </div>
                        <?php else: ?>
                            <?php
                            $dateColors = ['d-green', 'd-blue', 'd-purple'];
                            foreach ($upcomingEvents as $idx => $ev):
                                $ts = strtotime($ev['date']);
                                $mon = strtoupper(date('M', $ts));
                                $day = date('d', $ts);
                                $colorClass = $dateColors[$idx % count($dateColors)];
                            ?>
                                <a href="<?= url('shared/calendar') ?>" class="hr-event-item">
                                    <div class="hr-event-date <?= $colorClass ?>">
                                        <span class="mon"><?= e($mon) ?></span>
                                        <span class="day"><?= e($day) ?></span>
                                    </div>
                                    <div class="hr-event-info">
                                        <div class="hr-event-name"><?= e($ev['title']) ?></div>
                                        <div class="hr-event-time"><?= e($ev['time']) ?></div>
                                    </div>
                                    <i class="bi bi-arrow-right hr-event-arrow"></i>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Employee Registrations & Invites -->
            <div class="col-lg-7">
                <div class="hr-glass-card h-100">
                    <div class="hr-glass-card-header">
                        <div class="hr-glass-card-title">
                            <span class="hr-title-icon"><i class="bi bi-people-fill"></i></span>
                            <span>Recent Employee Registrations &amp; Invites</span>
                        </div>
                        <a href="<?= url('hr/employees') ?>" class="hr-view-link">
                            View All <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="p-2">
                        <?php if (empty($recentEmployees)): ?>
                            <p class="text-muted text-center my-4">No employees found.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table hr-table align-middle" id="hrRecentEmployeesTable">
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
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="<?= avatar($emp['avatar_path'] ?? null) ?>" alt="Avatar" class="rounded-circle" style="width:30px; height:30px; object-fit:cover;">
                                                        <span class="fw-bold text-dark"><?= e($emp['name']) ?></span>
                                                    </div>
                                                </td>
                                                <td class="fs-xs"><?= e($emp['email']) ?></td>
                                                <td><span class="fw-medium text-secondary"><?= e($emp['position'] ?: 'Employee') ?></span></td>
                                                <td>
                                                    <?php if ($emp['status'] === 'active'): ?>
                                                        <span class="hr-status-pill active"><span class="dot"></span>Active</span>
                                                    <?php elseif ($emp['status'] === 'suspended'): ?>
                                                        <span class="hr-status-pill suspended"><span class="dot"></span>Suspended</span>
                                                    <?php else: ?>
                                                        <span class="hr-status-pill pending"><span class="dot"></span>Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-muted fs-xs"><?= formatDateTime($emp['created_at']) ?></td>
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
    </div>

    <!-- Right Sidebar Column: Quick Actions + Promo Card -->
    <div class="col-xl-3 d-flex flex-column gap-4">
        <!-- Quick Actions -->
        <div class="hr-glass-card">
            <div class="hr-glass-card-header">
                <div class="hr-glass-card-title">
                    <span class="hr-title-icon"><i class="bi bi-lightning-charge-fill"></i></span>
                    <span>Quick Actions</span>
                </div>
                <a href="<?= url('hr/employees') ?>" class="hr-view-link">
                    View All <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="hr-quick-grid">
                <a href="<?= url('hr/employees/invite') ?>" class="hr-quick-tile">
                    <i class="bi bi-person-plus-fill text-success"></i>
                    <span>Add Employee</span>
                </a>
                <a href="<?= url('hr/attendance') ?>" class="hr-quick-tile">
                    <i class="bi bi-calendar-check-fill" style="color: #0d9488;"></i>
                    <span>Mark Attendance</span>
                </a>
                <a href="<?= url('hr/leave-requests') ?>" class="hr-quick-tile">
                    <i class="bi bi-send-fill text-success"></i>
                    <span>Manage Leaves</span>
                </a>
                <a href="<?= url('hr/reports') ?>" class="hr-quick-tile">
                    <i class="bi bi-bar-chart-fill text-success"></i>
                    <span>View Reports</span>
                </a>
            </div>
        </div>

        <!-- Brand Feature Card -->
        <div class="hr-promo-card flex-grow-1">
            <img src="<?= asset('img/loginbgre.png') ?>" alt="UFOSE Workplace" class="hr-promo-bg">
            <div class="hr-promo-content d-flex justify-content-end">
                <img src="<?= asset('img/ufose logo.png') ?>" alt="UFOSE Software" class="hr-promo-logo">
            </div>
            <div class="hr-promo-content mt-4">
                <div class="hr-promo-title">Building a<br>Better Workplace Together</div>
                <div class="hr-promo-dots">
                    <span class="active"></span>
                    <span></span>
                    <span></span>
                </div>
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

    // Live filter on Recent Employees table when typing in topbar search
    const searchInput = document.getElementById('hrGlobalSearchInput');
    const table = document.getElementById('hrRecentEmployeesTable');
    if (searchInput && table) {
        searchInput.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            table.querySelectorAll('tbody tr').forEach(function(row) {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }
});

// Interactive robot mascot state cycling on click
const hrRobotStates = ['wave', 'think', 'love', 'idle'];
let hrRobotIdx = 0;
function cycleHrRobotState() {
    if (typeof window.RobotMascot === 'undefined') return;
    hrRobotIdx = (hrRobotIdx + 1) % hrRobotStates.length;
    const state = hrRobotStates[hrRobotIdx];
    window.RobotMascot.auto(false);
    window.RobotMascot.set(state);
}

function handleHrGlobalSearch(e) {
    const input = document.getElementById('hrGlobalSearchInput');
    if (input && !input.value.trim()) {
        e.preventDefault();
        return false;
    }
    return true;
}
</script>
