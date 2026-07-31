<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold">Reports & Analytics</h2>
        <p class="text-secondary mb-0 fs-sm">Export platform statistics and monitor operational performance metrics</p>
    </div>
</div>

<!-- Export Controls Card -->
<div class="card mb-4 fade-in" style="background: var(--bg-card); border: 1px solid var(--border-color);">
    <div class="card-header border-color">
        <h3 class="card-title h6 mb-0 text-accent"><i class="bi bi-download me-2"></i>Generate & Export Data</h3>
    </div>
    <div class="card-body">
        <form class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="from" class="form-label text-primary">From Date</label>
                <input type="date" class="form-control bg-input border-color text-primary" id="from" name="from" value="<?= e($monthStart) ?>">
            </div>
            <div class="col-md-4">
                <label for="to" class="form-label text-primary">To Date</label>
                <input type="date" class="form-control bg-input border-color text-primary" id="to" name="to" value="<?= e($monthEnd) ?>">
            </div>
            <div class="col-md-4">
                <div class="d-flex gap-2">
                    <button type="button" onclick="exportData('csv')" class="btn btn-outline-success flex-grow-1"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Export CSV</button>
                    <button type="button" onclick="exportData('pdf')" class="btn btn-success flex-grow-1"><i class="bi bi-file-pdf me-2"></i>Export PDF</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Stats Grid -->
<div class="row fade-in stagger-item mb-4">
    <!-- Total Shifts Filled -->
    <div class="col-md-3 mb-3">
        <div class="card h-100" style="background: var(--bg-card); border: 1px solid var(--border-color); padding: 20px;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fs-xs fw-bold uppercase">Shifts Worked</span>
                <i class="bi bi-calendar-check text-success fs-4"></i>
            </div>
            <h4 class="h2 fw-bold text-white mb-1"><?= e($totalAttendance) ?></h4>
            <span class="fs-xs text-secondary">In selected month period</span>
        </div>
    </div>
    <!-- Avg Shift Duration -->
    <div class="col-md-3 mb-3">
        <div class="card h-100" style="background: var(--bg-card); border: 1px solid var(--border-color); padding: 20px;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fs-xs fw-bold uppercase">Avg Work Hours</span>
                <i class="bi bi-hourglass-split text-primary fs-4"></i>
            </div>
            <h4 class="h2 fw-bold text-white mb-1"><?= $avgHours !== null ? round((float)$avgHours, 1) . 'h' : '—' ?></h4>
            <span class="fs-xs text-secondary">Per clocked shift</span>
        </div>
    </div>
    <!-- Late Arrival Rate -->
    <div class="col-md-3 mb-3">
        <div class="card h-100" style="background: var(--bg-card); border: 1px solid var(--border-color); padding: 20px;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fs-xs fw-bold uppercase">Late Arrival Count</span>
                <i class="bi bi-alarm text-danger fs-4"></i>
            </div>
            <h4 class="h2 fw-bold text-white mb-1"><?= e($lateCount) ?></h4>
            <span class="fs-xs text-secondary">Arrivals past grace period</span>
        </div>
    </div>
    <!-- Task Completion Rate -->
    <div class="col-md-3 mb-3">
        <div class="card h-100" style="background: var(--bg-card); border: 1px solid var(--border-color); padding: 20px;">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fs-xs fw-bold uppercase">Task Completion</span>
                <i class="bi bi-check2-circle text-accent fs-4"></i>
            </div>
            <h4 class="h2 fw-bold text-white mb-1"><?= e($taskStats['completion_rate']) ?>%</h4>
            <span class="fs-xs text-secondary"><?= e($taskStats['done']) ?> / <?= e($taskStats['total']) ?> Tasks completed</span>
        </div>
    </div>
</div>

<div class="row">
    <!-- Top Attendees -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h6 mb-0 text-accent"><i class="bi bi-trophy-fill me-2"></i>Most Active Employees</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr class="text-secondary border-color" style="border-bottom: 1px solid var(--border-color);">
                                <th class="ps-4">Employee</th>
                                <th>Days Attended</th>
                                <th class="pe-4">Avg Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($topAttendees)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-5 text-muted">No attendance logs.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($topAttendees as $att): ?>
                                    <tr class="border-color">
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= avatar($att['avatar_path'] ?? null) ?>" alt="" class="rounded-circle" style="width: 28px; height: 28px; object-fit: cover;">
                                                <span class="fw-semibold text-primary fs-sm"><?= e($att['name']) ?></span>
                                            </div>
                                        </td>
                                        <td class="text-secondary fw-medium"><?= e($att['days_attended']) ?> days</td>
                                        <td class="pe-4 fw-bold text-accent"><?= e($att['avg_hours']) ?> hrs</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Leave Statuses -->
    <div class="col-lg-6 mb-4">
        <div class="card h-100" style="background: var(--bg-card); border: 1px solid var(--border-color);">
            <div class="card-header border-color">
                <h3 class="card-title h6 mb-0 text-accent"><i class="bi bi-calendar-x-fill me-2"></i>Leave Status Summary</h3>
            </div>
            <div class="card-body">
                <div class="d-flex flex-column gap-4 justify-content-center h-100 py-3">
                    <div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-primary fw-semibold fs-sm">Approved Leaves</span>
                            <span class="text-secondary fs-sm fw-bold"><?= e($leaveStats['approved']) ?> Requests</span>
                        </div>
                        <div class="progress bg-input" style="height: 10px;">
                            <?php 
                            $appPercent = $leaveStats['total'] > 0 ? ($leaveStats['approved'] / $leaveStats['total']) * 100 : 0; 
                            ?>
                            <div class="progress-bar bg-success" style="width: <?= $appPercent ?>%;"></div>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-primary fw-semibold fs-sm">Pending Approval</span>
                            <span class="text-secondary fs-sm fw-bold"><?= e($leaveStats['pending']) ?> Requests</span>
                        </div>
                        <div class="progress bg-input" style="height: 10px;">
                            <?php 
                            $penPercent = $leaveStats['total'] > 0 ? ($leaveStats['pending'] / $leaveStats['total']) * 100 : 0; 
                            ?>
                            <div class="progress-bar bg-warning" style="width: <?= $penPercent ?>%;"></div>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-primary fw-semibold fs-sm">Rejected Requests</span>
                            <span class="text-secondary fs-sm fw-bold"><?= e($leaveStats['rejected']) ?> Requests</span>
                        </div>
                        <div class="progress bg-input" style="height: 10px;">
                            <?php 
                            $rejPercent = $leaveStats['total'] > 0 ? ($leaveStats['rejected'] / $leaveStats['total']) * 100 : 0; 
                            ?>
                            <div class="progress-bar bg-danger" style="width: <?= $rejPercent ?>%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportData(type) {
    const from = document.getElementById('from').value;
    const to = document.getElementById('to').value;
    if (!from || !to) {
        alert('Please select both From and To dates.');
        return;
    }
    
    const rolePrefix = '<?= activeRole() === "hr" ? "hr" : "admin" ?>';
    let baseUrl = '';
    if (type === 'csv') {
        baseUrl = `/${rolePrefix}/reports/export-csv`;
    } else {
        baseUrl = `/${rolePrefix}/reports/export-pdf`;
    }
    
    window.location.href = `${baseUrl}?from=${from}&to=${to}`;
}
</script>
