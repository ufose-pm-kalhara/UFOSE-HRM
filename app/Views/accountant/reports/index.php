<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Financial Reports</h2>
        <p class="text-secondary mb-0 fs-sm">Financial overview, monthly trends, and project-wise profit/loss analysis</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('accountant/reports/export-csv') ?>" class="btn btn-outline-success d-flex align-items-center gap-2">
            <i class="bi bi-file-earmark-spreadsheet"></i>
            <span>Export CSV</span>
        </a>
        <a href="<?= url('accountant/reports/export-pdf') ?>" class="btn btn-success d-flex align-items-center gap-2">
            <i class="bi bi-file-earmark-pdf"></i>
            <span>Export PDF</span>
        </a>
    </div>
</div>

<!-- Financial Overview Cards -->
<div class="row mb-4 fade-in stagger-item g-3">
    <div class="col-xl-2 col-md-4">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-wallet2 fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-6 font-monospace text-dark-title fw-bold">Rs <?= number_format($totalBudget, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">TOTAL BUDGET</div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="custom-stat-card card-pending">
            <div class="stat-icon-wrapper icon-pending">
                <i class="bi bi-graph-up-arrow fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-6 font-monospace text-success fw-bold">Rs <?= number_format($totalIncome, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">TOTAL INCOME</div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="custom-stat-card card-shifts">
            <div class="stat-icon-wrapper icon-shifts">
                <i class="bi bi-receipt-cutoff fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-6 font-monospace text-danger fw-bold">Rs <?= number_format($totalExpenses, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">EXPENSES</div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="custom-stat-card card-staff">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-cash-coin fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-6 font-monospace text-warning fw-bold">Rs <?= number_format($totalSalaries, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">SALARIES</div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-box-arrow-in-right fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-6 font-monospace text-info fw-bold">Rs <?= number_format($totalAllocations, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">ALLOCATIONS</div>
            </div>
        </div>
    </div>
    <div class="col-xl-2 col-md-4">
        <div class="custom-stat-card <?= $netProfit >= 0 ? 'card-staff' : 'card-shifts' ?>">
            <div class="stat-icon-wrapper <?= $netProfit >= 0 ? 'icon-staff' : 'icon-shifts' ?>">
                <i class="bi bi-<?= $netProfit >= 0 ? 'trophy' : 'exclamation-triangle' ?> fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-6 font-monospace fw-bold <?= $netProfit >= 0 ? 'text-success' : 'text-danger' ?>">
                    <?= $netProfit >= 0 ? '+' : '' ?>Rs <?= number_format($netProfit, 2) ?>
                </div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">NET PROFIT</div>
            </div>
        </div>
    </div>
</div>

<!-- Profit Margin Indicator -->
<div class="audit-logs-card mb-4 p-4 fade-in">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold text-dark-title mb-0"><i class="bi bi-speedometer2 text-success me-2"></i>Profit Margin</h5>
        <?php
            $totalOutflow = $totalExpenses + $totalSalaries;
            $profitMargin = $totalIncome > 0 ? round((($totalIncome - $totalOutflow) / $totalIncome) * 100, 1) : 0;
            $marginColor = $profitMargin >= 20 ? 'bg-success' : ($profitMargin >= 0 ? 'bg-warning' : 'bg-danger');
        ?>
        <span class="badge <?= $marginColor ?> px-3 py-2 fs-6 fw-bold"><?= $profitMargin ?>%</span>
    </div>
    <div class="progress" style="height: 14px; border-radius: 7px;">
        <div class="progress-bar <?= $marginColor ?>" role="progressbar"
             style="width: <?= max(0, min(100, abs($profitMargin))) ?>%"
             aria-valuenow="<?= $profitMargin ?>" aria-valuemin="0" aria-valuemax="100">
        </div>
    </div>
    <div class="d-flex justify-content-between mt-2 fs-xs text-muted">
        <span>Total Outflow: <b class="text-danger">Rs <?= number_format($totalOutflow, 2) ?></b></span>
        <span>Total Inflow: <b class="text-success">Rs <?= number_format($totalIncome, 2) ?></b></span>
    </div>
</div>

<div class="row g-4 fade-in">
    <!-- Monthly Trend Table -->
    <div class="col-lg-7">
        <div class="audit-logs-card h-100">
            <div class="audit-card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-calendar3"></i>
                    </div>
                    <h5 class="header-title">Monthly Breakdown</h5>
                </div>
                <span class="badge bg-secondary"><?= count($monthlyData) ?> Months</span>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle">
                        <thead>
                            <tr>
                                <th>MONTH</th>
                                <th>INCOME</th>
                                <th>EXPENSES</th>
                                <th>SALARIES</th>
                                <th>NET</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($monthlyData)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">No financial data available yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($monthlyData as $m): ?>
                                    <?php $monthNet = $m['income'] - $m['expenses'] - $m['salaries']; ?>
                                    <tr>
                                        <td class="col-timestamp fw-bold"><?= date('M Y', strtotime($m['month'] . '-01')) ?></td>
                                        <td class="text-success fw-medium">+Rs <?= number_format($m['income'], 2) ?></td>
                                        <td class="text-danger fw-medium">-Rs <?= number_format($m['expenses'], 2) ?></td>
                                        <td class="text-danger fw-medium">-Rs <?= number_format($m['salaries'], 2) ?></td>
                                        <td class="fw-bold <?= $monthNet >= 0 ? 'text-success' : 'text-danger' ?>">
                                            <?= $monthNet >= 0 ? '+' : '' ?>Rs <?= number_format($monthNet, 2) ?>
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

    <!-- Project Breakdown -->
    <div class="col-lg-5">
        <div class="audit-logs-card h-100">
            <div class="audit-card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-folder-check"></i>
                    </div>
                    <h5 class="header-title">Project P&L</h5>
                </div>
                <span class="badge bg-secondary"><?= count($projectBreakdown) ?> Projects</span>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle">
                        <thead>
                            <tr>
                                <th>PROJECT</th>
                                <th>BUDGET</th>
                                <th>SPENT</th>
                                <th>P&L</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($projectBreakdown)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">No projects found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($projectBreakdown as $pb): ?>
                                    <?php
                                        $spent = $pb['expenses'] + $pb['salaries'];
                                        $pnl = $pb['income'] - $spent;
                                    ?>
                                    <tr>
                                        <td>
                                            <a href="<?= url("accountant/projects/{$pb['id']}") ?>" class="fw-bold text-success text-decoration-none"><?= e($pb['name']) ?></a>
                                            <div class="fs-xs">
                                                <span class="badge bg-<?= $pb['status'] === 'active' ? 'success' : ($pb['status'] === 'completed' ? 'info' : 'warning') ?> text-capitalize"><?= e($pb['status']) ?></span>
                                            </div>
                                        </td>
                                        <td class="col-timestamp fw-medium">Rs <?= number_format($pb['budget'], 2) ?></td>
                                        <td class="text-danger fw-medium">Rs <?= number_format($spent, 2) ?></td>
                                        <td class="fw-bold <?= $pnl >= 0 ? 'text-success' : 'text-danger' ?>">
                                            <?= $pnl >= 0 ? '+' : '' ?>Rs <?= number_format($pnl, 2) ?>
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
</div>
