<!-- Project Header -->
<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 fs-xs">
                <li class="breadcrumb-item"><a href="<?= url('accountant/projects') ?>" class="text-success">Projects</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($project['name']) ?></li>
            </ol>
        </nav>
        <h2 class="h4 mb-1 fw-bold text-dark-title"><?= e($project['name']) ?></h2>
        <p class="text-secondary mb-0 fs-sm">
            Client: <b><?= e($project['client_name'] ?: 'Internal Company') ?></b>
            <span class="badge bg-<?= $project['status'] === 'active' ? 'success' : ($project['status'] === 'completed' ? 'info' : 'warning') ?> ms-2 text-capitalize"><?= e($project['status']) ?></span>
        </p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-success d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createProjectRecordModal">
            <i class="bi bi-plus-lg"></i>
            <span>Add Entry</span>
        </button>
        <a href="<?= url("accountant/projects/{$project['id']}/edit") ?>" class="btn btn-outline-success d-flex align-items-center gap-2">
            <i class="bi bi-pencil-square"></i>
            <span>Edit Project</span>
        </a>
        <form action="<?= url("accountant/projects/{$project['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this project and ALL associated financial records? This action cannot be undone.');">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-danger d-flex align-items-center gap-2">
                <i class="bi bi-trash3"></i>
                <span>Delete</span>
            </button>
        </form>
    </div>
</div>

<!-- Financial Summary Cards -->
<div class="row mb-4 fade-in stagger-item g-3">
    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-wallet2"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number">Rs <?= number_format($project['budget'], 2) ?></div>
                <div class="stat-label">ALLOCATED BUDGET</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-shifts">
            <div class="stat-icon-wrapper icon-shifts">
                <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number">Rs <?= number_format($totalExpenses, 2) ?></div>
                <div class="stat-label">EXPENSES</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-staff">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-cash-coin"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number">Rs <?= number_format($totalSalaries, 2) ?></div>
                <div class="stat-label">SALARIES</div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="custom-stat-card card-pending">
            <div class="stat-icon-wrapper icon-pending">
                <i class="bi bi-graph-up-arrow"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number">Rs <?= number_format($totalIncome, 2) ?></div>
                <div class="stat-label">INCOME / PROFIT</div>
            </div>
        </div>
    </div>
</div>

<!-- Budget Breakdown -->
<div class="row mb-4 fade-in g-3">
    <div class="col-lg-4">
        <div class="audit-logs-card h-100 p-4">
            <h5 class="fw-bold text-dark-title mb-4"><i class="bi bi-pie-chart text-success me-2"></i>Budget Breakdown</h5>

            <?php
                $spent = $totalExpenses + $totalSalaries;
                $remaining = $project['budget'] - $spent;
                $usagePercent = $project['budget'] > 0 ? min(100, round(($spent / $project['budget']) * 100, 1)) : 0;
                $barColor = $usagePercent > 90 ? 'bg-danger' : ($usagePercent > 70 ? 'bg-warning' : 'bg-success');
            ?>

            <div class="mb-3">
                <div class="d-flex justify-content-between fs-xs mb-1">
                    <span class="text-muted">Budget Used</span>
                    <span class="fw-bold"><?= $usagePercent ?>%</span>
                </div>
                <div class="progress" style="height: 10px; border-radius: 5px;">
                    <div class="progress-bar <?= $barColor ?>" role="progressbar" style="width: <?= $usagePercent ?>%" aria-valuenow="<?= $usagePercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>

            <div class="border-top border-light-subtle pt-3 mt-3">
                <div class="d-flex justify-content-between mb-2 fs-sm">
                    <span class="text-muted"><i class="bi bi-circle-fill text-danger me-1 fs-xs"></i> Expenses</span>
                    <span class="fw-bold text-danger font-monospace">Rs <?= number_format($totalExpenses, 2) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 fs-sm">
                    <span class="text-muted"><i class="bi bi-circle-fill text-info me-1 fs-xs"></i> Salaries</span>
                    <span class="fw-bold text-info font-monospace">Rs <?= number_format($totalSalaries, 2) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 fs-sm">
                    <span class="text-muted"><i class="bi bi-circle-fill text-primary me-1 fs-xs"></i> Allocations</span>
                    <span class="fw-bold text-primary font-monospace">Rs <?= number_format($totalAllocations, 2) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2 fs-sm">
                    <span class="text-muted"><i class="bi bi-circle-fill text-success me-1 fs-xs"></i> Income</span>
                    <span class="fw-bold text-success font-monospace">Rs <?= number_format($totalIncome, 2) ?></span>
                </div>
            </div>

            <div class="border-top border-light-subtle pt-3 mt-3">
                <div class="d-flex justify-content-between fs-sm">
                    <span class="fw-bold text-dark-title">Remaining Balance</span>
                    <span class="fw-bold font-monospace <?= $remaining >= 0 ? 'text-success' : 'text-danger' ?> fs-5">Rs <?= number_format($remaining, 2) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="audit-logs-card h-100 p-4">
            <h5 class="fw-bold text-dark-title mb-4"><i class="bi bi-info-circle text-success me-2"></i>Project Details</h5>
            <div class="row g-3">
                <div class="col-sm-6">
                    <div class="bg-body-tertiary rounded-3 p-3">
                        <div class="fs-xs text-muted text-uppercase fw-bold mb-1">Project Name</div>
                        <div class="fw-semibold"><?= e($project['name']) ?></div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="bg-body-tertiary rounded-3 p-3">
                        <div class="fs-xs text-muted text-uppercase fw-bold mb-1">Client Name</div>
                        <div class="fw-semibold"><?= e($project['client_name'] ?: 'Internal Company') ?></div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="bg-body-tertiary rounded-3 p-3">
                        <div class="fs-xs text-muted text-uppercase fw-bold mb-1">Start Date</div>
                        <div class="fw-semibold"><?= $project['start_date'] ? date('M d, Y', strtotime($project['start_date'])) : 'Not set' ?></div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="bg-body-tertiary rounded-3 p-3">
                        <div class="fs-xs text-muted text-uppercase fw-bold mb-1">End Date</div>
                        <div class="fw-semibold"><?= $project['end_date'] ? date('M d, Y', strtotime($project['end_date'])) : 'Not set' ?></div>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="bg-body-tertiary rounded-3 p-3">
                        <div class="fs-xs text-muted text-uppercase fw-bold mb-1">Status</div>
                        <span class="badge bg-<?= $project['status'] === 'active' ? 'success' : ($project['status'] === 'completed' ? 'info' : ($project['status'] === 'on_hold' ? 'warning' : 'secondary')) ?> text-capitalize px-3 py-2"><?= e($project['status']) ?></span>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="bg-body-tertiary rounded-3 p-3">
                        <div class="fs-xs text-muted text-uppercase fw-bold mb-1">Created</div>
                        <div class="fw-semibold"><?= date('M d, Y', strtotime($project['created_at'])) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Project Financial Records Table -->
<div class="audit-logs-card fade-in">
    <div class="audit-card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box">
                <i class="bi bi-journal-check"></i>
            </div>
            <h5 class="header-title">Project Financial Records</h5>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-secondary"><?= count($records) ?> Records</span>
            <button class="btn btn-sm btn-success d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#createProjectRecordModal">
                <i class="bi bi-plus-lg"></i>
                <span>Add Record</span>
            </button>
        </div>
    </div>
    <div class="audit-card-body">
        <div class="table-responsive">
            <table class="table custom-audit-table align-middle">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>TITLE & TYPE</th>
                        <th>STAFF</th>
                        <th>AMOUNT</th>
                        <th>NOTES</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No financial records found for this project.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($records as $r): ?>
                            <tr>
                                <td class="col-timestamp fw-medium"><?= date('M d, Y', strtotime($r['record_date'])) ?></td>
                                <td>
                                    <div class="col-user fw-bold"><?= e($r['title']) ?></div>
                                    <span class="badge <?= $r['type'] === 'salary' ? 'bg-info-subtle text-info border border-info-subtle' : ($r['type'] === 'expense' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-success-subtle text-success border border-success-subtle') ?> fs-xs fw-bold text-uppercase px-2.5 py-1">
                                        <?= e(ucfirst($r['type'])) ?>
                                    </span>
                                </td>
                                <td class="col-timestamp"><?= e($r['staff_name'] ?: '—') ?></td>
                                <td class="fw-bold fs-6 font-monospace <?= in_array($r['type'], ['expense', 'salary']) ? 'text-danger' : 'text-success' ?>">
                                    <?= in_array($r['type'], ['expense', 'salary']) ? '-' : '+' ?>Rs <?= number_format($r['amount'], 2) ?>
                                </td>
                                <td class="col-ip fs-xs"><?= e($r['notes'] ?: '—') ?></td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#editProjectRecordModal_<?= $r['id'] ?>" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form action="<?= url("accountant/ledger/{$r['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this accounting record?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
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

<!-- Modal: Add Record for this Project -->
<div class="modal fade" id="createProjectRecordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-cash-coin text-success me-2"></i>Add Financial Record for <?= e($project['name']) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('accountant/ledger/store') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
                    <input type="hidden" name="redirect_to" value="<?= url("accountant/projects/{$project['id']}") ?>">

                    <div class="mb-3">
                        <label for="p_rec_title" class="form-label fs-xs fw-bold text-uppercase text-secondary">Title / Description</label>
                        <input type="text" class="form-control" id="p_rec_title" name="title" placeholder="e.g. Server Cost, Development Expense, or Salary" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="p_rec_type" class="form-label fs-xs fw-bold text-uppercase text-secondary">Record Type</label>
                            <select name="type" id="p_rec_type" class="form-select" required>
                                <option value="expense">Operational Expense</option>
                                <option value="salary">Staff Salary</option>
                                <option value="allocation">Company Allocation</option>
                                <option value="profit_entry">Profit Entry</option>
                                <option value="income">Client Income</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="p_rec_amount" class="form-label fs-xs fw-bold text-uppercase text-secondary">Amount (Rs)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="p_rec_amount" name="amount" placeholder="2500.00" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="p_rec_user" class="form-label fs-xs fw-bold text-uppercase text-secondary">Associated Staff (Optional)</label>
                            <select name="user_id" id="p_rec_user" class="form-select">
                                <option value="">None</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="p_rec_date" class="form-label fs-xs fw-bold text-uppercase text-secondary">Record Date</label>
                            <input type="date" class="form-control" id="p_rec_date" name="record_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label for="p_rec_notes" class="form-label fs-xs fw-bold text-uppercase text-secondary">Notes / Comments</label>
                        <textarea class="form-control" id="p_rec_notes" name="notes" rows="2" placeholder="Optional notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-save me-1"></i> Save Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modals (one per record) -->
<?php if (!empty($records)): ?>
    <?php foreach ($records as $r): ?>
        <div class="modal fade" id="editProjectRecordModal_<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header border-bottom border-light-subtle">
                        <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-pencil-square text-success me-2"></i>Edit Record</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="<?= url("accountant/ledger/{$r['id']}/update") ?>" method="POST">
                        <div class="modal-body p-4">
                            <?= csrf_field() ?>
                            <input type="hidden" name="project_id" value="<?= $project['id'] ?>">
                            <input type="hidden" name="redirect_to" value="<?= url("accountant/projects/{$project['id']}") ?>">

                            <div class="mb-3">
                                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Title / Description</label>
                                <input type="text" class="form-control" name="title" value="<?= e($r['title']) ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Record Type</label>
                                    <select name="type" class="form-select" required>
                                        <option value="expense" <?= $r['type'] === 'expense' ? 'selected' : '' ?>>Operational Expense</option>
                                        <option value="salary" <?= $r['type'] === 'salary' ? 'selected' : '' ?>>Staff Salary</option>
                                        <option value="allocation" <?= $r['type'] === 'allocation' ? 'selected' : '' ?>>Company Allocation</option>
                                        <option value="profit_entry" <?= $r['type'] === 'profit_entry' ? 'selected' : '' ?>>Profit Entry</option>
                                        <option value="income" <?= $r['type'] === 'income' ? 'selected' : '' ?>>Client Income</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Amount (Rs)</label>
                                    <input type="number" step="0.01" min="0" class="form-control" name="amount" value="<?= e($r['amount']) ?>" required>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Associated Staff</label>
                                    <select name="user_id" class="form-select">
                                        <option value="">None</option>
                                        <?php foreach ($employees as $emp): ?>
                                            <option value="<?= $emp['id'] ?>" <?= ($r['user_id'] ?? '') == $emp['id'] ? 'selected' : '' ?>><?= e($emp['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Record Date</label>
                                    <input type="date" class="form-control" name="record_date" value="<?= e($r['record_date']) ?>" required>
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Notes / Comments</label>
                                <textarea class="form-control" name="notes" rows="2"><?= e($r['notes']) ?></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-top border-light-subtle">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i> Update Entry</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
