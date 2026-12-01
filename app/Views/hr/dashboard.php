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
                <div class="hr-robot-box" onclick="handleFozzyClick()" title="Click Fozzy to interact & open chat">
                    <?php
                    $robot = [
                        'state' => 'wave',
                        'auto'  => false,
                        'width' => '230px',
                        'label' => 'Animated robot mascot Fozzy',
                    ];
                    include dirname(__DIR__) . '/partials/robot.php';
                    ?>
                </div>
                <div class="hr-robot-greet-bubble is-visible" id="hrRobotGreetingBubble" aria-live="polite">
                    <div class="hr-bubble-float">
                        <svg class="hr-bubble-svg" viewBox="0 0 280 120" preserveAspectRatio="none" aria-hidden="true">
                            <defs>
                                <linearGradient id="hrBubRim" x1="100%" y1="30%" x2="0%" y2="70%">
                                    <stop offset="0%" stop-color="#0ea5e9"/>
                                    <stop offset="52%" stop-color="#60a5fa"/>
                                    <stop offset="100%" stop-color="#a855f7"/>
                                </linearGradient>
                                <linearGradient id="hrBubFill" x1="100%" y1="0%" x2="0%" y2="100%">
                                    <stop offset="0%" stop-color="rgba(186, 230, 253, 0.80)"/>
                                    <stop offset="50%" stop-color="rgba(240, 249, 255, 0.72)"/>
                                    <stop offset="100%" stop-color="rgba(233, 213, 255, 0.76)"/>
                                </linearGradient>
                                <linearGradient id="hrBubSheen" x1="100%" y1="0%" x2="25%" y2="85%">
                                    <stop offset="0%" stop-color="rgba(255, 255, 255, 0.88)"/>
                                    <stop offset="48%" stop-color="rgba(255, 255, 255, 0.25)"/>
                                    <stop offset="100%" stop-color="rgba(255, 255, 255, 0)"/>
                                </linearGradient>
                                <linearGradient id="hrRayGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" stop-color="#fde047"/>
                                    <stop offset="55%" stop-color="#fb923c"/>
                                    <stop offset="100%" stop-color="#ea580c"/>
                                </linearGradient>
                                <filter id="hrBubShadow" x="-12%" y="-15%" width="128%" height="145%">
                                    <feDropShadow dx="0" dy="10" stdDeviation="8" flood-color="#0f172a" flood-opacity="0.18"/>
                                </filter>
                            </defs>
                            <!-- Mirrored 3D Glass Bubble Body + Curved Bottom-Right Tail pointing to Robot -->
                            <g filter="url(#hrBubShadow)" transform="translate(280, 0) scale(-1, 1)">
                                <path d="M52,26 H216 C240,26 254,42 254,62 C254,82 240,98 216,98 H64 C52,98 44,98 37,103 C28,109 21,114 19,113 C17,111 22,102 25,95 C17,88 14,76 14,62 C14,42 28,26 52,26 Z"
                                      fill="url(#hrBubFill)" stroke="url(#hrBubRim)" stroke-width="3.2" stroke-linejoin="round"/>
                                <!-- Inner 3D Glossy Bevel Rim -->
                                <path d="M53,30 H215 C236,30 249,44 249,62 C249,80 236,94 215,94 H62 C51,94 43,94 36,99 C30,103 26,106 24,106 C25,103 28,97 30,93 C22,86 19,75 19,62 C19,44 32,30 53,30 Z"
                                      fill="none" stroke="rgba(255, 255, 255, 0.72)" stroke-width="1.6"/>
                                <!-- Diagonal Glass Sheen -->
                                <path d="M52,28 H155 L112,96 H64 C52,96 44,96 37,101 L23,110 L27,94 C19,87 16,75 16,62 C16,43 30,28 52,28 Z"
                                      fill="url(#hrBubSheen)" opacity="0.65"/>
                                <!-- Specular Highlight Arc -->
                                <path d="M26,56 C27,41 37,33 54,32" fill="none" stroke="rgba(255, 255, 255, 0.94)" stroke-width="3.2" stroke-linecap="round"/>
                            </g>
                            <!-- 3 Glossy 3D Pop Rays at Top-Left -->
                            <g class="hr-bub-rays" transform="translate(280, 0) scale(-1, 1)">
                                <path d="M236,6 C239,4 244,5 244,9 L241,24 C240,27 236,27 235,24 L232,10 C231,7 233,6 236,6 Z" fill="url(#hrRayGrad)" stroke="#c2410c" stroke-width="0.9"/>
                                <path d="M255,15 C258,14 261,17 259,20 L248,32 C246,34 243,32 244,29 L250,17 C251,15 253,15 255,15 Z" fill="url(#hrRayGrad)" stroke="#c2410c" stroke-width="0.9"/>
                                <path d="M266,32 C268,34 267,38 264,39 L250,41 C247,41 246,38 249,36 L261,31 C263,30 265,31 266,32 Z" fill="url(#hrRayGrad)" stroke="#c2410c" stroke-width="0.9"/>
                            </g>
                        </svg>
                        <div class="hr-bubble-inner">
                            <div class="hr-bubble-msg is-active" id="hrBubbleMsg1">
                                <div class="hr-greet-title"><span id="robotGreetingText">Good Morning</span>, <?= e(auth()['name']) ?>! 👋</div>
                                <div class="hr-greet-sub">Welcome to HR Portal</div>
                            </div>
                            <div class="hr-bubble-msg" id="hrBubbleMsg2">
                                <div class="hr-greet-title">I am Fozzy 🤖</div>
                                <div class="hr-greet-sub">What are we gonna do today?</div>
                            </div>
                            <div class="hr-bubble-msg" id="hrBubbleMsg3">
                                <div class="hr-greet-title" id="hrBubbleMsg3Title">Love your energy! 💖</div>
                                <div class="hr-greet-sub" id="hrBubbleMsg3Sub">Click another 3 times to open chat 💬</div>
                            </div>
                        </div>
                    </div>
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

<!-- Fozzy 3D Glassmorphism Chat Popup (Right Side) -->
<div class="hr-fozzy-chat-popup" id="hrFozzyChatPopup" role="dialog" aria-label="Chat with Fozzy" aria-hidden="true">
    <svg class="hr-chat-rays" viewBox="0 0 60 60" aria-hidden="true">
        <defs>
            <linearGradient id="hrChatRayGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#fde047"/>
                <stop offset="55%" stop-color="#fb923c"/>
                <stop offset="100%" stop-color="#ea580c"/>
            </linearGradient>
        </defs>
        <path d="M18,4 C22,2 27,4 27,8 L23,25 C22,29 17,29 16,25 L13,9 C12,6 15,4 18,4 Z" fill="url(#hrChatRayGrad)" stroke="#c2410c" stroke-width="1"/>
        <path d="M39,14 C42,13 46,16 44,20 L31,34 C29,36 26,33 27,30 L34,16 C35,14 37,14 39,14 Z" fill="url(#hrChatRayGrad)" stroke="#c2410c" stroke-width="1"/>
        <path d="M52,33 C54,36 53,40 49,41 L33,43 C30,43 29,40 32,37 L46,32 C48,31 50,31 52,33 Z" fill="url(#hrChatRayGrad)" stroke="#c2410c" stroke-width="1"/>
    </svg>
    <div class="hr-fozzy-chat-header">
        <div class="d-flex align-items-center gap-2">
            <div class="hr-fozzy-avatar">🤖</div>
            <div>
                <div class="hr-fozzy-name">Fozzy AI</div>
                <div class="hr-fozzy-status"><span class="hr-fozzy-dot"></span> Online • HR Buddy</div>
            </div>
        </div>
        <button type="button" class="hr-fozzy-close" onclick="closeFozzyChat()" aria-label="Close chat">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="hr-fozzy-messages" id="hrFozzyMessages">
        <div class="hr-fozzy-msg bot">
            <div class="hr-fozzy-bubble">Hey <?= e(auth()['name']) ?>! 🌟 I'm Fozzy! Ask me anything or share a goal—let's make today awesome! 💪✨</div>
        </div>
    </div>
    <form class="hr-fozzy-input-bar" id="hrFozzyForm" onsubmit="return sendFozzyMessage(event)">
        <input type="text" id="hrFozzyInput" class="hr-fozzy-input" placeholder="Message Fozzy..." maxlength="400" autocomplete="off" required>
        <button type="submit" class="hr-fozzy-send" id="hrFozzySendBtn" aria-label="Send message">
            <i class="bi bi-send-fill"></i>
        </button>
    </form>
</div>

<script>
const fozzyIntroUserName = <?= json_encode((string) (auth()['name'] ?? 'Friend')) ?>;
const fozzyChatEndpoint = <?= json_encode(url('api/fozzy/chat')) ?>;
let fozzyClickStage = 0; // 0: idle/main, 1: think, 2: love+prompt, 3: 2 left, 4: 1 left -> next opens chat
let fozzyIntroTimers = [];
let fozzyChatHistory = [];
let fozzyIsBusy = false;

function clearFozzyTimers() {
    fozzyIntroTimers.forEach(function(id) { clearTimeout(id); });
    fozzyIntroTimers = [];
}

function setFozzyBubbleStep(stepId) {
    const bubble = document.getElementById('hrRobotGreetingBubble');
    if (!bubble) return;
    ['hrBubbleMsg1', 'hrBubbleMsg2', 'hrBubbleMsg3'].forEach(function(id) {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('is-active', id === stepId);
    });
    if (stepId) {
        bubble.classList.add('is-visible');
    } else {
        bubble.classList.remove('is-visible');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const hour = new Date().getHours();
    const greetingText = document.getElementById('timeGreetingText');
    const greetingIcon = document.getElementById('timeGreetingIcon');
    const robotGreetingText = document.getElementById('robotGreetingText');

    let greetPhrase = 'Good Morning';
    let greetEmoji = '☀️';
    if (hour >= 5 && hour < 12) {
        greetPhrase = 'Good Morning';
        greetEmoji = '☀️';
    } else if (hour >= 12 && hour < 17) {
        greetPhrase = 'Good Afternoon';
        greetEmoji = '🌤️';
    } else if (hour >= 17 && hour < 22) {
        greetPhrase = 'Good Evening';
        greetEmoji = '🌙';
    } else {
        greetPhrase = 'Good Night';
        greetEmoji = '✨';
    }

    if (greetingText && greetingIcon) {
        greetingText.textContent = greetPhrase;
        greetingIcon.textContent = greetEmoji;
    }
    if (robotGreetingText) {
        robotGreetingText.textContent = greetPhrase;
    }

    // Entry animation: wave + Msg 1 (3s) -> Msg 2 "I am Fozzy..." (5s) -> main state ('idle')
    if (typeof window.RobotMascot !== 'undefined') {
        window.RobotMascot.auto(false);
        window.RobotMascot.set('wave');
    }
    setFozzyBubbleStep('hrBubbleMsg1');

    fozzyIntroTimers.push(setTimeout(function() {
        setFozzyBubbleStep('hrBubbleMsg2');
    }, 3000));

    fozzyIntroTimers.push(setTimeout(function() {
        setFozzyBubbleStep(null);
        if (typeof window.RobotMascot !== 'undefined') {
            window.RobotMascot.set('idle');
        }
    }, 8000));

    // Close chat on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeFozzyChat();
        }
    });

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

// Click sequence: 1 -> think | 2 -> love + "Click 3 more times" | 3,4,5 -> open right-side 3D chat popup
function handleFozzyClick() {
    if (typeof window.RobotMascot === 'undefined') return;
    clearFozzyTimers();
    window.RobotMascot.auto(false);

    const msg3Title = document.getElementById('hrBubbleMsg3Title');
    const msg3Sub = document.getElementById('hrBubbleMsg3Sub');

    fozzyClickStage += 1;

    if (fozzyClickStage === 1) {
        setFozzyBubbleStep(null);
        window.RobotMascot.set('think');
    } else if (fozzyClickStage === 2) {
        window.RobotMascot.set('love');
        if (msg3Title && msg3Sub) {
            msg3Title.textContent = 'Love your vibe! 💖';
            msg3Sub.textContent = 'Click another 3 times to open chat 💬';
        }
        fozzyIntroTimers.push(setTimeout(function() {
            setFozzyBubbleStep('hrBubbleMsg3');
        }, 650));
    } else if (fozzyClickStage === 3) {
        window.RobotMascot.set('idle');
        if (msg3Title && msg3Sub) {
            msg3Title.textContent = '2 more clicks! ✨';
            msg3Sub.textContent = 'Unlocking Fozzy AI chat...';
        }
        setFozzyBubbleStep('hrBubbleMsg3');
    } else if (fozzyClickStage === 4) {
        window.RobotMascot.set('idle');
        if (msg3Title && msg3Sub) {
            msg3Title.textContent = '1 last click! 🚀';
            msg3Sub.textContent = 'Ready to chat with you!';
        }
        setFozzyBubbleStep('hrBubbleMsg3');
    } else {
        fozzyClickStage = 0;
        setFozzyBubbleStep(null);
        window.RobotMascot.set('wave');
        openFozzyChat();
        fozzyIntroTimers.push(setTimeout(function() {
            window.RobotMascot.set('idle');
        }, 2000));
    }
}

function openFozzyChat() {
    const popup = document.getElementById('hrFozzyChatPopup');
    const input = document.getElementById('hrFozzyInput');
    if (!popup) return;
    popup.classList.add('is-open');
    popup.setAttribute('aria-hidden', 'false');
    if (input) {
        setTimeout(function() { input.focus(); }, 250);
    }
}

function closeFozzyChat() {
    const popup = document.getElementById('hrFozzyChatPopup');
    if (!popup) return;
    popup.classList.remove('is-open');
    popup.setAttribute('aria-hidden', 'true');
    fozzyClickStage = 0;
}

function appendFozzyMessage(sender, text, isTyping) {
    const container = document.getElementById('hrFozzyMessages');
    if (!container) return null;

    const wrap = document.createElement('div');
    wrap.className = 'hr-fozzy-msg ' + sender;

    const bubble = document.createElement('div');
    bubble.className = 'hr-fozzy-bubble' + (isTyping ? ' is-typing' : '');
    if (isTyping) {
        bubble.innerHTML = '<span></span><span></span><span></span>';
    } else {
        bubble.textContent = text;
    }

    wrap.appendChild(bubble);
    container.appendChild(wrap);
    container.scrollTop = container.scrollHeight;
    return wrap;
}

async function sendFozzyMessage(e) {
    if (e) e.preventDefault();
    if (fozzyIsBusy) return false;

    const input = document.getElementById('hrFozzyInput');
    const sendBtn = document.getElementById('hrFozzySendBtn');
    const text = input ? input.value.trim() : '';
    if (!text) return false;

    fozzyIsBusy = true;
    input.value = '';
    if (sendBtn) sendBtn.disabled = true;

    appendFozzyMessage('user', text, false);
    const typingEl = appendFozzyMessage('bot', '', true);

    if (typeof window.RobotMascot !== 'undefined') {
        window.RobotMascot.set('think');
    }

    try {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

        const res = await fetch(fozzyChatEndpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                message: text,
                history: fozzyChatHistory.slice(-6)
            })
        });

        const data = await res.json();
        if (typingEl && typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);

        if (res.ok && data.success && data.reply) {
            appendFozzyMessage('bot', data.reply, false);
            fozzyChatHistory.push({ role: 'user', text: text });
            fozzyChatHistory.push({ role: 'model', text: data.reply });
            if (typeof window.RobotMascot !== 'undefined') {
                window.RobotMascot.set('idle');
            }
        } else {
            appendFozzyMessage('bot', data.error || "I'm a little busy right now! ☕😅 Try again in a moment—you're doing great! 💪✨", false);
            if (typeof window.RobotMascot !== 'undefined') {
                window.RobotMascot.set('idle');
            }
        }
    } catch (err) {
        if (typingEl && typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);
        const sleepyMessages = [
            "Shh... I'm catching a quick nap! 😴💤 Wake me up again shortly! 🌟✨",
            "I'm a bit busy right now! ☕😅 Message me again soon—you've got this! 💪✨",
            "Just grabbed a quick coffee break! ☕😄 Try again in a moment, partner! 💖✨"
        ];
        appendFozzyMessage('bot', sleepyMessages[Math.floor(Math.random() * sleepyMessages.length)], false);
        if (typeof window.RobotMascot !== 'undefined') {
            window.RobotMascot.set('idle');
        }
    } finally {
        fozzyIsBusy = false;
        if (sendBtn) sendBtn.disabled = false;
        if (input) input.focus();
    }

    return false;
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