<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Salary Management</h2>
        <p class="text-secondary mb-0 fs-sm">Track and manage employee salary payments across projects</p>
    </div>
    <button class="btn btn-success d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addSalaryModal">
        <i class="bi bi-plus-lg"></i>
        <span>Add Salary Payment</span>
    </button>
</div>

<!-- Salary Summary Card -->
<div class="row mb-4 fade-in stagger-item g-3">
    <div class="col-xl-4 col-md-6">
        <div class="custom-stat-card card-staff">
            <div class="stat-icon-wrapper icon-staff">
                <i class="bi bi-cash-coin fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-3 fw-bold text-success font-monospace">Rs <?= number_format($totalSalaryPaid, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">TOTAL SALARY PAID</div>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users">
                <i class="bi bi-people fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-3 fw-bold text-dark-title"><?= count($employeeSummary) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">EMPLOYEES PAID</div>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-md-12">
        <div class="custom-stat-card card-shifts">
            <div class="stat-icon-wrapper icon-shifts">
                <i class="bi bi-receipt fs-4"></i>
            </div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-3 fw-bold text-warning"><?= count($salaryRecords) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted" style="letter-spacing: 0.5px;">PAYMENT RECORDS</div>
            </div>
        </div>
    </div>
</div>

<!-- Employee Salary Summary -->
<?php if (!empty($employeeSummary)): ?>
<div class="audit-logs-card mb-4 fade-in">
    <div class="audit-card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box">
                <i class="bi bi-people-fill"></i>
            </div>
            <h5 class="header-title">Employee Salary Summary</h5>
        </div>
        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fw-semibold"><?= count($employeeSummary) ?> Employees</span>
    </div>
    <div class="audit-card-body">
        <div class="table-responsive">
            <table class="table custom-audit-table align-middle">
                <thead>
                    <tr>
                        <th>EMPLOYEE</th>
                        <th>POSITION</th>
                        <th>PAYMENTS</th>
                        <th>TOTAL PAID</th>
                        <th>LAST PAYMENT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employeeSummary as $emp): ?>
                        <tr>
                            <td class="col-user fw-bold"><?= e($emp['name']) ?></td>
                            <td class="col-timestamp"><?= e($emp['position'] ?: '—') ?></td>
                            <td>
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1 fw-bold"><?= e($emp['payment_count']) ?></span>
                            </td>
                            <td class="fw-bold fs-6 font-monospace text-success">Rs <?= number_format($emp['total_paid'], 2) ?></td>
                            <td class="col-timestamp"><?= $emp['last_payment_date'] ? date('M d, Y', strtotime($emp['last_payment_date'])) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- All Salary Records -->
<div class="audit-logs-card fade-in">
    <div class="audit-card-header d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box">
                <i class="bi bi-journal-text"></i>
            </div>
            <h5 class="header-title">Salary Payment History</h5>
        </div>
        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1.5 fw-semibold"><?= count($salaryRecords) ?> Records</span>
    </div>
    <div class="audit-card-body">
        <div class="table-responsive">
            <table class="table custom-audit-table align-middle">
                <thead>
                    <tr>
                        <th>DATE</th>
                        <th>EMPLOYEE</th>
                        <th>DESCRIPTION</th>
                        <th>PROJECT</th>
                        <th>AMOUNT</th>
                        <th>NOTES</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($salaryRecords)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No salary payments recorded yet. Click "Add Salary Payment" to get started.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($salaryRecords as $r): ?>
                            <tr>
                                <td class="col-timestamp fw-medium"><?= date('M d, Y', strtotime($r['record_date'])) ?></td>
                                <td class="col-user fw-bold"><?= e($r['staff_name'] ?: '—') ?></td>
                                <td><?= e($r['title']) ?></td>
                                <td class="col-timestamp"><?= e($r['project_name'] ?: '—') ?></td>
                                <td class="fw-bold fs-6 font-monospace text-danger">-Rs <?= number_format($r['amount'], 2) ?></td>
                                <td class="col-ip fs-xs"><?= e($r['notes'] ?: '—') ?></td>
                                <td class="text-end">
                                    <form action="<?= url("accountant/ledger/{$r['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this salary record?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Add Salary Payment -->
<div class="modal fade" id="addSalaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-cash-coin text-success me-2"></i>Add Salary Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('accountant/ledger/store') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="type" value="salary">

                    <div class="mb-3">
                        <label for="sal_user" class="form-label fs-xs fw-bold text-uppercase text-secondary">Employee <span class="text-danger">*</span></label>
                        <select name="user_id" id="sal_user" class="form-select" required>
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $emp): ?>
                                <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="sal_title" class="form-label fs-xs fw-bold text-uppercase text-secondary">Description <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="sal_title" name="title" placeholder="e.g. Monthly Salary - July 2026" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="sal_amount" class="form-label fs-xs fw-bold text-uppercase text-secondary">Amount (Rs) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="sal_amount" name="amount" placeholder="2500.00" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="sal_date" class="form-label fs-xs fw-bold text-uppercase text-secondary">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="sal_date" name="record_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="sal_project" class="form-label fs-xs fw-bold text-uppercase text-secondary">Associated Project</label>
                        <select name="project_id" id="sal_project" class="form-select">
                            <option value="">None / Company Level</option>
                            <?php foreach ($projects as $proj): ?>
                                <option value="<?= $proj['id'] ?>"><?= e($proj['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label for="sal_notes" class="form-label fs-xs fw-bold text-uppercase text-secondary">Notes</label>
                        <textarea class="form-control" id="sal_notes" name="notes" rows="2" placeholder="Optional notes..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4"><i class="bi bi-save me-1"></i> Record Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
