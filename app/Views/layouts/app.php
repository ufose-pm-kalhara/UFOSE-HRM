<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="UFOSE HRM — Employee Shift & User Management Platform">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= e($title ?? 'Dashboard') ?> — UFOSE HRM</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?= asset('img/ufavicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= asset('img/ufavicon.png') ?>">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
    <?php $isHrPortal = (activeRole() === 'hr'); ?>
    <link href="<?= asset('css/hr-portal.css') ?>?v=<?= @filemtime(dirname(__DIR__, 3) . '/assets/css/hr-portal.css') ?: '2' ?>" rel="stylesheet">
</head>

<body class="hr-portal-ui">
    <?php include dirname(__DIR__) . '/partials/splash_intro.php'; ?>
    <div class="app-wrapper">

        <!-- Sidebar Overlay (mobile) -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-brand">
                <img src="<?= asset('img/ufose logo.png') ?>" alt="UFOSE Logo" class="brand-logo-img">
            </div>

            <?php
            $availableRoles = userRoles();
            $currentActiveRole = activeRole();
            
            if (in_array('hr', $availableRoles, true) || in_array('accountant', $availableRoles, true)) {
                $availableRoles = array_values(array_filter($availableRoles, fn($r) => $r !== 'employee'));
            }
            ?>

            <?php if (count($availableRoles) > 1): ?>
                <div class="px-3 mb-3 role-switcher-wrapper">
                    <div class="role-switcher-card p-2 rounded-3"
                        style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.08);">
                        <div class="d-flex align-items-center justify-content-between mb-1 px-1">
                            <span class="text-uppercase fs-xs fw-bold"
                                style="letter-spacing: 0.8px; color: rgba(255, 255, 255, 0.45);">Active Role</span>
                            <span
                                class="badge bg-success-subtle text-success fs-xs fw-semibold px-2 py-0.5 rounded-pill text-uppercase"
                                style="font-size: 10px; border: 1px solid rgba(0,230,118,0.2);"><?= e($currentActiveRole) ?></span>
                        </div>
                        <form action="<?= url('shared/profile/switch-role') ?>" method="POST" id="roleSwitcherForm">
                            <?= csrf_field() ?>
                            <input type="hidden" name="role" id="roleSwitcherTarget" value="<?= e($currentActiveRole) ?>">
                            <div class="dropdown w-100">
                                <button type="button"
                                    class="btn btn-sm w-100 d-flex align-items-center justify-content-between text-white fw-semibold rounded-2 px-2.5 py-1.5"
                                    data-bs-toggle="dropdown" aria-expanded="false"
                                    style="background: rgba(0, 230, 118, 0.12); border: 1px solid rgba(0, 230, 118, 0.25); font-size: 12.5px;">
                                    <span class="d-flex align-items-center gap-2">
                                        <i class="bi bi-shield-check text-success"></i>
                                        <span>View as <?= ucfirst($currentActiveRole) ?></span>
                                    </span>
                                    <i class="bi bi-chevron-down fs-xs text-muted"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-dark w-100 shadow-lg border-0 mt-1 p-1 rounded-3"
                                    style="background: #0d1510; border: 1px solid rgba(0,230,118,0.15) !important; z-index: 1080;">
                                    <?php foreach ($availableRoles as $r): ?>
                                        <li>
                                            <button type="button"
                                                onclick="const f = document.getElementById('roleSwitcherForm'); document.getElementById('roleSwitcherTarget').value = '<?= e($r) ?>'; f.submit();"
                                                class="dropdown-item d-flex align-items-center justify-content-between rounded-2 px-2.5 py-1.5 <?= $r === $currentActiveRole ? 'active fw-bold text-success' : 'text-light' ?>"
                                                style="font-size: 12.5px; color: #e0e7e1 !important;">
                                                <span class="d-flex align-items-center gap-2">
                                                    <i
                                                        class="bi bi-person-badge <?= $r === $currentActiveRole ? 'text-success' : 'text-muted' ?>"></i>
                                                    <span style="color: #ffffff !important;"><?= ucfirst($r) ?></span>
                                                </span>
                                                <?php if ($r === $currentActiveRole): ?>
                                                    <i class="bi bi-check2 text-success"></i>
                                                <?php endif; ?>
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <nav class="sidebar-nav">
                <?php
                $role = $currentActiveRole;
                $currentPage = $page ?? '';
                
                $isPM = false;
                if (auth()) {
                    $dbInst = \App\Core\Database::getInstance();
                    $isPM = (int) $dbInst->fetchColumn("SELECT COUNT(*) FROM `groups` WHERE manager_id = ?", [auth()['id']]) > 0;
                }
                ?>

                <?php if ($role === 'admin'): ?>
                    <!-- Admin Navigation -->
                    <div class="nav-section-label">Main</div>
                    <div class="nav-item">
                        <a href="<?= url('admin/dashboard') ?>"
                            class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>

                    <div class="nav-section-label">Management</div>
                    <div class="nav-item">
                        <a href="<?= url('admin/users') ?>"
                            class="nav-link <?= $currentPage === 'users' ? 'active' : '' ?>">
                            <i class="bi bi-people-fill"></i>
                            <span>Users</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('admin/groups') ?>"
                            class="nav-link <?= $currentPage === 'groups' ? 'active' : '' ?>">
                            <i class="bi bi-diagram-3-fill"></i>
                            <span>Groups / Teams</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('admin/users/manage-roles') ?>"
                            class="nav-link <?= in_array($currentPage, ['assign_hr', 'manage_roles'], true) ? 'active' : '' ?>">
                            <i class="bi bi-person-badge-fill"></i>
                            <span>Manage User Roles</span>
                        </a>
                    </div>

                    <div class="nav-section-label">Operations</div>
                    <div class="nav-item">
                        <a href="<?= url('admin/attendance') ?>"
                            class="nav-link <?= $currentPage === 'attendance' ? 'active' : '' ?>">
                            <i class="bi bi-clock-history"></i>
                            <span>Attendance</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('admin/shifts') ?>"
                            class="nav-link <?= $currentPage === 'shifts' ? 'active' : '' ?>">
                            <i class="bi bi-calendar2-week-fill"></i>
                            <span>Shift Schedules</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('admin/leave-requests') ?>"
                            class="nav-link <?= $currentPage === 'leave' ? 'active' : '' ?>">
                            <i class="bi bi-calendar-x-fill"></i>
                            <span>Leave Requests</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('admin/tasks') ?>"
                            class="nav-link <?= $currentPage === 'tasks' ? 'active' : '' ?>">
                            <i class="bi bi-kanban-fill"></i>
                            <span>Tasks</span>
                        </a>
                    </div>

                    <div class="nav-section-label">Tools</div>
                    <div class="nav-item">
                        <a href="<?= url('shared/calendar') ?>"
                            class="nav-link <?= $currentPage === 'calendar' ? 'active' : '' ?>">
                            <i class="bi bi-calendar3"></i>
                            <span>Calendar</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('shared/meetings') ?>"
                            class="nav-link <?= $currentPage === 'meetings' ? 'active' : '' ?>">
                            <i class="bi bi-camera-video-fill"></i>
                            <span>Meetings</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('shared/notices') ?>"
                            class="nav-link <?= $currentPage === 'notices' ? 'active' : '' ?>">
                            <i class="bi bi-megaphone-fill"></i>
                            <span>Notices</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('admin/reports') ?>"
                            class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
                            <i class="bi bi-graph-up-arrow"></i>
                            <span>Reports</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('admin/fozzy') ?>"
                            class="nav-link <?= $currentPage === 'fozzy' ? 'active' : '' ?>">
                            <i class="bi bi-robot"></i>
                            <span>Fozzy</span>
                        </a>
                    </div>

                    <div class="nav-section-label">System</div>
                    <div class="nav-item">
                        <a href="<?= url('admin/audit-log') ?>"
                            class="nav-link <?= $currentPage === 'audit' ? 'active' : '' ?>">
                            <i class="bi bi-shield-lock-fill"></i>
                            <span>Audit Log</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('admin/theme') ?>"
                            class="nav-link <?= $currentPage === 'theme' ? 'active' : '' ?>">
                            <i class="bi bi-snow2"></i>
                            <span>Theme</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('admin/settings') ?>"
                            class="nav-link <?= $currentPage === 'settings' ? 'active' : '' ?>">
                            <i class="bi bi-gear-fill"></i>
                            <span>Settings</span>
                        </a>
                    </div>

                <?php elseif ($role === 'accountant'): ?>
                    <!-- Accountant Navigation -->
                    <div class="nav-section-label">Main</div>
                    <div class="nav-item">
                        <a href="<?= url('accountant/dashboard') ?>"
                            class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>

                    <div class="nav-section-label">Accounting</div>
                    <div class="nav-item">
                        <a href="<?= url('accountant/projects') ?>"
                            class="nav-link <?= $currentPage === 'projects' ? 'active' : '' ?>">
                            <i class="bi bi-folder-check"></i>
                            <span>Projects & Budgets</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('accountant/ledger') ?>"
                            class="nav-link <?= $currentPage === 'ledger' ? 'active' : '' ?>">
                            <i class="bi bi-journal-check"></i>
                            <span>Financial Accounting</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('accountant/salaries') ?>"
                            class="nav-link <?= $currentPage === 'salaries' ? 'active' : '' ?>">
                            <i class="bi bi-cash-coin"></i>
                            <span>Salary Management</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('accountant/reports') ?>"
                            class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
                            <i class="bi bi-bar-chart-line"></i>
                            <span>Financial Reports</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('accountant/statements') ?>"
                            class="nav-link <?= $currentPage === 'statements' ? 'active' : '' ?>">
                            <i class="bi bi-file-earmark-spreadsheet"></i>
                            <span>Financial Statements</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('accountant/invoices') ?>"
                            class="nav-link <?= $currentPage === 'invoices' ? 'active' : '' ?>">
                            <i class="bi bi-receipt"></i>
                            <span>Client Invoices</span>
                        </a>
                    </div>

                    <div class="nav-section-label">My Work</div>
                    <div class="nav-item">
                        <a href="<?= url('employee/shift') ?>"
                            class="nav-link <?= $currentPage === 'shift' ? 'active' : '' ?>">
                            <i class="bi bi-stopwatch-fill"></i>
                            <span>Work Tracker</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/shift/history') ?>"
                            class="nav-link <?= $currentPage === 'history' ? 'active' : '' ?>">
                            <i class="bi bi-clock-history"></i>
                            <span>Shift History</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/leave') ?>"
                            class="nav-link <?= $currentPage === 'leave' ? 'active' : '' ?>">
                            <i class="bi bi-calendar-x"></i>
                            <span>Leave Requests</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/tasks') ?>"
                            class="nav-link <?= $currentPage === 'tasks' ? 'active' : '' ?>">
                            <i class="bi bi-check2-square"></i>
                            <span>My Tasks</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/my-group') ?>"
                            class="nav-link <?= $currentPage === 'mygroup' ? 'active' : '' ?>">
                            <i class="bi bi-people"></i>
                            <span>My Group</span>
                        </a>
                    </div>

                    <?php if ($isPM): ?>
                        <div class="nav-section-label text-success font-monospace">Project Manager Hub</div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager') ?>"
                                class="nav-link <?= $currentPage === 'pm_hub' ? 'active' : '' ?>">
                                <i class="bi bi-briefcase-fill text-success"></i>
                                <span>PM Overview</span>
                            </a>
                        </div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager/members') ?>"
                                class="nav-link <?= $currentPage === 'pm_members' ? 'active' : '' ?>">
                                <i class="bi bi-person-workspace text-success"></i>
                                <span>Group Members</span>
                            </a>
                        </div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager/tasks') ?>"
                                class="nav-link <?= $currentPage === 'pm_tasks' ? 'active' : '' ?>">
                                <i class="bi bi-list-task text-success"></i>
                                <span>Assign Tasks</span>
                            </a>
                        </div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager/projects') ?>"
                                class="nav-link <?= $currentPage === 'pm_projects' ? 'active' : '' ?>">
                                <i class="bi bi-diagram-3-fill text-success"></i>
                                <span>Development Phases</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="nav-section-label">Tools</div>
                    <div class="nav-item">
                        <a href="<?= url('shared/calendar') ?>"
                            class="nav-link <?= $currentPage === 'calendar' ? 'active' : '' ?>">
                            <i class="bi bi-calendar3"></i>
                            <span>Calendar</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('shared/meetings') ?>"
                            class="nav-link <?= $currentPage === 'meetings' ? 'active' : '' ?>">
                            <i class="bi bi-camera-video-fill"></i>
                            <span>Meetings</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('shared/notices') ?>"
                            class="nav-link <?= $currentPage === 'notices' ? 'active' : '' ?>">
                            <i class="bi bi-megaphone-fill"></i>
                            <span>Notices</span>
                        </a>
                    </div>

                <?php elseif ($role === 'hr'): ?>
                    <!-- HR Navigation -->
                    <div class="nav-section-label">Main</div>
                    <div class="nav-item">
                        <a href="<?= url('hr/dashboard') ?>"
                            class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>

                    <div class="nav-section-label">People</div>
                    <div class="nav-item">
                        <a href="<?= url('hr/employees') ?>"
                            class="nav-link <?= $currentPage === 'employees' ? 'active' : '' ?>">
                            <i class="bi bi-people-fill"></i>
                            <span>Employees</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('hr/groups') ?>" class="nav-link <?= $currentPage === 'groups' ? 'active' : '' ?>">
                            <i class="bi bi-diagram-3-fill"></i>
                            <span>Groups / Teams</span>
                        </a>
                    </div>

                    <div class="nav-section-label">Operations</div>
                    <div class="nav-item">
                        <a href="<?= url('hr/attendance') ?>"
                            class="nav-link <?= $currentPage === 'attendance' ? 'active' : '' ?>">
                            <i class="bi bi-clock-history"></i>
                            <span>Attendance</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('hr/shifts') ?>" class="nav-link <?= $currentPage === 'shifts' ? 'active' : '' ?>">
                            <i class="bi bi-calendar2-week-fill"></i>
                            <span>Shift Schedules</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('hr/leave-requests') ?>"
                            class="nav-link <?= $currentPage === 'leave' ? 'active' : '' ?>">
                            <i class="bi bi-calendar-x-fill"></i>
                            <span>Leave Requests</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('hr/reports') ?>"
                            class="nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
                            <i class="bi bi-graph-up-arrow"></i>
                            <span>Reports & Analytics</span>
                        </a>
                    </div>

                    <div class="nav-section-label">My Work</div>
                    <div class="nav-item">
                        <a href="<?= url('employee/shift') ?>"
                            class="nav-link <?= $currentPage === 'shift' ? 'active' : '' ?>">
                            <i class="bi bi-stopwatch-fill"></i>
                            <span>Work Tracker</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/shift/history') ?>"
                            class="nav-link <?= $currentPage === 'history' ? 'active' : '' ?>">
                            <i class="bi bi-clock-history"></i>
                            <span>Shift History</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/leave') ?>"
                            class="nav-link <?= $currentPage === 'leave' ? 'active' : '' ?>">
                            <i class="bi bi-calendar-x"></i>
                            <span>Leave Requests</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/tasks') ?>"
                            class="nav-link <?= $currentPage === 'tasks' ? 'active' : '' ?>">
                            <i class="bi bi-check2-square"></i>
                            <span>My Tasks</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/my-group') ?>"
                            class="nav-link <?= $currentPage === 'mygroup' ? 'active' : '' ?>">
                            <i class="bi bi-people"></i>
                            <span>My Group</span>
                        </a>
                    </div>

                    <?php if ($isPM): ?>
                        <div class="nav-section-label text-success font-monospace">Project Manager Hub</div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager') ?>"
                                class="nav-link <?= $currentPage === 'pm_hub' ? 'active' : '' ?>">
                                <i class="bi bi-briefcase-fill text-success"></i>
                                <span>PM Overview</span>
                            </a>
                        </div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager/members') ?>"
                                class="nav-link <?= $currentPage === 'pm_members' ? 'active' : '' ?>">
                                <i class="bi bi-person-workspace text-success"></i>
                                <span>Group Members</span>
                            </a>
                        </div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager/tasks') ?>"
                                class="nav-link <?= $currentPage === 'pm_tasks' ? 'active' : '' ?>">
                                <i class="bi bi-list-task text-success"></i>
                                <span>Assign Tasks</span>
                            </a>
                        </div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager/projects') ?>"
                                class="nav-link <?= $currentPage === 'pm_projects' ? 'active' : '' ?>">
                                <i class="bi bi-diagram-3-fill text-success"></i>
                                <span>Development Phases</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="nav-section-label">Tools</div>
                    <div class="nav-item">
                        <a href="<?= url('shared/calendar') ?>"
                            class="nav-link <?= $currentPage === 'calendar' ? 'active' : '' ?>">
                            <i class="bi bi-calendar3"></i>
                            <span>Calendar</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('shared/meetings') ?>"
                            class="nav-link <?= $currentPage === 'meetings' ? 'active' : '' ?>">
                            <i class="bi bi-camera-video-fill"></i>
                            <span>Meetings</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('shared/notices') ?>"
                            class="nav-link <?= $currentPage === 'notices' ? 'active' : '' ?>">
                            <i class="bi bi-megaphone-fill"></i>
                            <span>Notices</span>
                        </a>
                    </div>

                <?php else: ?>
                    <!-- Employee Navigation -->
                    <div class="nav-section-label">Main</div>
                    <div class="nav-item">
                        <a href="<?= url('employee/dashboard') ?>"
                            class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>

                    <div class="nav-section-label">My Work</div>
                    <div class="nav-item">
                        <a href="<?= url('employee/shift') ?>"
                            class="nav-link <?= $currentPage === 'shift' ? 'active' : '' ?>">
                            <i class="bi bi-stopwatch-fill"></i>
                            <span>Work Tracker</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/shift/history') ?>"
                            class="nav-link <?= $currentPage === 'history' ? 'active' : '' ?>">
                            <i class="bi bi-clock-history"></i>
                            <span>Shift History</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/leave') ?>"
                            class="nav-link <?= $currentPage === 'leave' ? 'active' : '' ?>">
                            <i class="bi bi-calendar-x"></i>
                            <span>Leave Requests</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/tasks') ?>"
                            class="nav-link <?= $currentPage === 'tasks' ? 'active' : '' ?>">
                            <i class="bi bi-check2-square"></i>
                            <span>My Tasks</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('employee/my-group') ?>"
                            class="nav-link <?= $currentPage === 'mygroup' ? 'active' : '' ?>">
                            <i class="bi bi-people"></i>
                            <span>My Group</span>
                        </a>
                    </div>

                    <?php if ($isPM): ?>
                        <div class="nav-section-label text-success font-monospace">Project Manager Hub</div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager') ?>"
                                class="nav-link <?= $currentPage === 'pm_hub' ? 'active' : '' ?>">
                                <i class="bi bi-briefcase-fill text-success"></i>
                                <span>PM Overview</span>
                            </a>
                        </div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager/members') ?>"
                                class="nav-link <?= $currentPage === 'pm_members' ? 'active' : '' ?>">
                                <i class="bi bi-person-workspace text-success"></i>
                                <span>Group Members</span>
                            </a>
                        </div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager/tasks') ?>"
                                class="nav-link <?= $currentPage === 'pm_tasks' ? 'active' : '' ?>">
                                <i class="bi bi-list-task text-success"></i>
                                <span>Assign Tasks</span>
                            </a>
                        </div>
                        <div class="nav-item">
                            <a href="<?= url('project-manager/projects') ?>"
                                class="nav-link <?= $currentPage === 'pm_projects' ? 'active' : '' ?>">
                                <i class="bi bi-diagram-3-fill text-success"></i>
                                <span>Development Phases</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="nav-section-label">Tools</div>
                    <div class="nav-item">
                        <a href="<?= url('shared/calendar') ?>"
                            class="nav-link <?= $currentPage === 'calendar' ? 'active' : '' ?>">
                            <i class="bi bi-calendar3"></i>
                            <span>Calendar</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('shared/meetings') ?>"
                            class="nav-link <?= $currentPage === 'meetings' ? 'active' : '' ?>">
                            <i class="bi bi-camera-video-fill"></i>
                            <span>Meetings</span>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="<?= url('shared/notices') ?>"
                            class="nav-link <?= $currentPage === 'notices' ? 'active' : '' ?>">
                            <i class="bi bi-megaphone-fill"></i>
                            <span>Notices</span>
                        </a>
                    </div>
                <?php endif; ?>
            </nav>

            <!-- Sidebar User Info -->
            <div class="sidebar-user">
                <div class="avatar-badge-wrapper">
                    <img src="<?= avatar(auth()['avatar_path'] ?? null) ?>" alt="Avatar" class="sidebar-user-avatar">
                </div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name"><?= e(auth()['name'] ?? 'System Administrator') ?></div>
                    <div class="sidebar-user-role d-flex gap-1 flex-wrap mt-1">
                        <?php foreach (userRoles() as $r): ?>
                            <span
                                class="badge bg-<?= $r === activeRole() ? 'success' : 'secondary' ?> fs-xs text-uppercase"><?= e($r) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <a href="<?= url('auth/logout') ?>" class="sidebar-logout-btn" title="Logout">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Navbar -->
            <header class="top-navbar">
                <div class="top-navbar-left">
                    <button class="sidebar-toggle" onclick="toggleSidebar()" aria-label="Toggle sidebar">
                        <i class="bi bi-list"></i>
                    </button>
                    <?php if ($isHrPortal): ?>
                        <form action="<?= url('hr/employees') ?>" method="GET" class="hr-topbar-search" onsubmit="return handleHrGlobalSearch(event)">
                            <i class="bi bi-search"></i>
                            <input type="text" id="hrGlobalSearchInput" name="q" placeholder="Search employees, departments..." autocomplete="off">
                        </form>
                    <?php else: ?>
                        <form action="javascript:void(0)" class="hr-topbar-search" onsubmit="return false;">
                            <i class="bi bi-search"></i>
                            <input type="text" id="hrGlobalSearchInput" placeholder="Filter records on this page..." autocomplete="off">
                        </form>
                    <?php endif; ?>
                    <?php if (($currentPage ?? '') !== 'dashboard'): ?>
                        <h1 class="page-title d-none d-md-block ms-2"><?= e($title ?? 'Dashboard') ?></h1>
                    <?php endif; ?>
                </div>
                <div class="top-navbar-right">
                    <!-- Notification Bell -->
                    <div class="dropdown">
                        <button class="notification-bell" data-bs-toggle="dropdown" aria-label="Notifications">
                            <i class="bi bi-bell-fill"></i>
                            <span class="notification-count" id="notifCount" style="display:none;">0</span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end mobile-notif-drawer"
                            style="width:375px; max-width:92vw; max-height:460px; overflow-y:auto;">
                            <div class="px-3 py-2 d-flex justify-content-between align-items-center mobile-notif-drawer-head">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold fs-sm text-dark">Notifications</span>
                                    <span class="badge bg-success-subtle text-success rounded-pill" style="font-size:10px;">Live</span>
                                </div>
                                <a href="<?= url('shared/notifications') ?>" class="fs-xs fw-bold text-success text-decoration-none">Open Inbox</a>
                            </div>
                            <div id="notifList" class="p-2 d-flex flex-column gap-2">
                                <div class="text-center py-4 text-muted fs-sm">No new notifications</div>
                            </div>
                        </div>
                    </div>

                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <button class="user-dropdown-toggle" data-bs-toggle="dropdown">
                            <span class="avatar-badge-wrapper">
                                <img src="<?= avatar(auth()['avatar_path'] ?? null) ?>" alt="Avatar">
                            </span>
                            <span
                                class="d-none d-sm-inline fw-semibold fs-sm ms-1"><?= e(auth()['name'] ?? 'System Administrator') ?></span>
                            <i class="bi bi-chevron-down fs-xs text-muted ms-1"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end">
                            <a href="<?= url('shared/profile') ?>" class="dropdown-item">
                                <i class="bi bi-person"></i> My Profile
                            </a>
                            <a href="<?= url('shared/profile/edit') ?>" class="dropdown-item">
                                <i class="bi bi-pencil-square"></i> Edit Profile
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="<?= url('auth/logout') ?>" class="dropdown-item text-danger">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <main class="content-area fade-in">
                <?php include dirname(__DIR__) . '/partials/flash_messages.php'; ?>
                <?= $__content ?>
            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- App JS -->
    <script src="<?= asset('js/app.js') ?>?v=<?= @filemtime(dirname(__DIR__, 3) . '/assets/js/app.js') ?: '1' ?>"></script>
    <?php include dirname(__DIR__) . '/partials/theme_effects.php'; ?>
</body>

</html>