<?php
$rolePrefix = activeRole() === 'hr' ? 'hr' : 'admin';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Reports &amp; Workforce Analytics</h2>
        <p class="text-secondary mb-0 fs-sm">Exact worked-hours tracking, performance metrics, leave analytics &amp; graphical XLSX / PDF / CSV exports</p>
    </div>
    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-calendar-range me-1"></i> <?= formatDate($monthStart) ?> – <?= formatDate($monthEnd) ?>
    </span>
</div>

<!-- Filter & Multi-Format Export Command Bar -->
<div class="hr-glass-card mb-4 fade-in">
    <div class="hr-glass-card-header">
        <div class="hr-glass-card-title">
            <span class="hr-title-icon"><i class="bi bi-file-earmark-bar-graph"></i></span>
            <span>Report Period &amp; Document Export</span>
        </div>
        <span class="fs-xs text-muted fw-semibold">Excel (.xlsx), Graphical PDF &amp; UTF-8 CSV</span>
    </div>
    <div class="p-3 p-md-4">
        <form action="<?= url("{$rolePrefix}/reports") ?>" method="GET" class="row g-3 align-items-end">
            <div class="col-md-2 col-6">
                <label for="from" class="form-label fs-xs fw-bold text-uppercase text-secondary">From Date</label>
                <input type="date" class="form-control" id="from" name="from" value="<?= e($monthStart) ?>" required>
            </div>
            <div class="col-md-2 col-6">
                <label for="to" class="form-label fs-xs fw-bold text-uppercase text-secondary">To Date</label>
                <input type="date" class="form-control" id="to" name="to" value="<?= e($monthEnd) ?>" required>
            </div>
            <div class="col-md-3">
                <label for="reportTypeSelect" class="form-label fs-xs fw-bold text-uppercase text-secondary">Document Scope</label>
                <select id="reportTypeSelect" class="form-select">
                    <option value="comprehensive" selected>Comprehensive (Attendance + Leave)</option>
                    <option value="attendance">Attendance &amp; Working Hours Only</option>
                    <option value="leave">Leave Applications &amp; Balances Only</option>
                </select>
            </div>
            <div class="col-md-5">
                <div class="d-flex flex-wrap gap-2 justify-content-md-end">
                    <button type="submit" class="btn btn-light border rounded-pill px-3 fw-semibold">
                        <i class="bi bi-funnel me-1"></i> Apply
                    </button>
                    <button type="button" onclick="exportReport('xlsx')" class="btn btn-success rounded-pill px-3 fw-bold shadow-sm">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i> XLSX
                    </button>
                    <button type="button" onclick="exportReport('pdf')" class="btn btn-danger rounded-pill px-3 fw-bold shadow-sm">
                        <i class="bi bi-file-earmark-pdf-fill me-1"></i> PDF
                    </button>
                    <button type="button" onclick="exportReport('csv')" class="btn btn-outline-success rounded-pill px-3 fw-semibold">
                        <i class="bi bi-filetype-csv me-1"></i> CSV
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Top 4 Frosted KPI Bento Cards -->
<div class="hr-stats-row mb-4 fade-in">
    <div class="hr-stat-card">
        <div class="hr-stat-top">
            <span class="hr-stat-label">Total Hours Done</span>
            <span class="hr-stat-icon green"><i class="bi bi-stopwatch-fill"></i></span>
        </div>
        <div class="hr-stat-value"><?= e($summary['total_hours_human']) ?></div>
        <div class="hr-stat-sub">Across <?= (int) $summary['total_shifts'] ?> clocked shift(s) &bull; Avg <?= e($summary['avg_hours_human']) ?></div>
    </div>

    <div class="hr-stat-card">
        <div class="hr-stat-top">
            <span class="hr-stat-label">Punctuality Rate</span>
            <span class="hr-stat-icon cyan"><i class="bi bi-alarm-fill"></i></span>
        </div>
        <div class="hr-stat-value"><?= e($summary['punctuality_rate']) ?>%</div>
        <div class="hr-stat-sub"><?= (int) $summary['on_time_count'] ?> on-time &bull; <?= (int) $summary['late_count'] ?> late</div>
    </div>

    <div class="hr-stat-card">
        <div class="hr-stat-top">
            <span class="hr-stat-label">Approved Leave Days</span>
            <span class="hr-stat-icon purple"><i class="bi bi-calendar-check-fill"></i></span>
        </div>
        <div class="hr-stat-value"><?= e($leaveStats['approved_days']) ?> d</div>
        <div class="hr-stat-sub"><?= (int) $leaveStats['approved'] ?> approved &bull; <?= (int) $leaveStats['pending'] ?> pending &bull; <?= (int) $leaveStats['rejected'] ?> rejected</div>
    </div>

    <div class="hr-stat-card">
        <div class="hr-stat-top">
            <span class="hr-stat-label">Workforce Performance</span>
            <span class="hr-stat-icon amber"><i class="bi bi-graph-up-arrow"></i></span>
        </div>
        <div class="hr-stat-value"><?= e($summary['avg_performance']) ?>%</div>
        <div class="hr-stat-sub">Tasks done: <?= (int) $taskStats['done'] ?>/<?= (int) $taskStats['total'] ?> (<?= e($taskStats['completion_rate']) ?>%)</div>
    </div>
</div>

<!-- Interactive Charts Row -->
<div class="row g-4 mb-4 fade-in">
    <div class="col-lg-7">
        <div class="hr-glass-card h-100">
            <div class="hr-glass-card-header">
                <div class="hr-glass-card-title">
                    <span class="hr-title-icon"><i class="bi bi-bar-chart-line-fill"></i></span>
                    <span>Daily Working Hours &amp; Shift Attendance</span>
                </div>
                <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">Hours &amp; Headcount</span>
            </div>
            <div class="p-3 p-md-4" style="height: 290px;">
                <canvas id="trendChartCanvas"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="hr-glass-card h-100">
            <div class="hr-glass-card-header">
                <div class="hr-glass-card-title">
                    <span class="hr-title-icon"><i class="bi bi-pie-chart-fill"></i></span>
                    <span>Leave Breakdown &amp; Punctuality</span>
                </div>
                <span class="badge bg-info-subtle text-info rounded-pill px-2 py-1">Distribution</span>
            </div>
            <div class="p-3 p-md-4" style="height: 290px;">
                <canvas id="leaveChartCanvas"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Employee Performance & Working Hours Leaderboard + Leave Summary -->
<div class="row g-4 fade-in">
    <div class="col-lg-7">
        <div class="hr-glass-card h-100">
            <div class="hr-glass-card-header">
                <div class="hr-glass-card-title">
                    <span class="hr-title-icon"><i class="bi bi-trophy-fill"></i></span>
                    <span>Employee Performance &amp; Done Hours</span>
                </div>
                <span class="fs-xs text-muted fw-semibold"><?= count($employeePerformance) ?> Active Contributors</span>
            </div>
            <div class="table-responsive px-3 pb-3 pt-2">
                <table class="table hr-table align-middle">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th class="text-center">Shifts</th>
                            <th class="text-end">Done Time</th>
                            <th class="text-end">Avg/Shift</th>
                            <th class="text-end">On-Time</th>
                            <th class="text-end">Performance</th>
                            <th class="text-center">Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($employeePerformance)): ?>
                            <tr><td colspan="7" class="text-center py-5 text-muted">No attendance records found in this range.</td></tr>
                        <?php else: ?>
                            <?php foreach ($employeePerformance as $ep):
                                $rCls = $ep['performance_score'] >= 85
                                    ? 'bg-success-subtle text-success border-success-subtle'
                                    : ($ep['performance_score'] >= 65 ? 'bg-warning-subtle text-warning border-warning-subtle' : 'bg-danger-subtle text-danger border-danger-subtle');
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img src="<?= avatar($ep['avatar_path'] ?? null) ?>" alt="" class="hr-emp-avatar">
                                            <div>
                                                <div class="fw-bold text-dark"><?= e($ep['name']) ?></div>
                                                <span class="badge <?= $ep['employment_type'] === 'temporary' ? 'bg-warning text-dark' : 'bg-info-subtle text-info' ?>" style="font-size:9.5px;">
                                                    <?= ucfirst($ep['employment_type']) ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-semibold"><?= (int) $ep['days_attended'] ?></td>
                                    <td class="text-end fw-bold text-success font-monospace"><?= e($ep['total_worked_human']) ?></td>
                                    <td class="text-end text-secondary font-monospace"><?= e($ep['avg_worked_human']) ?></td>
                                    <td class="text-end fw-semibold"><?= e($ep['punctuality_rate']) ?>%</td>
                                    <td class="text-end" style="min-width:105px;">
                                        <div class="d-flex align-items-center justify-content-end gap-2">
                                            <div class="progress flex-grow-1" style="height:6px; max-width:55px; background:rgba(15,70,40,0.08);">
                                                <div class="progress-bar bg-success" style="width:<?= min(100, $ep['performance_score']) ?>%;"></div>
                                            </div>
                                            <span class="fw-bold text-dark"><?= e($ep['performance_score']) ?>%</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge border rounded-pill px-2 py-1 <?= $rCls ?>"><?= e($ep['rating']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="hr-glass-card h-100">
            <div class="hr-glass-card-header">
                <div class="hr-glass-card-title">
                    <span class="hr-title-icon"><i class="bi bi-calendar2-week-fill"></i></span>
                    <span>Recent Leave Summary</span>
                </div>
                <span class="fs-xs text-muted fw-semibold"><?= (int) $leaveStats['total'] ?> Applications</span>
            </div>
            <div class="table-responsive px-3 pb-3 pt-2">
                <table class="table hr-table align-middle">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Category</th>
                            <th class="text-end">Days</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($leaveRequests)): ?>
                            <tr><td colspan="4" class="text-center py-5 text-muted">No leave applications in this range.</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($leaveRequests, 0, 8) as $lr):
                                $lCls = $lr['status'] === 'approved'
                                    ? 'bg-success-subtle text-success border-success-subtle'
                                    : ($lr['status'] === 'pending' ? 'bg-warning-subtle text-warning border-warning-subtle' : 'bg-danger-subtle text-danger border-danger-subtle');
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= e($lr['employee_name']) ?></div>
                                        <div class="text-muted fs-xxs text-truncate" style="max-width:160px;"><?= e($lr['dates_summary']) ?></div>
                                    </td>
                                    <td><span class="badge bg-secondary-subtle text-dark rounded-pill"><?= e(leaveTypeLabel($lr['leave_type'])) ?></span></td>
                                    <td class="text-end fw-bold font-monospace"><?= e($lr['total_days']) ?>d</td>
                                    <td class="text-center">
                                        <span class="badge border rounded-pill px-2 py-1 <?= $lCls ?>"><?= ucfirst($lr['status']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
const REPORT_TREND = <?= json_encode($attendanceTrend) ?>;
const REPORT_LEAVE_CATS = <?= json_encode($leaveByCategory) ?>;
const REPORT_ROLE_PREFIX = <?= json_encode($rolePrefix) ?>;
const REPORT_BASE_URL = <?= json_encode(rtrim(url(''), '/')) ?>;

function exportReport(format) {
    const from = document.getElementById('from').value;
    const to   = document.getElementById('to').value;
    const scope = document.getElementById('reportTypeSelect').value || 'comprehensive';
    if (!from || !to) {
        alert('Please select both From Date and To Date.');
        return;
    }
    const qs = new URLSearchParams({ from, to, report_type: scope }).toString();
    window.location.href = `${REPORT_BASE_URL}/${REPORT_ROLE_PREFIX}/reports/export-${format}?${qs}`;
}

document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    // 1. Daily Working Hours & Headcount Chart
    const trendEl = document.getElementById('trendChartCanvas');
    if (trendEl) {
        const labels = REPORT_TREND.length ? REPORT_TREND.map(r => r.date) : ['No Data'];
        const hoursData = REPORT_TREND.length ? REPORT_TREND.map(r => Number(r.hours || 0)) : [0];
        const countData = REPORT_TREND.length ? REPORT_TREND.map(r => Number(r.count || 0)) : [0];

        new Chart(trendEl, {
            data: {
                labels,
                datasets: [
                    {
                        type: 'bar',
                        label: 'Hours Done',
                        data: hoursData,
                        backgroundColor: 'rgba(16, 185, 129, 0.78)',
                        borderRadius: 8,
                        yAxisID: 'y',
                    },
                    {
                        type: 'line',
                        label: 'Clock-ins',
                        data: countData,
                        borderColor: '#0ea5e9',
                        backgroundColor: 'rgba(14, 165, 233, 0.16)',
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    y:  { beginAtZero: true, title: { display: true, text: 'Hours' } },
                    y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Shifts' } }
                }
            }
        });
    }

    // 2. Leave Category Breakdown Chart
    const leaveEl = document.getElementById('leaveChartCanvas');
    if (leaveEl) {
        const catLabels = Object.keys(REPORT_LEAVE_CATS);
        const catValues = Object.values(REPORT_LEAVE_CATS).map(v => Number(v || 0));
        new Chart(leaveEl, {
            type: 'doughnut',
            data: {
                labels: catLabels,
                datasets: [{
                    data: catValues.some(v => v > 0) ? catValues : [1],
                    backgroundColor: catValues.some(v => v > 0)
                        ? ['#10b981', '#0ea5e9', '#6366f1', '#f59e0b', '#94a3b8']
                        : ['#e2e8f0'],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: ctx => catValues.some(v => v > 0) ? ` ${ctx.label}: ${ctx.raw} day(s)` : ' No leaves in period'
                        }
                    }
                }
            }
        });
    }
});
</script>
