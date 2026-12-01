<!-- Hero Banner with Fozzy Bot -->
<div class="row mb-4 fade-in">
    <div class="col-12">
        <div class="hr-hero-banner hr-hero-banner--full hr-hero-banner--centered-bot">
            <div class="hr-hero-bg-wrap">
                <img src="<?= asset('img/welcomebg.png') ?>" alt="" class="hr-hero-bg-photo">
            </div>

            <div class="hr-hero-left">
                <div class="hr-greeting-pill">
                    <span class="hr-pill-icon" id="timeGreetingIcon">☀️</span>
                    <span><span id="timeGreetingText">Good Morning</span>, <?= e(auth()['name'] ?? 'Accountant') ?> 👋</span>
                </div>

                <h1 class="hr-hero-title">
                    Welcome to
                    <span class="hr-brand-accent">Accounting Control</span>
                </h1>

                <p class="hr-hero-subtitle">
                    Manage project budgets, staff salaries, company allocations, expenses, and profit entries with real-time financial tracking.
                </p>
            </div>

            <?php
            $fozzyWelcomeSub = 'Welcome to Accounting Control';
            include dirname(__DIR__) . '/partials/fozzy_hero_robot.php';
            ?>
        </div>
    </div>
</div>

<!-- Financial Summary Stat Cards -->
<div class="row mb-4 fade-in stagger-item g-3">
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-folder-check fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-3 fw-bold text-dark-title"><?= e($totalProjects) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">TOTAL PROJECTS</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-staff">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-wallet2 fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-4 fw-bold text-success">Rs <?= number_format($totalBudget, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">TOTAL BUDGET</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-shifts">
            <div class="stat-icon-wrapper icon-shifts">
                <i class="bi bi-cash-stack fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-4 fw-bold text-warning">Rs <?= number_format($totalSalaries + $totalExpenses, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">EXPENSES & SALARIES</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-pending">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-graph-up-arrow fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-4 fw-bold text-info">Rs <?= number_format($totalProfits, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">TOTAL PROFIT/INCOME</div>
            </div>
        </div>
    </div>
</div>

<!-- Ledger Records Card -->
<div class="row fade-in">
    <div class="col-12">
        <div class="audit-logs-card">
            <div class="audit-card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="header-icon-box">
                        <i class="bi bi-journal-text"></i>
                    </div>
                    <h5 class="header-title">Recent Accounting Entries</h5>
                </div>
                <a href="<?= url('accountant/ledger') ?>" class="btn btn-sm btn-success">View All Ledger Entries</a>
            </div>
            <div class="audit-card-body">
                <div class="table-responsive">
                    <table class="table custom-audit-table align-middle">
                        <thead>
                            <tr>
                                <th>DATE</th>
                                <th>TITLE & TYPE</th>
                                <th>PROJECT</th>
                                <th>STAFF</th>
                                <th>AMOUNT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentRecords)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">No financial entries logged yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentRecords as $rec): ?>
                                    <tr>
                                        <td class="col-timestamp"><?= date('M d, Y', strtotime($rec['record_date'])) ?></td>
                                        <td>
                                            <div class="col-user fw-bold"><?= e($rec['title']) ?></div>
                                            <span class="badge <?= $rec['type'] === 'salary' ? 'bg-info-subtle text-info border border-info-subtle' : ($rec['type'] === 'expense' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle') ?> fs-xs fw-bold text-uppercase px-2.5 py-1">
                                                <?= e(ucfirst($rec['type'])) ?>
                                            </span>
                                        </td>
                                        <td class="col-timestamp"><?= e($rec['project_name'] ?: '—') ?></td>
                                        <td class="col-timestamp"><?= e($rec['staff_name'] ?: '—') ?></td>
                                        <td class="fw-bold fs-6 font-monospace <?= in_array($rec['type'], ['expense', 'salary']) ? 'text-danger' : 'text-success' ?>">
                                            <?= in_array($rec['type'], ['expense', 'salary']) ? '-' : '+' ?>Rs <?= number_format($rec['amount'], 2) ?>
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

<?php include dirname(__DIR__) . '/partials/fozzy_chat_popup.php'; ?>
