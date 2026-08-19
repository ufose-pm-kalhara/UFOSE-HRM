<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Financial Accounting Ledger</h2>
        <p class="text-secondary mb-0 fs-sm">Record employee salaries, project allocations, operational expenses, and profits</p>
    </div>
    <button class="btn btn-success d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createRecordModal">
        <i class="bi bi-plus-lg"></i>
        <span>Add Accounting Record</span>
    </button>
</div>

<!-- Filters Card -->
<div class="audit-logs-card mb-4 fade-in">
    <div class="audit-card-header">
        <div class="header-icon-box">
            <i class="bi bi-funnel"></i>
        </div>
        <h5 class="header-title">Filter Ledger Entries</h5>
    </div>
    <div class="audit-card-body p-4">
        <form action="<?= url('accountant/ledger') ?>" method="GET" class="row g-3 align-items-end">
            <div class="col-md-8">
                <label for="type" class="form-label fs-xs fw-bold text-uppercase text-secondary">Entry Type</label>
                <select name="type" id="type" class="form-select">
                    <option value="">All Entry Types</option>
                    <option value="salary" <?= $typeFilter === 'salary' ? 'selected' : '' ?>>Staff Salaries</option>
                    <option value="expense" <?= $typeFilter === 'expense' ? 'selected' : '' ?>>Operational Expenses</option>
                    <option value="allocation" <?= $typeFilter === 'allocation' ? 'selected' : '' ?>>Company Allocations</option>
                    <option value="profit_entry" <?= $typeFilter === 'profit_entry' ? 'selected' : '' ?>>Profit Entries</option>
                    <option value="income" <?= $typeFilter === 'income' ? 'selected' : '' ?>>Client Incomes</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1 py-2"><i class="bi bi-funnel me-1"></i> Filter</button>
                <?php if ($typeFilter): ?>
                    <a href="<?= url('accountant/ledger') ?>" class="btn btn-outline-secondary py-2" title="Reset Filters"><i class="bi bi-x-circle"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Ledger Table Card -->
<div class="audit-logs-card fade-in">
    <div class="audit-card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box">
                <i class="bi bi-journal-check"></i>
            </div>
            <h5 class="header-title">Financial Records</h5>
        </div>
        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1.5 fw-semibold"><?= count($records) ?> Total Records</span>
    </div>
    <div class="audit-card-body">
        <div class="table-responsive">
            <table class="table custom-audit-table align-middle">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>TITLE & TYPE</th>
                        <th>PROJECT</th>
                        <th>RECIPIENT / STAFF</th>
                        <th>AMOUNT</th>
                        <th>NOTES</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No financial records found matching criteria.</td>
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
                                <td class="col-timestamp"><?= e($r['project_name'] ?: '—') ?></td>
                                <td class="col-timestamp"><?= e($r['staff_name'] ?: '—') ?></td>
                                <td class="fw-bold fs-6 font-monospace <?= in_array($r['type'], ['expense', 'salary']) ? 'text-danger' : 'text-success' ?>">
                                    <?= in_array($r['type'], ['expense', 'salary']) ? '-' : '+' ?>Rs <?= number_format($r['amount'], 2) ?>
                                </td>
                                <td class="col-ip fs-xs"><?= e($r['notes'] ?: '—') ?></td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#editRecordModal_<?= $r['id'] ?>" title="Edit">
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

<!-- Modal: Create Record -->
<div class="modal fade" id="createRecordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-cash-coin text-success me-2"></i>Add Accounting Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('accountant/ledger/store') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="rec_title" class="form-label fs-xs fw-bold text-uppercase text-secondary">Title / Description</label>
                        <input type="text" class="form-control" id="rec_title" name="title" placeholder="e.g. Monthly Salary Payment or Server Hosting Fee" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="rec_type" class="form-label fs-xs fw-bold text-uppercase text-secondary">Record Type</label>
                            <select name="type" id="rec_type" class="form-select" required>
                                <option value="salary">Salary Payment</option>
                                <option value="expense">Operational Expense</option>
                                <option value="allocation">Company Allocation</option>
                                <option value="profit_entry">Profit Entry</option>
                                <option value="income">Client Income</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="rec_amount" class="form-label fs-xs fw-bold text-uppercase text-secondary">Amount (Rs)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="rec_amount" name="amount" placeholder="2500.00" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="rec_project" class="form-label fs-xs fw-bold text-uppercase text-secondary">Associated Project</label>
                            <select name="project_id" id="rec_project" class="form-select">
                                <option value="">None / Company Level</option>
                                <?php foreach ($projects as $proj): ?>
                                    <option value="<?= $proj['id'] ?>"><?= e($proj['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="rec_user" class="form-label fs-xs fw-bold text-uppercase text-secondary">Associated Staff (For Salary)</label>
                            <select name="user_id" id="rec_user" class="form-select">
                                <option value="">None</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="rec_date" class="form-label fs-xs fw-bold text-uppercase text-secondary">Record Date</label>
                        <input type="date" class="form-control" id="rec_date" name="record_date" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="mb-2">
                        <label for="rec_notes" class="form-label fs-xs fw-bold text-uppercase text-secondary">Notes / Comments</label>
                        <textarea class="form-control" id="rec_notes" name="notes" rows="2" placeholder="Optional notes..."></textarea>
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
        <div class="modal fade" id="editRecordModal_<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header border-bottom border-light-subtle">
                        <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-pencil-square text-success me-2"></i>Edit Record</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="<?= url("accountant/ledger/{$r['id']}/update") ?>" method="POST">
                        <div class="modal-body p-4">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Title / Description</label>
                                <input type="text" class="form-control" name="title" value="<?= e($r['title']) ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Record Type</label>
                                    <select name="type" class="form-select" required>
                                        <option value="salary" <?= $r['type'] === 'salary' ? 'selected' : '' ?>>Salary Payment</option>
                                        <option value="expense" <?= $r['type'] === 'expense' ? 'selected' : '' ?>>Operational Expense</option>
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
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Associated Project</label>
                                    <select name="project_id" class="form-select">
                                        <option value="">None / Company Level</option>
                                        <?php foreach ($projects as $proj): ?>
                                            <option value="<?= $proj['id'] ?>" <?= ($r['project_id'] ?? '') == $proj['id'] ? 'selected' : '' ?>><?= e($proj['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Associated Staff</label>
                                    <select name="user_id" class="form-select">
                                        <option value="">None</option>
                                        <?php foreach ($employees as $emp): ?>
                                            <option value="<?= $emp['id'] ?>" <?= ($r['user_id'] ?? '') == $emp['id'] ? 'selected' : '' ?>><?= e($emp['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Record Date</label>
                                <input type="date" class="form-control" name="record_date" value="<?= e($r['record_date']) ?>" required>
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
