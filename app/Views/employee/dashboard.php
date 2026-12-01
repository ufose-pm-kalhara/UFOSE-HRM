<!-- Hero Banner with Fozzy Bot -->
<div class="row mb-4 fade-in">
    <div class="col-12">
        <div class="hr-hero-banner hr-hero-banner--full">
            <div class="hr-hero-bg-wrap">
                <img src="<?= asset('img/welcomebg.png') ?>" alt="" class="hr-hero-bg-photo">
            </div>

            <div class="hr-hero-left">
                <div class="hr-greeting-pill">
                    <span class="hr-pill-icon" id="timeGreetingIcon">☀️</span>
                    <span><span id="timeGreetingText">Good Morning</span>, <?= e(auth()['name']) ?> 👋</span>
                </div>

                <h1 class="hr-hero-title">
                    Welcome back to
                    <span class="hr-brand-accent">UFOSE HRM</span>
                </h1>

                <p class="hr-hero-subtitle">
                    Have a productive day today. Here is your personalized employee dashboard summary.
                </p>

                <a href="<?= url('employee/shift') ?>" class="hr-explore-btn">
                    <span>Open Work Tracker</span>
                    <span class="hr-btn-arrow"><i class="bi bi-stopwatch-fill"></i></span>
                </a>
            </div>

            <?php
            $fozzyWelcomeSub = 'Welcome to Employee Portal';
            include dirname(__DIR__) . '/partials/fozzy_hero_robot.php';
            ?>
        </div>
    </div>
</div>

<!-- Stat Cards Row -->
<div class="row mb-4 fade-in stagger-item g-3">
    <!-- Work Status Stat Card -->
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-shifts">
            <div class="stat-icon-wrapper icon-shifts">
                <i class="bi bi-clock-history"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-5">
                    <?php if (!$todayAttendance): ?>
                        <span class="text-warning">Not Started</span>
                    <?php elseif ($todayAttendance['status'] === 'clocked_in'): ?>
                        <span class="text-success">Working</span>
                    <?php elseif ($todayAttendance['status'] === 'on_break'): ?>
                        <span class="text-info">On Break</span>
                    <?php else: ?>
                        <span class="text-secondary">Work Ended</span>
                    <?php endif; ?>
                </div>
                <div class="stat-label">TODAY'S WORK STATUS</div>
            </div>
        </div>
    </div>

    <!-- Pending Tasks Stat Card -->
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-pending">
            <div class="stat-icon-wrapper icon-pending">
                <i class="bi bi-check2-square"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= count($pendingTasks) ?></div>
                <div class="stat-label">PENDING TASKS</div>
            </div>
        </div>
    </div>

    <!-- Upcoming Meetings Stat Card -->
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-camera-video"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number"><?= count($upcomingMeetings) ?></div>
                <div class="stat-label">UPCOMING MEETINGS</div>
            </div>
        </div>
    </div>

    <!-- Leave Balances Stat Card -->
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-staff">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-calendar2-check"></i>
            </div>
            <div class="stat-content-wrapper">
                <?php 
                    $totalRemainingLeave = array_sum(array_column($leaveBalances, 'remaining_days'));
                ?>
                <div class="stat-number"><?= number_format($totalRemainingLeave, 1) ?></div>
                <div class="stat-label">DAYS LEAVE LEFT</div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Grid -->
<div class="row fade-in g-4">
    <!-- Left Column: Work Tracker Status & Recent Notices -->
    <div class="col-lg-8">
        <!-- Work Tracker Widget Card -->
        <div class="audit-logs-card mb-4">
            <div class="audit-card-header">
                <div class="header-icon-box">
                    <i class="bi bi-stopwatch-fill"></i>
                </div>
                <h5 class="header-title">Today's Work Tracker Status</h5>
            </div>
            <div class="audit-card-body p-4">
                <?php if (!$todayAttendance): ?>
                    <div class="alert alert-warning border border-warning-subtle mb-0 d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: rgba(245, 158, 11, 0.08); color: var(--accent-warning);">
                        <div>
                            <i class="bi bi-exclamation-triangle-fill me-2"></i> You have not started your work today yet.
                        </div>
                        <a href="<?= url('employee/shift') ?>" class="btn btn-sm btn-warning text-dark fw-bold">Clock In Now</a>
                    </div>
                <?php else: ?>
                    <div class="row g-3 text-center text-md-start">
                        <div class="col-md-3">
                            <span class="text-muted fs-xs d-block text-uppercase fw-bold">Started At</span>
                            <span class="fw-bold text-success fs-5"><?= date('h:i A', strtotime($todayAttendance['clock_in_at'])) ?></span>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted fs-xs d-block text-uppercase fw-bold">Current Status</span>
                            <?php if ($todayAttendance['status'] === 'clocked_in'): ?>
                                <span class="badge bg-success px-3 py-1.5 rounded-pill">Working</span>
                            <?php elseif ($todayAttendance['status'] === 'on_break'): ?>
                                <span class="badge bg-info text-dark px-3 py-1.5 rounded-pill">On Break</span>
                            <?php else: ?>
                                <span class="badge bg-danger px-3 py-1.5 rounded-pill">Work Ended</span>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted fs-xs d-block text-uppercase fw-bold">Break Time</span>
                            <span class="fw-bold text-primary fs-6"><?= e($todayAttendance['break_minutes'] ?: 0) ?> mins</span>
                        </div>
                        <div class="col-md-3">
                            <span class="text-muted fs-xs d-block text-uppercase fw-bold">Ended At</span>
                            <span class="fw-bold text-secondary fs-6"><?= $todayAttendance['clock_out_at'] ? date('h:i A', strtotime($todayAttendance['clock_out_at'])) : 'Ongoing' ?></span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Company Notices Card -->
        <div class="audit-logs-card">
            <div class="audit-card-header justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-megaphone-fill"></i>
                    </div>
                    <h5 class="header-title">Recent Company Notices</h5>
                </div>
                <a href="<?= url('shared/notices') ?>" class="btn btn-sm btn-ghost text-accent fw-bold fs-xs">View All <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="audit-card-body p-0">
                <?php if (empty($notices)): ?>
                    <div class="empty-state py-4 text-center">
                        <i class="bi bi-bell-slash fs-2 text-muted"></i>
                        <p class="text-muted fs-sm mt-2 mb-0">No recent notices available.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($notices as $notice): ?>
                            <div class="list-group-item bg-transparent border-color p-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <h6 class="mb-0 text-primary fw-bold"><?= e($notice['title']) ?></h6>
                                    <span class="badge bg-secondary-subtle text-secondary fs-xxs"><?= formatDate($notice['created_at']) ?></span>
                                </div>
                                <p class="text-secondary fs-sm mb-2"><?= e(substr(strip_tags($notice['body']), 0, 140)) ?>...</p>
                                <div class="fs-xs text-muted d-flex align-items-center gap-1">
                                    <i class="bi bi-person-circle"></i> Posted by: <span class="text-accent font-weight-medium"><?= e($notice['author_name'] ?: 'Admin') ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right Column: Leave Balances, Tasks & Meetings -->
    <div class="col-lg-4">
        <!-- Leave Balance Card -->
        <div class="audit-logs-card mb-4">
            <div class="audit-card-header justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-calendar-check-fill"></i>
                    </div>
                    <h5 class="header-title">Leave Balance (<?= date('Y') ?>)</h5>
                </div>
                <a href="<?= url('employee/leave') ?>" class="btn btn-sm btn-ghost text-accent fw-bold fs-xs">Manage</a>
            </div>
            <div class="audit-card-body p-3">
                <?php if (empty($leaveBalances)): ?>
                    <p class="text-muted text-center my-3 fs-sm">No leave balances set for this year.</p>
                <?php else: ?>
                    <?php foreach ($leaveBalances as $bal): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold fs-xs text-primary"><?= e(leaveTypeLabel($bal['leave_type'])) ?> Leave</span>
                                <span class="fs-xs text-secondary"><?= e($bal['remaining_days']) ?> / <?= e($bal['total_days']) ?> Days</span>
                            </div>
                            <?php 
                            $percent = $bal['total_days'] > 0 ? ($bal['remaining_days'] / $bal['total_days']) * 100 : 0;
                            ?>
                            <div class="progress" style="height: 6px; background: var(--bg-input);">
                                <div class="progress-bar bg-success rounded-pill" role="progressbar" style="width: <?= $percent ?>%" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pending Tasks Card -->
        <div class="audit-logs-card mb-4">
            <div class="audit-card-header justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-check2-square"></i>
                    </div>
                    <h5 class="header-title">My Pending Tasks</h5>
                </div>
                <a href="<?= url('employee/tasks') ?>" class="btn btn-sm btn-ghost text-accent fw-bold fs-xs">View All</a>
            </div>
            <div class="audit-card-body p-0">
                <?php if (empty($pendingTasks)): ?>
                    <div class="empty-state py-4 text-center">
                        <i class="bi bi-check-all fs-2 text-muted"></i>
                        <p class="text-muted fs-sm mt-2 mb-0">No pending tasks assigned.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($pendingTasks as $task): ?>
                            <div class="list-group-item bg-transparent border-color p-3">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <span class="fw-bold fs-sm text-primary"><?= e($task['title']) ?></span>
                                    <span class="badge bg-secondary-subtle text-secondary fs-xxs">Due: <?= formatDate($task['due_date']) ?></span>
                                </div>
                                <div class="text-muted fs-xs">Status: <span class="badge bg-primary-subtle text-accent"><?= e(str_replace('_', ' ', $task['status'])) ?></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Upcoming Meetings Card -->
        <div class="audit-logs-card">
            <div class="audit-card-header justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-camera-video-fill"></i>
                    </div>
                    <h5 class="header-title">Upcoming Meetings</h5>
                </div>
                <a href="<?= url('shared/meetings') ?>" class="btn btn-sm btn-ghost text-accent fw-bold fs-xs">Join</a>
            </div>
            <div class="audit-card-body p-0">
                <?php if (empty($upcomingMeetings)): ?>
                    <div class="empty-state py-4 text-center">
                        <i class="bi bi-calendar-event fs-2 text-muted"></i>
                        <p class="text-muted fs-sm mt-2 mb-0">No upcoming meetings scheduled.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($upcomingMeetings as $m): ?>
                            <div class="list-group-item bg-transparent border-color p-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold fs-sm text-primary"><?= e($m['title']) ?></span>
                                    <a href="<?= url('shared/meetings/' . $m['id'] . '/join') ?>" class="btn btn-sm btn-success py-1 px-2.5 fs-xs">Join</a>
                                </div>
                                <div class="text-muted fs-xs"><i class="bi bi-clock me-1"></i><?= formatDateTime($m['start_datetime']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/partials/fozzy_chat_popup.php'; ?>
