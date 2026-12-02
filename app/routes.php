<?php
/**
 * Application Routes
 * All routes are defined here with middleware groups.
 */

$router = \App\Core\App::getInstance()->getRouter();

// ========================================
// PUBLIC ROUTES (no auth required)
// ========================================
$router->get('/auth/login', 'AuthController@showLogin');
$router->post('/auth/login', 'AuthController@login', ['csrf', 'rate_limit']);
$router->get('/auth/logout', 'AuthController@logout');
$router->get('/auth/accept-invite/{token}', 'AuthController@showAcceptInvite');
$router->post('/auth/accept-invite/{token}', 'AuthController@acceptInvite', ['csrf', 'rate_limit']);
$router->get('/auth/forgot-password', 'AuthController@showForgotPassword');
$router->post('/auth/forgot-password', 'AuthController@forgotPassword', ['csrf', 'rate_limit']);
$router->get('/auth/reset-password/{token}', 'AuthController@showResetPassword');
$router->post('/auth/reset-password/{token}', 'AuthController@resetPassword', ['csrf', 'rate_limit']);

// Register routes
$router->get('/auth/register', 'AuthController@showRegister');
$router->post('/auth/register', 'AuthController@register', ['csrf', 'rate_limit']);

// Google OAuth routes
$router->get('/auth/google', 'GoogleAuthController@redirect');
$router->get('/auth/google/callback', 'GoogleAuthController@callback');

// Root redirect
$router->get('/', 'AuthController@showLogin');

// ========================================
// ADMIN ROUTES
// ========================================
$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'csrf', 'role:admin']], function ($router) {
    $router->get('/dashboard', 'AdminController@dashboard');

    // User management
    $router->get('/users', 'AdminController@users');
    $router->get('/users/{id}/edit', 'AdminController@editUser');
    $router->post('/users/{id}/edit', 'AdminController@updateUser');
    $router->post('/users/{id}/suspend', 'AdminController@suspendUser');
    $router->post('/users/{id}/activate', 'AdminController@activateUser');

    // HR / Role Assignment (Admin only)
    $router->get('/users/assign-hr', 'AdminController@showAssignHR');
    $router->get('/users/manage-roles', 'AdminController@manageRoles');
    $router->post('/users/{id}/toggle-role', 'AdminController@toggleRole');
    $router->post('/users/{id}/assign-hr', 'AdminController@assignHR');
    $router->post('/users/{id}/revoke-hr', 'AdminController@revokeHR');

    // Groups
    $router->get('/groups', 'AdminController@groups');
    $router->get('/groups/create', 'AdminController@createGroup');
    $router->post('/groups/create', 'AdminController@storeGroup');
    $router->get('/groups/{id}/edit', 'AdminController@editGroup');
    $router->post('/groups/{id}/edit', 'AdminController@updateGroup');
    $router->post('/groups/{id}/delete', 'AdminController@deleteGroup');
    $router->post('/groups/{id}/members', 'AdminController@updateGroupMembers');

    // Attendance
    $router->get('/attendance', 'AdminController@attendance');

    // Shifts
    $router->get('/shifts', 'AdminController@shifts');
    $router->post('/shifts/create', 'AdminController@createShift');

    // Tasks
    $router->get('/tasks', 'TaskController@index');
    $router->get('/tasks/create', 'TaskController@create');
    $router->post('/tasks/create', 'TaskController@store');
    $router->get('/tasks/{id}/edit', 'TaskController@edit');
    $router->post('/tasks/{id}/edit', 'TaskController@update');
    $router->post('/tasks/{id}/delete', 'TaskController@delete');
    $router->post('/tasks/{id}/status', 'TaskController@updateStatus');

    // Reports
    $router->get('/reports', 'ReportController@index');
    $router->get('/reports/export-csv', 'ReportController@exportCSV');
    $router->get('/reports/export-pdf', 'ReportController@exportPDF');
    $router->get('/reports/export-xlsx', 'ReportController@exportXLSX');

    // System Settings
    $router->get('/settings', 'AdminController@settings');
    $router->post('/settings', 'AdminController@updateSettings');

    // Theme & Festive Effects
    $router->get('/theme', 'AdminController@themeSettings');
    $router->post('/theme', 'AdminController@updateThemeSettings');

    // Confidential Fozzy Chat Vault
    $router->get('/fozzy', 'AdminController@fozzyLogs');
    $router->post('/fozzy/unlock', 'AdminController@unlockFozzyLogs');
    $router->post('/fozzy/lock', 'AdminController@lockFozzyLogs');
    $router->get('/fozzy/export-csv', 'AdminController@exportFozzyLogsCSV');

    // Audit Log
    $router->get('/audit-log', 'AdminController@auditLog');

    // Leave management (Admin can also approve/reject)
    $router->get('/leave-requests', 'LeaveController@adminIndex');
    $router->post('/leave-requests/{id}/approve', 'LeaveController@approve');
    $router->post('/leave-requests/{id}/reject', 'LeaveController@reject');
    $router->post('/leave-requests/{id}/review-dates', 'LeaveController@reviewDates');
});

// ========================================
// HR ROUTES
// ========================================
$router->group(['prefix' => '/hr', 'middleware' => ['auth', 'csrf', 'role:hr']], function ($router) {
    $router->get('/dashboard', 'HRController@dashboard');

    // Employee management
    $router->get('/employees', 'HRController@employees');
    $router->get('/employees/invite', 'HRController@showInvite');
    $router->post('/employees/invite', 'HRController@sendInvite');
    $router->get('/employees/{id}/edit', 'HRController@editEmployee');
    $router->post('/employees/{id}/edit', 'HRController@updateEmployee');
    $router->post('/employees/{id}/suspend', 'HRController@suspendEmployee');
    $router->post('/employees/{id}/activate', 'HRController@activateEmployee');
    $router->post('/employees/{id}/delete', 'HRController@deleteEmployee');

    // Groups
    $router->get('/groups', 'HRController@groups');
    $router->get('/groups/create', 'HRController@createGroup');
    $router->post('/groups/create', 'HRController@storeGroup');
    $router->get('/groups/{id}/edit', 'HRController@editGroup');
    $router->post('/groups/{id}/edit', 'HRController@updateGroup');
    $router->post('/groups/{id}/members', 'HRController@updateGroupMembers');

    // Attendance
    $router->get('/attendance', 'HRController@attendance');

    // Shift schedules
    $router->get('/shifts', 'HRController@shifts');
    $router->post('/shifts/create', 'HRController@createShift');

    // Leave management & allocations
    $router->get('/leave-requests', 'LeaveController@hrIndex');
    $router->post('/leave-requests/{id}/approve', 'LeaveController@approve');
    $router->post('/leave-requests/{id}/reject', 'LeaveController@reject');
    $router->post('/leave-requests/{id}/review-dates', 'LeaveController@reviewDates');
    $router->post('/leave-allocations/general', 'LeaveController@setGeneralAllocation');
    $router->post('/leave-allocations/specific', 'LeaveController@setSpecificAllocation');
    $router->post('/leave-allocations/{id}/delete', 'LeaveController@deleteSpecificAllocation');

    // Reports & Analytics
    $router->get('/reports', 'ReportController@index');
    $router->get('/reports/export-csv', 'ReportController@exportCSV');
    $router->get('/reports/export-pdf', 'ReportController@exportPDF');
    $router->get('/reports/export-xlsx', 'ReportController@exportXLSX');
});

// ========================================
// ACCOUNTANT ROUTES
// ========================================
$router->group(['prefix' => '/accountant', 'middleware' => ['auth', 'csrf', 'role:accountant']], function ($router) {
    $router->get('/dashboard', 'AccountantController@dashboard');

    // Projects
    $router->get('/projects', 'AccountantController@projects');
    $router->post('/projects/store', 'AccountantController@storeProject');
    $router->get('/projects/{id}', 'AccountantController@showProject');
    $router->get('/projects/{id}/edit', 'AccountantController@editProject');
    $router->post('/projects/{id}/update', 'AccountantController@updateProject');
    $router->post('/projects/{id}/delete', 'AccountantController@deleteProject');

    // Financial Ledger
    $router->get('/ledger', 'AccountantController@ledger');
    $router->post('/ledger/store', 'AccountantController@storeRecord');
    $router->post('/ledger/{id}/update', 'AccountantController@updateRecord');
    $router->post('/ledger/{id}/delete', 'AccountantController@deleteRecord');

    // Salary Management
    $router->get('/salaries', 'AccountantController@salaries');
    $router->post('/salaries/generate-slip', 'AccountantController@generateSalarySlip');
    $router->get('/salaries/slip/{id}/preview', 'AccountantController@previewSalarySlip');
    $router->get('/salaries/slip/{id}/pdf', 'AccountantController@downloadSalarySlipPDF');

    // Financial Reports
    $router->get('/reports', 'AccountantController@reports');
    $router->get('/reports/export-csv', 'AccountantController@exportReportCSV');
    $router->get('/reports/export-pdf', 'AccountantController@exportReportPDF');

    // Industry-Standard Financial Statements (P&L, Balance Sheet, Cash Flow)
    $router->get('/statements', 'FinancialStatementController@index');
    $router->post('/statements/store', 'FinancialStatementController@storeStatement');
    $router->post('/statements/items/store', 'FinancialStatementController@storeItem');
    $router->post('/statements/items/{id}/update', 'FinancialStatementController@updateItem');
    $router->post('/statements/items/{id}/delete', 'FinancialStatementController@deleteItem');
    $router->post('/statements/{id}/delete', 'FinancialStatementController@deleteStatement');
    $router->get('/statements/export-xlsx', 'FinancialStatementController@exportXLSX');
    $router->get('/statements/export-pdf', 'FinancialStatementController@exportPDF');

    // Client Invoices
    $router->get('/invoices', 'ClientInvoiceController@index');
    $router->post('/invoices/store', 'ClientInvoiceController@store');
    $router->get('/invoices/{id}/preview', 'ClientInvoiceController@preview');
    $router->get('/invoices/{id}/pdf', 'ClientInvoiceController@downloadPdf');
    $router->post('/invoices/{id}/update', 'ClientInvoiceController@update');
    $router->post('/invoices/{id}/delete', 'ClientInvoiceController@delete');
});

// ========================================
// EMPLOYEE ROUTES
// ========================================
$router->group(['prefix' => '/employee', 'middleware' => ['auth', 'csrf', 'role:employee']], function ($router) {
    $router->get('/dashboard', 'EmployeeController@dashboard');

    // Clock in/out
    $router->get('/shift', 'EmployeeController@shiftClock');
    $router->post('/shift/clock-in', 'EmployeeController@clockIn');
    $router->post('/shift/clock-out', 'EmployeeController@clockOut');
    $router->post('/shift/break-start', 'EmployeeController@breakStart');
    $router->post('/shift/break-end', 'EmployeeController@breakEnd');
    $router->get('/shift/history', 'EmployeeController@shiftHistory');

    // My group
    $router->get('/my-group', 'EmployeeController@myGroup');

    // Leave requests
    $router->get('/leave', 'LeaveController@myIndex');
    $router->get('/leave/create', 'LeaveController@create');
    $router->post('/leave/create', 'LeaveController@store');
    $router->post('/leave/{id}/cancel', 'LeaveController@cancel');

    // My tasks
    $router->get('/tasks', 'EmployeeController@myTasks');
});

// ========================================
// PROJECT MANAGER / GROUP MANAGER ROUTES
// ========================================
$router->group(['prefix' => '/project-manager', 'middleware' => ['auth', 'csrf']], function ($router) {
    $router->get('/', 'ProjectManagerController@dashboard');
    $router->get('/members', 'ProjectManagerController@members');
    $router->post('/members/add', 'ProjectManagerController@addMember');
    $router->post('/members/{userId}/update-position', 'ProjectManagerController@updateMemberPosition');
    $router->post('/members/{userId}/remove/{groupId}', 'ProjectManagerController@removeMember');

    $router->get('/tasks', 'ProjectManagerController@tasks');
    $router->post('/tasks/store', 'ProjectManagerController@storeTask');

    $router->get('/projects', 'ProjectManagerController@projects');
    $router->post('/projects/store', 'ProjectManagerController@storeProject');
    $router->get('/projects/{id}', 'ProjectManagerController@showProject');

    $router->post('/projects/{projectId}/phases/store', 'ProjectManagerController@storePhase');
    $router->post('/phases/{phaseId}/update', 'ProjectManagerController@updatePhase');
    $router->post('/phases/{phaseId}/delete', 'ProjectManagerController@deletePhase');
});

// ========================================
// SHARED ROUTES (any authenticated user)
// ========================================
$router->group(['prefix' => '/shared', 'middleware' => ['auth', 'csrf']], function ($router) {
    // Profile
    $router->get('/profile', 'ProfileController@show');
    $router->get('/profile/edit', 'ProfileController@edit');
    $router->post('/profile/edit', 'ProfileController@update');
    $router->post('/profile/change-password', 'ProfileController@changePassword');

    // Group Messages routes moved outside this prefix
    $router->post('/profile/upload-avatar', 'ProfileController@uploadAvatar');
    $router->post('/profile/switch-role', 'ProfileController@switchRole');

    // Calendar
    $router->get('/calendar', 'CalendarController@show');
    $router->get('/calendar/attachment/{id}', 'CalendarController@serveAttachment');

    // Meetings
    $router->get('/meetings', 'MeetingController@index');
    $router->get('/meetings/create', 'MeetingController@create');
    $router->post('/meetings/create', 'MeetingController@store');
    $router->get('/meetings/{id}/join', 'MeetingController@join');
    $router->post('/meetings/{id}/cancel', 'MeetingController@cancel');

    // Notices
    $router->get('/notices', 'NoticeController@index');
    $router->get('/notices/create', 'NoticeController@create');
    $router->post('/notices/create', 'NoticeController@store');
    $router->get('/notices/{id}', 'NoticeController@show');

    // Notifications
    $router->get('/notifications', 'NotificationController@index');
    $router->post('/notifications/{id}/read', 'NotificationController@markRead');
    $router->post('/notifications/mark-all-read', 'NotificationController@markAllRead');
});

// ========================================
// GROUP DISCUSSIONS (any authenticated user)
// ========================================
$router->group(['prefix' => '/groups', 'middleware' => ['auth', 'csrf']], function ($router) {
    $router->get('/{groupId}/messages', 'MessageController@groupMessages');
    $router->post('/messages/send', 'MessageController@sendMessage');
});

// ========================================
// API ROUTES (JSON endpoints for AJAX)
// ========================================
$router->group(['prefix' => '/api', 'middleware' => ['auth']], function ($router) {
    // Calendar events feed & Google Calendar-grade CRUD/scheduling APIs
    $router->get('/calendar/events', 'CalendarController@events');
    $router->post('/calendar/events/create', 'CalendarController@storeEvent');
    $router->post('/calendar/tasks/create', 'CalendarController@storeTask');
    $router->post('/calendar/events/reschedule', 'CalendarController@rescheduleEvent');
    $router->post('/calendar/events/{id}/update', 'CalendarController@updateEvent');
    $router->post('/calendar/events/{id}/delete', 'CalendarController@deleteEvent');
    $router->post('/calendar/events/{id}/rsvp', 'CalendarController@rsvpEvent');
    $router->get('/calendar/availability', 'CalendarController@checkAvailability');
    $router->post('/calendar/preferences', 'CalendarController@savePreferences');
    $router->get('/calendar/permissions', 'CalendarController@permissions');
    $router->post('/calendar/permissions', 'CalendarController@permissions');
    $router->get('/calendar/reminders/poll', 'CalendarController@pollReminders');

    // Notifications
    $router->get('/notifications/unread-count', 'NotificationController@unreadCount');
    $router->get('/notifications/recent', 'NotificationController@recent');

    // Notice read receipt
    $router->post('/notices/{id}/mark-read', 'NoticeController@markRead');

    // Meeting tracking
    $router->post('/meetings/{id}/track-join', 'MeetingController@trackJoin');
    $router->post('/meetings/{id}/track-leave', 'MeetingController@trackLeave');

    // Task status update (Kanban drag)
    $router->post('/tasks/{id}/status', 'TaskController@updateStatus');

    // Fozzy AI Chatbot (HR Portal Assistant)
    $router->post('/fozzy/chat', 'FozzyController@chat');
});

// Serve avatars cleanly (both public /media/avatar and legacy /storage/uploads routes)
$router->get('/media/avatar/{filename}', 'FileController@serveAvatar');
$router->get('/storage/uploads/avatars/{filename}', 'FileController@serveAvatar');
$router->get('/storage/uploads/{filename}', 'FileController@serveAvatar');

