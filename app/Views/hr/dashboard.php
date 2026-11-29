<!-- Exact HR Portal 2-Column Asymmetric Grid Layout -->
<div class="hr-dash-layout fade-in">
    <!-- Left Main Column: Hero Banner + 4 Stat Cards + Events/Table Row -->
    <div class="hr-dash-main">
        <!-- Hero Banner with Animated Robot Mascot -->
        <div class="hr-hero-banner">
            <div class="hr-hero-bg-wrap">
                <img src="<?= asset('img/welcomebg.png') ?>" alt="" class="hr-hero-bg-photo">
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
                    Manage employees, attendance, and more<br class="d-none d-sm-inline"> with ease and efficiency.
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
                        'width' => '230px',
                        'label' => 'Animated robot mascot',
                    ];
                    include dirname(__DIR__) . '/partials/robot.php';
                    ?>
                </div>
            </div>
        </div>

        <!-- 4 Frosted KPI Stat Cards -->
        <div class="hr-stats-row">
            <?php
            $kpiCards = [
                [
                    'theme' => 'theme-emerald',
                    'icon'  => 'bi-people-fill',
                    'value' => $totalEmployees,
                    'label' => 'Active Employees',
                    'c1'    => 'rgba(16, 185, 129, 0.14)',
                    'c2'    => 'rgba(16, 185, 129, 0.34)',
                    'c3'    => 'rgba(5, 150, 105, 0.72)',
                ],
                [
                    'theme' => 'theme-cyan',
                    'icon'  => 'bi-calendar2-check-fill',
                    'value' => $todayAttendance,
                    'label' => "Today's Attendance",
                    'c1'    => 'rgba(6, 182, 212, 0.14)',
                    'c2'    => 'rgba(14, 165, 233, 0.32)',
                    'c3'    => 'rgba(2, 132, 199, 0.72)',
                ],
                [
                    'theme' => 'theme-amber',
                    'icon'  => 'bi-send-fill',
                    'value' => $pendingLeaves,
                    'label' => 'Pending Leaves',
                    'c1'    => 'rgba(245, 158, 11, 0.15)',
                    'c2'    => 'rgba(249, 115, 22, 0.34)',
                    'c3'    => 'rgba(234, 88, 12, 0.72)',
                ],
                [
                    'theme' => 'theme-violet',
                    'icon'  => 'bi-envelope-fill',
                    'value' => $pendingInvites,
                    'label' => 'Pending Invitations',
                    'c1'    => 'rgba(139, 92, 246, 0.14)',
                    'c2'    => 'rgba(124, 58, 237, 0.34)',
                    'c3'    => 'rgba(109, 40, 217, 0.72)',
                ],
            ];
            foreach ($kpiCards as $kpi):
            ?>
                <div class="hr-stat-card <?= $kpi['theme'] ?>">
                    <div class="hr-stat-top">
                        <div class="hr-stat-icon"><i class="bi <?= $kpi['icon'] ?>"></i></div>
                        <span class="hr-trend-pill"><i class="bi bi-graph-up-arrow"></i> +0%</span>
                    </div>
                    <div class="hr-stat-value"><?= e($kpi['value']) ?></div>
                    <div class="hr-stat-label"><?= e($kpi['label']) ?></div>
                    <svg class="hr-stat-wave" viewBox="0 0 300 120" preserveAspectRatio="none" aria-hidden="true">
                        <path d="M120,120 C155,75 185,48 235,38 C268,32 288,18 300,8 L300,120 Z" fill="<?= $kpi['c1'] ?>"/>
                        <path d="M40,120 C115,105 165,78 225,58 C262,46 285,36 300,26 L300,120 Z" fill="<?= $kpi['c2'] ?>"/>
                        <path d="M145,120 C200,104 238,76 272,56 C286,48 295,44 300,42 L300,120 Z" fill="<?= $kpi['c3'] ?>"/>
                        <g fill="rgba(255, 255, 255, 0.48)">
                            <circle cx="242" cy="88" r="1.8"/><circle cx="254" cy="88" r="1.8"/><circle cx="266" cy="88" r="1.8"/><circle cx="278" cy="88" r="1.8"/>
                            <circle cx="242" cy="98" r="1.8"/><circle cx="254" cy="98" r="1.8"/><circle cx="266" cy="98" r="1.8"/><circle cx="278" cy="98" r="1.8"/>
                            <circle cx="242" cy="108" r="1.8"/><circle cx="254" cy="108" r="1.8"/><circle cx="266" cy="108" r="1.8"/><circle cx="278" cy="108" r="1.8"/>
                        </g>
                    </svg>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Bottom Row: Upcoming Events & Recent Employee Registrations -->
        <div class="hr-bottom-row">
            <!-- Upcoming Events -->
            <div class="hr-glass-card hr-events-card h-100">
                <div class="hr-glass-card-header">
                    <div class="hr-glass-card-title">
                        <span class="hr-title-icon"><i class="bi bi-calendar-event-fill"></i></span>
                        <span>Upcoming Events</span>
                    </div>
                    <a href="<?= url('shared/calendar') ?>" class="hr-view-link">
                        View Calendar <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <div class="p-3 position-relative">
                    <?php if (empty($upcomingEvents)): ?>
                        <div class="text-center py-4 text-muted position-relative" style="z-index: 1;">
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
                <i class="bi bi-calendar3 hr-events-watermark" aria-hidden="true"></i>
            </div>

            <!-- Recent Employee Registrations & Invites -->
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
                                                    <img src="<?= avatar($emp['avatar_path'] ?? null) ?>" alt="Avatar" class="hr-emp-avatar">
                                                    <span class="fw-bold text-dark text-nowrap"><?= e($emp['name']) ?></span>
                                                </div>
                                            </td>
                                            <td class="fs-xs text-nowrap"><?= e($emp['email']) ?></td>
                                            <td><span class="fw-medium text-secondary text-nowrap"><?= e($emp['position'] ?: 'Employee') ?></span></td>
                                            <td>
                                                <?php if ($emp['status'] === 'active'): ?>
                                                    <span class="hr-status-pill active"><span class="dot"></span>Active</span>
                                                <?php elseif ($emp['status'] === 'suspended'): ?>
                                                    <span class="hr-status-pill suspended"><span class="dot"></span>Suspended</span>
                                                <?php else: ?>
                                                    <span class="hr-status-pill pending"><span class="dot"></span>Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted fs-xs text-nowrap"><?= formatDateTime($emp['created_at']) ?></td>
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

    <!-- Right Sidebar Column: Quick Actions + Promo Card -->
    <div class="hr-dash-side">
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
                    <span>Add<br>Employee</span>
                </a>
                <a href="<?= url('hr/attendance') ?>" class="hr-quick-tile">
                    <i class="bi bi-calendar-check-fill" style="color: #0d9488;"></i>
                    <span>Mark<br>Attendance</span>
                </a>
                <a href="<?= url('hr/leave-requests') ?>" class="hr-quick-tile">
                    <i class="bi bi-send-fill text-success"></i>
                    <span>Manage<br>Leaves</span>
                </a>
                <a href="<?= url('hr/reports') ?>" class="hr-quick-tile">
                    <i class="bi bi-bar-chart-fill text-success"></i>
                    <span>View<br>Reports</span>
                </a>
            </div>
        </div>

        <!-- Brand Feature Card -->
        <div class="hr-promo-card">
            <img src="<?= asset('img/loginBG.png') ?>" alt="UFOSE Software Campus" class="hr-promo-bg">
            <div class="hr-promo-content">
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