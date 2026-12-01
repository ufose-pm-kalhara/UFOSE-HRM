<?php
$cur = e($ctx['currency']);
$pnl = $dataset['pnl'];
$bs  = $dataset['balance_sheet'];
$cf  = $dataset['cash_flow'];
$rat = $dataset['ratios'];

$fmtNum = function (float $val, bool $parens = true) use ($cur): string {
    $abs = number_format(abs($val), 2);
    if ($val < -0.004) {
        return $parens ? "({$cur} {$abs})" : "-{$cur} {$abs}";
    }
    return "{$cur} {$abs}";
};

$pctRev = fn(float $v): string => ($pnl['total_revenue'] > 0 ? number_format(($v / $pnl['total_revenue']) * 100, 1) . '%' : '0.0%');
$pctAst = fn(float $v): string => ($bs['total_assets'] > 0 ? number_format(($v / $bs['total_assets']) * 100, 1) . '%' : '0.0%');

$exportQuery = http_build_query([
    'statement_id' => $ctx['statement_id'] ?: '',
    'from' => $ctx['from'],
    'to' => $ctx['to'],
    'as_of' => $ctx['as_of'],
    'opening_cash' => $ctx['opening_cash'],
    'tax_rate' => $ctx['tax_rate'],
]);
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Financial Statements (IFRS / GAAP)</h2>
        <p class="text-secondary mb-0 fs-sm">
            Create Profit &amp; Loss Statements, Classified Balance Sheets, and IAS 7 Cash Flows with multi-sheet XLSX &amp; executive PDF exports
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-light border rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createStatementModal">
            <i class="bi bi-folder-plus text-success me-1"></i> New Statement Period
        </button>
        <button type="button" class="btn btn-success rounded-pill px-3 fw-bold shadow-sm" onclick="openAddItemModal('balance_sheet', 'current_asset')">
            <i class="bi bi-plus-circle me-1"></i> Add Account / Line Item
        </button>
    </div>
</div>

<!-- Period Selection & Export Command Bar -->
<div class="hr-glass-card mb-4 fade-in">
    <div class="hr-glass-card-header">
        <div class="hr-glass-card-title">
            <span class="hr-title-icon"><i class="bi bi-sliders2"></i></span>
            <span>Reporting Period, Opening Cash &amp; Export Package</span>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1.5 fw-semibold">
                <i class="bi bi-journal-text me-1"></i> <?= (int) $dataset['ledger_count'] ?> Ledger Records Synced
            </span>
            <div class="dropdown">
                <button class="btn btn-sm btn-success rounded-pill px-3 fw-bold dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-file-earmark-excel-fill me-1"></i> Export XLSX
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                    <li><a class="dropdown-item fw-semibold" href="<?= url('accountant/statements/export-xlsx?' . $exportQuery . '&statement=all') ?>"><i class="bi bi-collection me-2 text-success"></i>Full Package (P&amp;L + BS + CF + Chart)</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= url('accountant/statements/export-xlsx?' . $exportQuery . '&statement=pnl') ?>">Profit &amp; Loss Statement (.xlsx)</a></li>
                    <li><a class="dropdown-item" href="<?= url('accountant/statements/export-xlsx?' . $exportQuery . '&statement=balance_sheet') ?>">Balance Sheet (.xlsx)</a></li>
                    <li><a class="dropdown-item" href="<?= url('accountant/statements/export-xlsx?' . $exportQuery . '&statement=cash_flow') ?>">Cash Flow Statement (.xlsx)</a></li>
                </ul>
            </div>
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> Export PDF
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                    <li><a class="dropdown-item fw-semibold" href="<?= url('accountant/statements/export-pdf?' . $exportQuery . '&statement=all') ?>"><i class="bi bi-file-richtext me-2 text-danger"></i>Full Executive PDF Package</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= url('accountant/statements/export-pdf?' . $exportQuery . '&statement=pnl') ?>">Profit &amp; Loss Statement (.pdf)</a></li>
                    <li><a class="dropdown-item" href="<?= url('accountant/statements/export-pdf?' . $exportQuery . '&statement=balance_sheet') ?>">Balance Sheet (.pdf)</a></li>
                    <li><a class="dropdown-item" href="<?= url('accountant/statements/export-pdf?' . $exportQuery . '&statement=cash_flow') ?>">Cash Flow Statement (.pdf)</a></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="p-3 p-md-4">
        <form action="<?= url('accountant/statements') ?>" method="GET" class="row g-3 align-items-end">
            <div class="col-lg-3 col-md-6">
                <label for="stmtSelect" class="form-label fs-xs fw-bold text-uppercase text-secondary">Saved Statement Period</label>
                <select name="statement_id" id="stmtSelect" class="form-select" onchange="if(this.value){ window.location='<?= url('accountant/statements') ?>?statement_id=' + this.value; } else { window.location='<?= url('accountant/statements') ?>'; }">
                    <option value="">Live Company Period (Custom Dates)</option>
                    <?php foreach ($statements as $st): ?>
                        <option value="<?= (int) $st['id'] ?>" <?= (int) ($ctx['statement_id'] ?? 0) === (int) $st['id'] ? 'selected' : '' ?>>
                            <?= e($st['title']) ?> (<?= e($st['period_from']) ?>..<?= e($st['period_to']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-3 col-6">
                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">P&amp;L / CF From</label>
                <input type="date" name="from" class="form-control" value="<?= e($ctx['from']) ?>" required>
            </div>
            <div class="col-lg-2 col-md-3 col-6">
                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">P&amp;L / CF To</label>
                <input type="date" name="to" class="form-control" value="<?= e($ctx['to']) ?>" required>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Balance Sheet As Of</label>
                <input type="date" name="as_of" class="form-control" value="<?= e($ctx['as_of']) ?>" required>
            </div>
            <div class="col-lg-1 col-md-4 col-3">
                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Open Cash</label>
                <input type="number" step="0.01" name="opening_cash" class="form-control" value="<?= e((string) $ctx['opening_cash']) ?>">
            </div>
            <div class="col-lg-1 col-md-4 col-3">
                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Tax %</label>
                <input type="number" step="0.1" min="0" max="100" name="tax_rate" class="form-control" value="<?= e((string) $ctx['tax_rate']) ?>">
            </div>
            <div class="col-lg-1 d-grid">
                <button type="submit" class="btn btn-success fw-semibold">
                    <i class="bi bi-arrow-repeat"></i> Run
                </button>
            </div>
        </form>

        <?php if ($ctx['statement_id']): ?>
            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top border-light-subtle fs-xs text-muted">
                <span><i class="bi bi-bookmark-check-fill text-success me-1"></i> Active Saved Package: <strong><?= e($ctx['title']) ?></strong><?= $ctx['notes'] ? ' — ' . e($ctx['notes']) : '' ?></span>
                <form action="<?= url('accountant/statements/' . (int) $ctx['statement_id'] . '/delete') ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this saved statement period and its scoped entries?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none fw-semibold">
                        <i class="bi bi-trash me-1"></i>Delete Saved Period
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Executive KPI Summary Cards -->
<div class="row g-3 mb-4 fade-in stagger-item">
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-users h-100">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-currency-dollar fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-5 font-monospace fw-bold text-dark-title"><?= $fmtNum($pnl['total_revenue'], false) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted">OPERATING REVENUE</div>
                <div class="fs-xs text-success fw-semibold mt-1">Gross Margin: <?= $pnl['gross_margin_pct'] ?>%</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card <?= $pnl['net_profit'] >= 0 ? 'card-staff' : 'card-shifts' ?> h-100">
            <div class="stat-icon-wrapper <?= $pnl['net_profit'] >= 0 ? 'icon-staff' : 'icon-shifts' ?>">
                <i class="bi bi-graph-up-arrow fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-5 font-monospace fw-bold <?= $pnl['net_profit'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= $fmtNum($pnl['net_profit']) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted">NET PROFIT / (LOSS)</div>
                <div class="fs-xs text-muted mt-1">Net Margin: <strong><?= $pnl['net_margin_pct'] ?>%</strong></div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-pending h-100">
            <div class="stat-icon-wrapper icon-pending">
                <i class="bi bi-bank fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-5 font-monospace fw-bold text-dark-title"><?= $fmtNum($bs['total_assets']) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted">TOTAL ASSETS</div>
                <div class="fs-xs mt-1">
                    <?php if ($bs['is_balanced']): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i>Balanced (A = L+E)</span>
                    <?php else: ?>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle"><i class="bi bi-exclamation-triangle-fill me-1"></i>Var: <?= $fmtNum($bs['variance']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-staff h-100">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-cash-stack fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-5 font-monospace fw-bold text-success"><?= $fmtNum($cf['closing_cash']) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted">ENDING CASH BALANCE</div>
                <div class="fs-xs text-muted mt-1">Operating CF: <strong><?= $fmtNum($cf['cfo']) ?></strong></div>
            </div>
        </div>
    </div>
</div>

<!-- Visual Analytics Row -->
<div class="row g-4 mb-4 fade-in">
    <div class="col-lg-7">
        <div class="hr-glass-card h-100">
            <div class="hr-glass-card-header">
                <div class="hr-glass-card-title">
                    <span class="hr-title-icon"><i class="bi bi-bar-chart-line-fill"></i></span>
                    <span>P&amp;L Earnings Waterfall &amp; Cash Flow Activities</span>
                </div>
                <span class="fs-xs text-muted"><?= e($ctx['from']) ?> – <?= e($ctx['to']) ?></span>
            </div>
            <div class="p-3" style="height: 255px;">
                <canvas id="finPerfChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="hr-glass-card h-100">
            <div class="hr-glass-card-header">
                <div class="hr-glass-card-title">
                    <span class="hr-title-icon"><i class="bi bi-pie-chart-fill"></i></span>
                    <span>Capital Structure &amp; Liquidity Mix</span>
                </div>
                <span class="fs-xs text-muted">As of <?= e($ctx['as_of']) ?></span>
            </div>
            <div class="p-3" style="height: 255px;">
                <canvas id="finStructureChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Statement Tabs Navigation -->
<ul class="nav nav-pills gap-2 mb-3 fade-in" id="finStmtTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill px-4 fw-semibold" id="tab-pnl-btn" data-bs-toggle="pill" data-bs-target="#tab-pnl" type="button" role="tab">
            <i class="bi bi-receipt-cutoff me-1"></i> Profit &amp; Loss Statement
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-semibold" id="tab-bs-btn" data-bs-toggle="pill" data-bs-target="#tab-bs" type="button" role="tab">
            <i class="bi bi-columns-gap me-1"></i> Balance Sheet
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-semibold" id="tab-cf-btn" data-bs-toggle="pill" data-bs-target="#tab-cf" type="button" role="tab">
            <i class="bi bi-arrow-left-right me-1"></i> Cash Flow Statement
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill px-4 fw-semibold" id="tab-items-btn" data-bs-toggle="pill" data-bs-target="#tab-items" type="button" role="tab">
            <i class="bi bi-list-ul me-1"></i> Custom Entries <span class="badge bg-secondary-subtle text-secondary ms-1"><?= count($customItems) ?></span>
        </button>
    </li>
</ul>

<div class="tab-content fade-in">
    <!-- TAB 1: PROFIT & LOSS STATEMENT -->
    <div class="tab-pane fade show active" id="tab-pnl" role="tabpanel">
        <div class="audit-logs-card">
            <div class="audit-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box"><i class="bi bi-receipt-cutoff"></i></div>
                    <div>
                        <h5 class="header-title mb-0">Statement of Profit &amp; Loss (Multi-Step Income Statement)</h5>
                        <div class="fs-xs text-muted">Period: <?= formatDate($ctx['from']) ?> to <?= formatDate($ctx['to']) ?></div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="openAddItemModal('pnl', 'opex')">
                        <i class="bi bi-plus-lg me-1"></i>Add P&amp;L Line
                    </button>
                    <a href="<?= url('accountant/statements/export-xlsx?' . $exportQuery . '&statement=pnl') ?>" class="btn btn-sm btn-success rounded-pill px-3">
                        <i class="bi bi-file-earmark-excel me-1"></i>XLSX
                    </a>
                    <a href="<?= url('accountant/statements/export-pdf?' . $exportQuery . '&statement=pnl') ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                    </a>
                </div>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 95px;">CODE</th>
                                <th>LINE ITEM DESCRIPTION</th>
                                <th style="width: 210px;">SOURCE / CLASSIFICATION</th>
                                <th class="text-end" style="width: 175px;">AMOUNT (<?= $cur ?>)</th>
                                <th class="text-end" style="width: 110px;">% REV</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Operating Revenue -->
                            <tr class="table-light">
                                <td colspan="5" class="fw-bold text-success fs-xs text-uppercase py-2">I. Operating Revenue</td>
                            </tr>
                            <?php if (empty($pnl['revenue_lines'])): ?>
                                <tr><td colspan="5" class="text-muted fs-sm ps-4">No operating revenue recorded for this period.</td></tr>
                            <?php else: ?>
                                <?php foreach ($pnl['revenue_lines'] as $ln): ?>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                        <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                        <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                        <td class="text-end font-monospace fw-semibold text-dark-title"><?= $fmtNum($ln['amount']) ?></td>
                                        <td class="text-end font-monospace text-muted fs-xs"><?= $pctRev($ln['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr class="bg-body-secondary">
                                <td class="font-monospace fw-bold fs-xs">4999</td>
                                <td class="fw-bold">Total Operating Revenue</td>
                                <td></td>
                                <td class="text-end font-monospace fw-bold"><?= $fmtNum($pnl['total_revenue']) ?></td>
                                <td class="text-end font-monospace fw-bold">100.0%</td>
                            </tr>

                            <!-- Cost of Sales -->
                            <tr class="table-light">
                                <td colspan="5" class="fw-bold text-success fs-xs text-uppercase py-2">II. Less: Cost of Services / Direct Project Costs</td>
                            </tr>
                            <?php if (empty($pnl['cogs_lines'])): ?>
                                <tr><td colspan="5" class="text-muted fs-sm ps-4">No direct project costs recorded for this period.</td></tr>
                            <?php else: ?>
                                <?php foreach ($pnl['cogs_lines'] as $ln): ?>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                        <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                        <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                        <td class="text-end font-monospace text-danger">(<?= $fmtNum($ln['amount'], false) ?>)</td>
                                        <td class="text-end font-monospace text-muted fs-xs"><?= $pctRev($ln['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr class="bg-body-secondary">
                                <td class="font-monospace fw-bold fs-xs">5999</td>
                                <td class="fw-bold">Total Cost of Services (COGS)</td>
                                <td></td>
                                <td class="text-end font-monospace fw-bold text-danger">(<?= $fmtNum($pnl['total_cogs'], false) ?>)</td>
                                <td class="text-end font-monospace fw-bold"><?= $pctRev($pnl['total_cogs']) ?></td>
                            </tr>
                            <tr class="bg-success-subtle">
                                <td></td>
                                <td class="fw-bold text-success">GROSS PROFIT</td>
                                <td class="fs-xs fw-semibold text-success">Gross Margin</td>
                                <td class="text-end font-monospace fw-bold text-success"><?= $fmtNum($pnl['gross_profit']) ?></td>
                                <td class="text-end font-monospace fw-bold text-success"><?= $pnl['gross_margin_pct'] ?>%</td>
                            </tr>

                            <!-- OPEX -->
                            <tr class="table-light">
                                <td colspan="5" class="fw-bold text-success fs-xs text-uppercase py-2">III. Less: Operating Expenses (SG&amp;A &amp; Overhead)</td>
                            </tr>
                            <?php if (empty($pnl['opex_lines'])): ?>
                                <tr><td colspan="5" class="text-muted fs-sm ps-4">No general operating expenses recorded for this period.</td></tr>
                            <?php else: ?>
                                <?php foreach ($pnl['opex_lines'] as $ln): ?>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                        <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                        <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                        <td class="text-end font-monospace text-danger">(<?= $fmtNum($ln['amount'], false) ?>)</td>
                                        <td class="text-end font-monospace text-muted fs-xs"><?= $pctRev($ln['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr class="bg-body-secondary">
                                <td class="font-monospace fw-bold fs-xs">6999</td>
                                <td class="fw-bold">Total Operating Expenses (OPEX)</td>
                                <td></td>
                                <td class="text-end font-monospace fw-bold text-danger">(<?= $fmtNum($pnl['total_opex'], false) ?>)</td>
                                <td class="text-end font-monospace fw-bold"><?= $pctRev($pnl['total_opex']) ?></td>
                            </tr>
                            <tr class="bg-success-subtle">
                                <td></td>
                                <td class="fw-bold text-success">OPERATING INCOME (EBIT)</td>
                                <td class="fs-xs fw-semibold text-success">Operating Margin</td>
                                <td class="text-end font-monospace fw-bold <?= $pnl['operating_income'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= $fmtNum($pnl['operating_income']) ?></td>
                                <td class="text-end font-monospace fw-bold"><?= $pnl['operating_margin_pct'] ?>%</td>
                            </tr>

                            <!-- Non-Operating & Tax -->
                            <?php if (!empty($pnl['other_income_lines']) || !empty($pnl['other_expense_lines']) || !empty($pnl['tax_lines'])): ?>
                                <tr class="table-light">
                                    <td colspan="5" class="fw-bold text-success fs-xs text-uppercase py-2">IV. Non-Operating Items &amp; Income Tax</td>
                                </tr>
                                <?php foreach ($pnl['other_income_lines'] as $ln): ?>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                        <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                        <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                        <td class="text-end font-monospace text-success"><?= $fmtNum($ln['amount']) ?></td>
                                        <td class="text-end font-monospace text-muted fs-xs"><?= $pctRev($ln['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php foreach ($pnl['other_expense_lines'] as $ln): ?>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                        <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                        <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                        <td class="text-end font-monospace text-danger">(<?= $fmtNum($ln['amount'], false) ?>)</td>
                                        <td class="text-end font-monospace text-muted fs-xs"><?= $pctRev($ln['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr class="bg-body-secondary">
                                    <td></td>
                                    <td class="fw-bold">Earnings Before Tax (EBT)</td>
                                    <td></td>
                                    <td class="text-end font-monospace fw-bold"><?= $fmtNum($pnl['ebt']) ?></td>
                                    <td class="text-end font-monospace fw-bold"><?= $pctRev($pnl['ebt']) ?></td>
                                </tr>
                                <?php foreach ($pnl['tax_lines'] as $ln): ?>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                        <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                        <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                        <td class="text-end font-monospace text-danger">(<?= $fmtNum($ln['amount'], false) ?>)</td>
                                        <td class="text-end font-monospace text-muted fs-xs"><?= $pctRev($ln['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Net Profit Bottom Line -->
                            <tr style="background: #064E3B; color: #ffffff;">
                                <td class="font-monospace fw-bold">9999</td>
                                <td class="fw-bold fs-6">NET PROFIT / (NET LOSS)</td>
                                <td class="fs-xs opacity-75">Bottom-Line Earnings</td>
                                <td class="text-end font-monospace fw-bold fs-6"><?= $fmtNum($pnl['net_profit']) ?></td>
                                <td class="text-end font-monospace fw-bold"><?= $pnl['net_margin_pct'] ?>%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: CLASSIFIED BALANCE SHEET -->
    <div class="tab-pane fade" id="tab-bs" role="tabpanel">
        <div class="alert <?= $bs['is_balanced'] ? 'alert-success' : 'alert-warning' ?> d-flex justify-content-between align-items-center flex-wrap gap-2 shadow-sm border-0 mb-3">
            <div>
                <?php if ($bs['is_balanced']): ?>
                    <i class="bi bi-shield-check-fill me-2"></i>
                    <strong>Accounting Equation Balanced:</strong> Total Assets (<?= $fmtNum($bs['total_assets']) ?>) = Total Liabilities &amp; Equity (<?= $fmtNum($bs['total_liabilities_and_equity']) ?>).
                <?php else: ?>
                    <i class="bi bi-exclamation-diamond-fill me-2"></i>
                    <strong>Balance Variance Detected (<?= $fmtNum($bs['variance']) ?>):</strong> Ensure Opening Cash matches Opening Capital/Equity and Investing/Financing movements pair with Balance Sheet accounts.
                <?php endif; ?>
            </div>
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3" onclick="openAddItemModal('balance_sheet', 'equity')">
                <i class="bi bi-plus-lg me-1"></i>Add Asset / Liability / Equity
            </button>
        </div>

        <div class="audit-logs-card">
            <div class="audit-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box"><i class="bi bi-columns-gap"></i></div>
                    <div>
                        <h5 class="header-title mb-0">Statement of Financial Position (Classified Balance Sheet)</h5>
                        <div class="fs-xs text-muted">As of <?= formatDate($ctx['as_of']) ?></div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= url('accountant/statements/export-xlsx?' . $exportQuery . '&statement=balance_sheet') ?>" class="btn btn-sm btn-success rounded-pill px-3">
                        <i class="bi bi-file-earmark-excel me-1"></i>XLSX
                    </a>
                    <a href="<?= url('accountant/statements/export-pdf?' . $exportQuery . '&statement=balance_sheet') ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                    </a>
                </div>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 95px;">CODE</th>
                                <th>ACCOUNT NAME</th>
                                <th style="width: 220px;">CLASSIFICATION</th>
                                <th class="text-end" style="width: 175px;">BALANCE (<?= $cur ?>)</th>
                                <th class="text-end" style="width: 110px;">% ASSETS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Current Assets -->
                            <tr class="table-light"><td colspan="5" class="fw-bold text-success fs-xs text-uppercase py-2">Assets — Current Assets</td></tr>
                            <?php foreach ($bs['current_assets'] as $ln): ?>
                                <tr>
                                    <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                    <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                    <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                    <td class="text-end font-monospace fw-semibold"><?= $fmtNum($ln['amount']) ?></td>
                                    <td class="text-end font-monospace text-muted fs-xs"><?= $pctAst($ln['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="bg-body-secondary">
                                <td class="font-monospace fw-bold fs-xs">1499</td>
                                <td class="fw-bold">Total Current Assets</td>
                                <td></td>
                                <td class="text-end font-monospace fw-bold"><?= $fmtNum($bs['total_current_assets']) ?></td>
                                <td class="text-end font-monospace fw-bold"><?= $pctAst($bs['total_current_assets']) ?></td>
                            </tr>

                            <!-- Non-Current Assets -->
                            <tr class="table-light"><td colspan="5" class="fw-bold text-success fs-xs text-uppercase py-2">Assets — Non-Current Assets</td></tr>
                            <?php if (empty($bs['non_current_assets'])): ?>
                                <tr><td colspan="5" class="text-muted fs-sm ps-4">No fixed / non-current assets added yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($bs['non_current_assets'] as $ln): ?>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                        <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                        <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                        <td class="text-end font-monospace fw-semibold"><?= $fmtNum($ln['amount']) ?></td>
                                        <td class="text-end font-monospace text-muted fs-xs"><?= $pctAst($ln['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr class="bg-body-secondary">
                                <td class="font-monospace fw-bold fs-xs">1999</td>
                                <td class="fw-bold">Total Non-Current Assets</td>
                                <td></td>
                                <td class="text-end font-monospace fw-bold"><?= $fmtNum($bs['total_non_current_assets']) ?></td>
                                <td class="text-end font-monospace fw-bold"><?= $pctAst($bs['total_non_current_assets']) ?></td>
                            </tr>
                            <tr style="background: #064E3B; color: #ffffff;">
                                <td class="font-monospace fw-bold">1000</td>
                                <td class="fw-bold fs-6">TOTAL ASSETS</td>
                                <td class="fs-xs opacity-75">Current + Non-Current</td>
                                <td class="text-end font-monospace fw-bold fs-6"><?= $fmtNum($bs['total_assets']) ?></td>
                                <td class="text-end font-monospace fw-bold">100.0%</td>
                            </tr>

                            <!-- Liabilities -->
                            <tr class="table-light"><td colspan="5" class="fw-bold text-success fs-xs text-uppercase py-2">Liabilities — Current Liabilities</td></tr>
                            <?php if (empty($bs['current_liabilities'])): ?>
                                <tr><td colspan="5" class="text-muted fs-sm ps-4">No current liabilities recorded.</td></tr>
                            <?php else: ?>
                                <?php foreach ($bs['current_liabilities'] as $ln): ?>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                        <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                        <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                        <td class="text-end font-monospace fw-semibold"><?= $fmtNum($ln['amount']) ?></td>
                                        <td class="text-end font-monospace text-muted fs-xs"><?= $pctAst($ln['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr class="bg-body-secondary">
                                <td class="font-monospace fw-bold fs-xs">2499</td>
                                <td class="fw-bold">Total Current Liabilities</td>
                                <td></td>
                                <td class="text-end font-monospace fw-bold"><?= $fmtNum($bs['total_current_liabilities']) ?></td>
                                <td class="text-end font-monospace fw-bold"><?= $pctAst($bs['total_current_liabilities']) ?></td>
                            </tr>

                            <tr class="table-light"><td colspan="5" class="fw-bold text-success fs-xs text-uppercase py-2">Liabilities — Non-Current Liabilities</td></tr>
                            <?php if (empty($bs['non_current_liabilities'])): ?>
                                <tr><td colspan="5" class="text-muted fs-sm ps-4">No long-term liabilities recorded.</td></tr>
                            <?php else: ?>
                                <?php foreach ($bs['non_current_liabilities'] as $ln): ?>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                        <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                        <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                        <td class="text-end font-monospace fw-semibold"><?= $fmtNum($ln['amount']) ?></td>
                                        <td class="text-end font-monospace text-muted fs-xs"><?= $pctAst($ln['amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr class="bg-success-subtle">
                                <td class="font-monospace fw-bold fs-xs text-success">2000</td>
                                <td class="fw-bold text-success">TOTAL LIABILITIES</td>
                                <td></td>
                                <td class="text-end font-monospace fw-bold text-success"><?= $fmtNum($bs['total_liabilities']) ?></td>
                                <td class="text-end font-monospace fw-bold text-success"><?= $pctAst($bs['total_liabilities']) ?></td>
                            </tr>

                            <!-- Equity -->
                            <tr class="table-light"><td colspan="5" class="fw-bold text-success fs-xs text-uppercase py-2">Shareholders' / Owner's Equity</td></tr>
                            <?php foreach ($bs['equity_lines'] as $ln): ?>
                                <tr>
                                    <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                    <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                    <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                    <td class="text-end font-monospace fw-semibold"><?= $fmtNum($ln['amount']) ?></td>
                                    <td class="text-end font-monospace text-muted fs-xs"><?= $pctAst($ln['amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="bg-body-secondary">
                                <td class="font-monospace fw-bold fs-xs">3999</td>
                                <td class="fw-bold">Total Equity</td>
                                <td></td>
                                <td class="text-end font-monospace fw-bold"><?= $fmtNum($bs['total_equity']) ?></td>
                                <td class="text-end font-monospace fw-bold"><?= $pctAst($bs['total_equity']) ?></td>
                            </tr>
                            <tr style="background: #064E3B; color: #ffffff;">
                                <td class="font-monospace fw-bold">3000</td>
                                <td class="fw-bold fs-6">TOTAL LIABILITIES &amp; EQUITY</td>
                                <td class="fs-xs opacity-75"><?= $bs['is_balanced'] ? 'Matched to Assets' : 'Check Variance' ?></td>
                                <td class="text-end font-monospace fw-bold fs-6"><?= $fmtNum($bs['total_liabilities_and_equity']) ?></td>
                                <td class="text-end font-monospace fw-bold"><?= $pctAst($bs['total_liabilities_and_equity']) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 3: CASH FLOW STATEMENT (IAS 7) -->
    <div class="tab-pane fade" id="tab-cf" role="tabpanel">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="audit-logs-card">
                    <div class="audit-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="header-icon-box"><i class="bi bi-arrow-left-right"></i></div>
                            <div>
                                <h5 class="header-title mb-0">Statement of Cash Flows (IAS 7 Indirect Method)</h5>
                                <div class="fs-xs text-muted">Period: <?= formatDate($ctx['from']) ?> to <?= formatDate($ctx['to']) ?></div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" onclick="openAddItemModal('cash_flow', 'investing')">
                                <i class="bi bi-plus-lg me-1"></i>Add Cash Flow Activity
                            </button>
                            <a href="<?= url('accountant/statements/export-xlsx?' . $exportQuery . '&statement=cash_flow') ?>" class="btn btn-sm btn-success rounded-pill px-3">
                                <i class="bi bi-file-earmark-excel me-1"></i>XLSX
                            </a>
                            <a href="<?= url('accountant/statements/export-pdf?' . $exportQuery . '&statement=cash_flow') ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                            </a>
                        </div>
                    </div>
                    <div class="audit-card-body">
                        <div class="table-responsive">
                            <table class="table custom-audit-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 90px;">REF</th>
                                        <th>CASH FLOW ACTIVITY</th>
                                        <th style="width: 210px;">CLASSIFICATION</th>
                                        <th class="text-end" style="width: 175px;">CASH IMPACT (<?= $cur ?>)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="table-light"><td colspan="4" class="fw-bold text-success fs-xs text-uppercase py-2">1. Cash Flows from Operating Activities</td></tr>
                                    <?php foreach ($cf['operating_lines'] as $ln): ?>
                                        <tr>
                                            <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                            <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                            <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                            <td class="text-end font-monospace fw-semibold <?= $ln['amount'] >= 0 ? 'text-dark-title' : 'text-danger' ?>"><?= $fmtNum($ln['amount']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="bg-success-subtle">
                                        <td class="font-monospace fw-bold fs-xs text-success">CFO</td>
                                        <td class="fw-bold text-success">Net Cash Provided by / (Used in) Operating Activities</td>
                                        <td></td>
                                        <td class="text-end font-monospace fw-bold text-success"><?= $fmtNum($cf['cfo']) ?></td>
                                    </tr>

                                    <tr class="table-light"><td colspan="4" class="fw-bold text-success fs-xs text-uppercase py-2">2. Cash Flows from Investing Activities</td></tr>
                                    <?php if (empty($cf['investing_lines'])): ?>
                                        <tr><td colspan="4" class="text-muted fs-sm ps-4">No investing cash flows recorded in this period.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($cf['investing_lines'] as $ln): ?>
                                            <tr>
                                                <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                                <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                                <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                                <td class="text-end font-monospace fw-semibold <?= $ln['amount'] >= 0 ? 'text-dark-title' : 'text-danger' ?>"><?= $fmtNum($ln['amount']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <tr class="bg-body-secondary">
                                        <td class="font-monospace fw-bold fs-xs">CFI</td>
                                        <td class="fw-bold">Net Cash Used in / (Provided by) Investing Activities</td>
                                        <td></td>
                                        <td class="text-end font-monospace fw-bold"><?= $fmtNum($cf['cfi']) ?></td>
                                    </tr>

                                    <tr class="table-light"><td colspan="4" class="fw-bold text-success fs-xs text-uppercase py-2">3. Cash Flows from Financing Activities</td></tr>
                                    <?php if (empty($cf['financing_lines'])): ?>
                                        <tr><td colspan="4" class="text-muted fs-sm ps-4">No financing cash flows recorded in this period.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($cf['financing_lines'] as $ln): ?>
                                            <tr>
                                                <td class="font-monospace text-muted fs-xs"><?= e($ln['code']) ?></td>
                                                <td class="fw-medium ps-3"><?= e($ln['name']) ?></td>
                                                <td><span class="badge bg-light text-secondary border fs-xs"><?= e($ln['source']) ?></span></td>
                                                <td class="text-end font-monospace fw-semibold <?= $ln['amount'] >= 0 ? 'text-dark-title' : 'text-danger' ?>"><?= $fmtNum($ln['amount']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <tr class="bg-body-secondary">
                                        <td class="font-monospace fw-bold fs-xs">CFF</td>
                                        <td class="fw-bold">Net Cash Provided by / (Used in) Financing Activities</td>
                                        <td></td>
                                        <td class="text-end font-monospace fw-bold"><?= $fmtNum($cf['cff']) ?></td>
                                    </tr>

                                    <tr class="bg-success-subtle">
                                        <td class="font-monospace fw-bold fs-xs">NET</td>
                                        <td class="fw-bold">Net Increase / (Decrease) in Cash</td>
                                        <td class="fs-xs text-muted">CFO + CFI + CFF</td>
                                        <td class="text-end font-monospace fw-bold"><?= $fmtNum($cf['net_cash_change']) ?></td>
                                    </tr>
                                    <tr>
                                        <td class="font-monospace text-muted fs-xs">OPEN</td>
                                        <td class="fw-medium">Cash &amp; Cash Equivalents — Beginning of Period</td>
                                        <td><span class="badge bg-light text-secondary border fs-xs">Opening Balance</span></td>
                                        <td class="text-end font-monospace fw-semibold"><?= $fmtNum($cf['opening_cash']) ?></td>
                                    </tr>
                                    <tr style="background: #064E3B; color: #ffffff;">
                                        <td class="font-monospace fw-bold">CLOSE</td>
                                        <td class="fw-bold fs-6">CASH &amp; CASH EQUIVALENTS — END OF PERIOD</td>
                                        <td class="fs-xs opacity-75">Ties to Balance Sheet</td>
                                        <td class="text-end font-monospace fw-bold fs-6"><?= $fmtNum($cf['closing_cash']) ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ratios & Three-Statement Linkage Side Panel -->
            <div class="col-lg-4">
                <div class="hr-glass-card h-100">
                    <div class="hr-glass-card-header">
                        <div class="hr-glass-card-title">
                            <span class="hr-title-icon"><i class="bi bi-speedometer2"></i></span>
                            <span>Financial Ratios &amp; Health</span>
                        </div>
                    </div>
                    <div class="p-3 p-md-4 d-flex flex-column gap-3">
                        <div class="p-3 rounded-3 bg-body-tertiary border">
                            <div class="fs-xs text-uppercase fw-bold text-muted">Working Capital</div>
                            <div class="fs-4 font-monospace fw-bold text-dark-title"><?= $fmtNum($rat['working_capital']) ?></div>
                            <div class="fs-xs text-muted">Current Assets minus Current Liabilities</div>
                        </div>
                        <div class="p-3 rounded-3 bg-body-tertiary border d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-xs text-uppercase fw-bold text-muted">Current Ratio</div>
                                <div class="fs-xs text-muted">Short-term Liquidity</div>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle fs-6 px-3 py-2 font-monospace"><?= e($rat['current_ratio']) ?></span>
                        </div>
                        <div class="p-3 rounded-3 bg-body-tertiary border d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-xs text-uppercase fw-bold text-muted">Debt-to-Equity</div>
                                <div class="fs-xs text-muted">Capital Leverage</div>
                            </div>
                            <span class="badge bg-info-subtle text-info border border-info-subtle fs-6 px-3 py-2 font-monospace"><?= e($rat['debt_to_equity']) ?></span>
                        </div>
                        <div class="p-3 rounded-3 bg-body-tertiary border d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-xs text-uppercase fw-bold text-muted">Cash Conversion</div>
                                <div class="fs-xs text-muted">Operating CF / Net Profit</div>
                            </div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-6 px-3 py-2 font-monospace"><?= e($rat['cash_conversion']) ?>x</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 4: CUSTOM ACCOUNTS & ENTRIES REGISTER -->
    <div class="tab-pane fade" id="tab-items" role="tabpanel">
        <div class="audit-logs-card">
            <div class="audit-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box"><i class="bi bi-list-ul"></i></div>
                    <h5 class="header-title mb-0">Custom Statement Accounts &amp; Adjustments</h5>
                </div>
                <button type="button" class="btn btn-sm btn-success rounded-pill px-3" onclick="openAddItemModal('balance_sheet', 'current_asset')">
                    <i class="bi bi-plus-lg me-1"></i>Add Line Item
                </button>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>DATE</th>
                                <th>STATEMENT</th>
                                <th>CODE &amp; CATEGORY</th>
                                <th>ACCOUNT / DESCRIPTION</th>
                                <th class="text-end">AMOUNT</th>
                                <th class="text-end">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customItems)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        No custom statement line items added yet. Your Ledger incomes, salaries, and expenses automatically populate P&amp;L and Cash Flows—add Assets, Liabilities, Equity, or Adjustments anytime.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($customItems as $ci): ?>
                                    <tr>
                                        <td class="col-timestamp"><?= date('M d, Y', strtotime($ci['item_date'])) ?></td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle text-uppercase fs-xs">
                                                <?= e(str_replace('_', ' ', $ci['statement_type'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="font-monospace fw-bold me-1"><?= e($ci['account_code'] ?: '—') ?></span>
                                            <span class="fs-xs text-muted text-capitalize"><?= e(str_replace('_', ' ', $ci['category'])) ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark-title"><?= e($ci['name']) ?></div>
                                            <?php if (!empty($ci['notes'])): ?>
                                                <div class="fs-xs text-muted"><?= e($ci['notes']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end font-monospace fw-bold <?= $ci['is_outflow'] ? 'text-danger' : 'text-success' ?>">
                                            <?= $ci['is_outflow'] ? '-' : '' ?><?= $cur ?> <?= number_format((float) $ci['amount'], 2) ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex gap-1 justify-content-end">
                                                <button type="button" class="btn btn-sm btn-outline-success"
                                                    onclick='openEditItemModal(<?= json_encode($ci, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form action="<?= url('accountant/statements/items/' . (int) $ci['id'] . '/delete') ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this line item?');">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </div>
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

<!-- Modal: Create Statement Period -->
<div class="modal fade" id="createStatementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-folder-plus text-success me-2"></i>Create Financial Statement Period</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="<?= url('accountant/statements/store') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Statement Package Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. FY 2026 Q4 Financial Statements" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">From Date</label>
                            <input type="date" name="period_from" class="form-control" value="<?= e($ctx['from']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">To Date</label>
                            <input type="date" name="period_to" class="form-control" value="<?= e($ctx['to']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">As-Of Date (BS)</label>
                            <input type="date" name="as_of_date" class="form-control" value="<?= e($ctx['as_of']) ?>" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Opening Cash Balance</label>
                            <input type="number" step="0.01" name="opening_cash" class="form-control" value="0.00">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Income Tax Rate (%)</label>
                            <input type="number" step="0.1" min="0" max="100" name="tax_rate" class="form-control" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Currency</label>
                            <input type="text" name="currency" class="form-control" value="<?= $cur ?>" maxlength="10">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Auditor / Statement Notes</label>
                        <textarea name="notes" rows="2" class="form-control" placeholder="Basis of preparation (IFRS / accrual notes)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-lg me-1"></i>Save Statement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Add / Edit Statement Account Line Item -->
<div class="modal fade" id="statementItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title" id="stmtItemModalTitle"><i class="bi bi-plus-circle text-success me-2"></i>Add Statement Account / Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="stmtItemForm" action="<?= url('accountant/statements/items/store') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="statement_id" value="<?= (int) ($ctx['statement_id'] ?? 0) ?>">
                    <input type="hidden" name="from" value="<?= e($ctx['from']) ?>">
                    <input type="hidden" name="to" value="<?= e($ctx['to']) ?>">
                    <input type="hidden" name="as_of" value="<?= e($ctx['as_of']) ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Statement</label>
                            <select name="statement_type" id="itemStmtType" class="form-select" onchange="syncCategoryOptions()" required>
                                <option value="pnl">Profit &amp; Loss Statement</option>
                                <option value="balance_sheet">Balance Sheet</option>
                                <option value="cash_flow">Cash Flow Statement</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Category</label>
                            <select name="category" id="itemCategory" class="form-select" onchange="syncDefaultCode()" required></select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Account Code</label>
                            <input type="text" name="account_code" id="itemCode" class="form-control font-monospace" placeholder="1100">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Account / Line Item Name</label>
                            <input type="text" name="name" id="itemName" class="form-control" placeholder="e.g. Accounts Receivable or Share Capital" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Amount (<?= $cur ?>)</label>
                            <input type="number" step="0.01" min="0" name="amount" id="itemAmount" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Effective Date</label>
                            <input type="date" name="item_date" id="itemDate" class="form-control" value="<?= e($ctx['as_of']) ?>" required>
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3" id="outflowWrap">
                        <input class="form-check-input" type="checkbox" id="itemOutflow" name="is_outflow" value="1">
                        <label class="form-check-label fs-sm" for="itemOutflow" id="itemOutflowLabel">Mark as Cash Outflow / Contra Deduction (-)</label>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Notes</label>
                        <textarea name="notes" id="itemNotes" rows="2" class="form-control" placeholder="Optional reference / voucher number..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-save me-1"></i>Save Line Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const STMT_CATEGORIES = {
    pnl: [
        { v: 'revenue', l: 'Operating Revenue (4000)', c: '4090' },
        { v: 'cogs', l: 'Cost of Services / Direct (5000)', c: '5090' },
        { v: 'opex', l: 'Operating Expense / OPEX (6000)', c: '6090' },
        { v: 'other_income', l: 'Other Non-Op. Income (7000)', c: '7010' },
        { v: 'other_expense', l: 'Non-Op. / Finance Cost (7050)', c: '7050' },
        { v: 'tax', l: 'Income Tax Paid (8000)', c: '8010' }
    ],
    balance_sheet: [
        { v: 'current_asset', l: 'Current Asset (1100)', c: '1100' },
        { v: 'non_current_asset', l: 'Non-Current / Fixed Asset (1500)', c: '1500' },
        { v: 'current_liability', l: 'Current Liability (2010)', c: '2010' },
        { v: 'non_current_liability', l: 'Non-Current Liability (2500)', c: '2500' },
        { v: 'equity', l: 'Shareholders\' / Owner\'s Equity (3010)', c: '3010' }
    ],
    cash_flow: [
        { v: 'operating_adj', l: 'Operating Non-Cash / WC Adj. (CF-10)', c: 'CF-10' },
        { v: 'investing', l: 'Investing Cash Flow (CF-20)', c: 'CF-20' },
        { v: 'financing', l: 'Financing Cash Flow (CF-30)', c: 'CF-30' }
    ]
};

function syncCategoryOptions(selectedCat) {
    const typeEl = document.getElementById('itemStmtType');
    const catEl = document.getElementById('itemCategory');
    const outLabel = document.getElementById('itemOutflowLabel');
    const list = STMT_CATEGORIES[typeEl.value] || [];

    catEl.innerHTML = '';
    list.forEach(function(item) {
        const opt = document.createElement('option');
        opt.value = item.v;
        opt.textContent = item.l;
        if (selectedCat && selectedCat === item.v) opt.selected = true;
        catEl.appendChild(opt);
    });

    if (typeEl.value === 'cash_flow') {
        outLabel.textContent = 'Cash Outflow (-) (leave unchecked for Cash Inflow +)';
    } else if (typeEl.value === 'balance_sheet') {
        outLabel.textContent = 'Contra / Deduction (-) e.g. Accumulated Depreciation or Drawings';
    } else {
        outLabel.textContent = 'Adjustment / Contra Sign (uses section polarity automatically)';
    }

    syncDefaultCode();
}

function syncDefaultCode() {
    const typeEl = document.getElementById('itemStmtType');
    const catEl = document.getElementById('itemCategory');
    const codeEl = document.getElementById('itemCode');
    const match = (STMT_CATEGORIES[typeEl.value] || []).find(i => i.v === catEl.value);
    if (match && !codeEl.dataset.locked) {
        codeEl.value = match.c;
    }
}

function ensureStatementModalRoot(id) {
    const el = document.getElementById(id);
    if (el && el.parentElement !== document.body) {
        document.body.appendChild(el);
    }
    return el;
}

function openAddItemModal(stmtType, cat) {
    const form = document.getElementById('stmtItemForm');
    form.action = <?= json_encode(url('accountant/statements/items/store')) ?>;
    document.getElementById('stmtItemModalTitle').innerHTML = '<i class="bi bi-plus-circle text-success me-2"></i>Add Statement Account / Entry';
    document.getElementById('itemStmtType').value = stmtType || 'balance_sheet';
    document.getElementById('itemCode').dataset.locked = '';
    document.getElementById('itemName').value = '';
    document.getElementById('itemAmount').value = '';
    document.getElementById('itemDate').value = <?= json_encode($ctx['as_of']) ?>;
    document.getElementById('itemOutflow').checked = false;
    document.getElementById('itemNotes').value = '';
    syncCategoryOptions(cat);
    const modalEl = ensureStatementModalRoot('statementItemModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function openEditItemModal(ci) {
    const form = document.getElementById('stmtItemForm');
    form.action = <?= json_encode(url('accountant/statements/items')) ?> + '/' + ci.id + '/update';
    document.getElementById('stmtItemModalTitle').innerHTML = '<i class="bi bi-pencil-square text-success me-2"></i>Edit Statement Line Item';
    document.getElementById('itemStmtType').value = ci.statement_type;
    document.getElementById('itemCode').dataset.locked = '1';
    syncCategoryOptions(ci.category);
    document.getElementById('itemCode').value = ci.account_code || '';
    document.getElementById('itemName').value = ci.name || '';
    document.getElementById('itemAmount').value = ci.amount || 0;
    document.getElementById('itemDate').value = ci.item_date || <?= json_encode($ctx['as_of']) ?>;
    document.getElementById('itemOutflow').checked = Number(ci.is_outflow) === 1;
    document.getElementById('itemNotes').value = ci.notes || '';
    const modalEl = ensureStatementModalRoot('statementItemModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    ensureStatementModalRoot('createStatementModal');
    ensureStatementModalRoot('statementItemModal');
    syncCategoryOptions('current_asset');

    if (typeof Chart === 'undefined') return;

    const perfCanvas = document.getElementById('finPerfChart');
    if (perfCanvas) {
        new Chart(perfCanvas, {
            type: 'bar',
            data: {
                labels: ['Revenue', 'COGS', 'Gross Profit', 'OPEX', 'Net Profit', 'Operating CF', 'Closing Cash'],
                datasets: [{
                    label: <?= json_encode($cur) ?>,
                    data: [
                        <?= json_encode($pnl['total_revenue']) ?>,
                        <?= json_encode($pnl['total_cogs']) ?>,
                        <?= json_encode($pnl['gross_profit']) ?>,
                        <?= json_encode($pnl['total_opex']) ?>,
                        <?= json_encode($pnl['net_profit']) ?>,
                        <?= json_encode($cf['cfo']) ?>,
                        <?= json_encode($cf['closing_cash']) ?>
                    ],
                    backgroundColor: ['#10b981', '#f59e0b', '#059669', '#ef4444', '#047857', '#0ea5e9', '#14b8a6'],
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    const bsCanvas = document.getElementById('finStructureChart');
    if (bsCanvas) {
        new Chart(bsCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Current Assets', 'Non-Current Assets', 'Current Liabilities', 'Long-Term Liab.', 'Total Equity'],
                datasets: [{
                    data: [
                        <?= json_encode(max(0, $bs['total_current_assets'])) ?>,
                        <?= json_encode(max(0, $bs['total_non_current_assets'])) ?>,
                        <?= json_encode(max(0, $bs['total_current_liabilities'])) ?>,
                        <?= json_encode(max(0, $bs['total_non_current_liabilities'])) ?>,
                        <?= json_encode(max(0, $bs['total_equity'])) ?>
                    ],
                    backgroundColor: ['#10b981', '#0ea5e9', '#ef4444', '#f97316', '#8b5cf6'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
                }
            }
        });
    }
});
</script>
