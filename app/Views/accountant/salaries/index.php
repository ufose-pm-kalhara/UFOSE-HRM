<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Salary Management</h2>
        <p class="text-secondary mb-0 fs-sm">Generate professional salary slips, track employee earnings, and manage payroll</p>
    </div>
    <button class="btn btn-success d-flex align-items-center gap-2 px-3 py-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#generateSalarySlipModal">
        <i class="bi bi-file-earmark-text-fill fs-5"></i>
        <span>Generate Salary Slip</span>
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
                        <th>DESCRIPTION / SLIP</th>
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
                                No salary payments recorded yet. Click "Generate Salary Slip" to get started.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($salaryRecords as $r): ?>
                            <tr>
                                <td class="col-timestamp fw-medium"><?= date('M d, Y', strtotime($r['record_date'])) ?></td>
                                <td class="col-user fw-bold"><?= e($r['staff_name'] ?: '—') ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($r['title']) ?></div>
                                    <?php if (!empty($r['slip_number'])): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace fs-xs">
                                            <?= e($r['slip_number']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-timestamp"><?= e($r['project_name'] ?: '—') ?></td>
                                <td class="fw-bold fs-6 font-monospace text-danger">-Rs <?= number_format($r['amount'], 2) ?></td>
                                <td class="col-ip fs-xs"><?= e($r['notes'] ?: '—') ?></td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <?php if (!empty($r['slip_id'])): ?>
                                            <a href="<?= url("accountant/salaries/slip/{$r['slip_id']}/preview") ?>" class="btn btn-sm btn-outline-info" title="Preview Salary Slip">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="<?= url("accountant/salaries/slip/{$r['slip_id']}/pdf") ?>" class="btn btn-sm btn-outline-success" title="Download Official PDF">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#editSalaryModal_<?= $r['id'] ?>" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        <?php endif; ?>
                                        <form action="<?= url("accountant/ledger/{$r['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete this salary record?');">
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

<!-- Modal: Generate Salary Slip -->
<div class="modal fade" id="generateSalarySlipModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom border-light-subtle">
                <h5 class="modal-title fw-bold text-dark-title d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-text-fill text-success fs-4"></i>
                    <span>Generate Professional Salary Slip</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= url('accountant/salaries/generate-slip') ?>" method="POST" id="salarySlipForm">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>

                    <!-- Employee & Period Selection -->
                    <div class="row g-3 mb-4 p-3 rounded-3" style="background: rgba(0, 230, 118, 0.04); border: 1px solid rgba(0, 230, 118, 0.15);">
                        <div class="col-md-5">
                            <label for="slip_user" class="form-label fs-xs fw-bold text-uppercase text-secondary">Employee <span class="text-danger">*</span></label>
                            <select name="user_id" id="slip_user" class="form-select" required>
                                <option value="">Select Employee</option>
                                <?php foreach ($employees as $emp): ?>
                                    <option value="<?= $emp['id'] ?>"><?= e($emp['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="pay_period" class="form-label fs-xs fw-bold text-uppercase text-secondary">Pay Period <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="pay_period" name="pay_period" value="<?= date('F Y') ?>" placeholder="e.g. August 2026" required>
                        </div>
                        <div class="col-md-3">
                            <label for="payment_date" class="form-label fs-xs fw-bold text-uppercase text-secondary">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="payment_date" name="payment_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- EARNINGS SECTION -->
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border border-success-subtle h-100" style="background: rgba(0, 200, 83, 0.02);">
                                <h6 class="fw-bold text-success border-bottom border-success-subtle pb-2 mb-3 d-flex align-items-center gap-1.5">
                                    <i class="bi bi-plus-circle-fill"></i>
                                    <span>Earnings Breakdown (Rs)</span>
                                </h6>

                                <div class="mb-2">
                                    <label class="form-label fs-xs fw-semibold text-secondary">Basic Salary <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-earning" name="basic_salary" id="basic_salary" placeholder="0.00" required>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-xs fw-semibold text-secondary">Housing Allowance</label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-earning" name="housing_allowance" id="housing_allowance" placeholder="0.00">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-xs fw-semibold text-secondary">Transport Allowance</label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-earning" name="transport_allowance" id="transport_allowance" placeholder="0.00">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-xs fw-semibold text-secondary">Meal Allowance</label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-earning" name="meal_allowance" id="meal_allowance" placeholder="0.00">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-xs fw-semibold text-secondary">Other Allowances</label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-earning" name="other_allowances" id="other_allowances" placeholder="0.00">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fs-xs fw-semibold text-secondary">Overtime Pay</label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-earning" name="overtime_pay" id="overtime_pay" placeholder="0.00">
                                </div>

                                <div class="p-2.5 rounded bg-success-subtle d-flex justify-content-between align-items-center">
                                    <span class="fs-xs fw-bold text-success text-uppercase">Gross Earnings</span>
                                    <span class="fw-bold fs-6 font-monospace text-success" id="calc_gross">Rs 0.00</span>
                                </div>
                            </div>
                        </div>

                        <!-- DEDUCTIONS SECTION -->
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border border-danger-subtle h-100" style="background: rgba(239, 68, 68, 0.02);">
                                <h6 class="fw-bold text-danger border-bottom border-danger-subtle pb-2 mb-3 d-flex align-items-center gap-1.5">
                                    <i class="bi bi-dash-circle-fill"></i>
                                    <span>Deductions (Rs)</span>
                                </h6>

                                <div class="mb-2">
                                    <label class="form-label fs-xs fw-semibold text-secondary">EPF Contribution</label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-deduction" name="epf_deduction" id="epf_deduction" placeholder="0.00">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-xs fw-semibold text-secondary">Tax / PAYE Deduction</label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-deduction" name="tax_deduction" id="tax_deduction" placeholder="0.00">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fs-xs fw-semibold text-secondary">Loan / Salary Advance</label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-deduction" name="loan_deduction" id="loan_deduction" placeholder="0.00">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fs-xs fw-semibold text-secondary">Other Deductions</label>
                                    <input type="number" step="0.01" min="0" class="form-control calc-deduction" name="other_deductions" id="other_deductions" placeholder="0.00">
                                </div>

                                <div class="p-2.5 rounded bg-danger-subtle d-flex justify-content-between align-items-center mt-auto">
                                    <span class="fs-xs fw-bold text-danger text-uppercase">Total Deductions</span>
                                    <span class="fw-bold fs-6 font-monospace text-danger" id="calc_deductions">Rs 0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Associated Project & Notes -->
                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label for="slip_project" class="form-label fs-xs fw-bold text-uppercase text-secondary">Associated Project</label>
                            <select name="project_id" id="slip_project" class="form-select">
                                <option value="">None / Company Level</option>
                                <?php foreach ($projects as $proj): ?>
                                    <option value="<?= $proj['id'] ?>"><?= e($proj['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="slip_notes" class="form-label fs-xs fw-bold text-uppercase text-secondary">Notes / Remarks</label>
                            <input type="text" class="form-control" id="slip_notes" name="notes" placeholder="Optional notes for payslip...">
                        </div>
                    </div>

                    <!-- Net Pay Banner -->
                    <div class="p-3 rounded-3 mt-4 d-flex justify-content-between align-items-center text-white" style="background: linear-gradient(135deg, #008000 0%, #00e676 100%);">
                        <div>
                            <span class="text-uppercase fs-xs fw-bold text-dark-title" style="letter-spacing: 0.5px;">Net Salary Payable</span>
                            <div class="fs-xs opacity-75 d-none d-sm-block">Gross Earnings minus Total Deductions</div>
                        </div>
                        <div class="fs-4 font-monospace fw-bold text-dark" id="calc_net" style="color: #000000 !important;">Rs 0.00</div>
                    </div>

                </div>
                <div class="modal-footer border-top border-light-subtle">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4 shadow-sm"><i class="bi bi-file-earmark-pdf me-1.5"></i> Generate & Preview Slip</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    function updateCalculations() {
        let gross = 0;
        document.querySelectorAll('.calc-earning').forEach(input => {
            gross += parseFloat(input.value) || 0;
        });

        let deductions = 0;
        document.querySelectorAll('.calc-deduction').forEach(input => {
            deductions += parseFloat(input.value) || 0;
        });

        let net = Math.max(0, gross - deductions);

        document.getElementById('calc_gross').textContent = 'Rs ' + gross.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        document.getElementById('calc_deductions').textContent = 'Rs ' + deductions.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        document.getElementById('calc_net').textContent = 'Rs ' + net.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    document.querySelectorAll('.calc-earning, .calc-deduction').forEach(input => {
        input.addEventListener('input', updateCalculations);
    });
});
</script>

<!-- Edit Salary Modals -->
<?php if (!empty($salaryRecords)): ?>
    <?php foreach ($salaryRecords as $r): ?>
        <div class="modal fade" id="editSalaryModal_<?= $r['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header border-bottom border-light-subtle">
                        <h5 class="modal-title fw-bold text-dark-title"><i class="bi bi-pencil-square text-success me-2"></i>Edit Salary Payment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="<?= url("accountant/ledger/{$r['id']}/update") ?>" method="POST">
                        <div class="modal-body p-4">
                            <?= csrf_field() ?>
                            <input type="hidden" name="type" value="salary">
                            <input type="hidden" name="redirect_to" value="<?= url('accountant/salaries') ?>">

                            <div class="mb-3">
                                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Employee <span class="text-danger">*</span></label>
                                <select name="user_id" class="form-select" required>
                                    <option value="">Select Employee</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= $emp['id'] ?>" <?= ($r['user_id'] ?? '') == $emp['id'] ? 'selected' : '' ?>><?= e($emp['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Description <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="title" value="<?= e($r['title']) ?>" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Amount (Rs) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" class="form-control" name="amount" value="<?= e($r['amount']) ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Payment Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="record_date" value="<?= e($r['record_date']) ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Associated Project</label>
                                <select name="project_id" class="form-select">
                                    <option value="">None / Company Level</option>
                                    <?php foreach ($projects as $proj): ?>
                                        <option value="<?= $proj['id'] ?>" <?= ($r['project_id'] ?? '') == $proj['id'] ? 'selected' : '' ?>><?= e($proj['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-2">
                                <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Notes</label>
                                <textarea class="form-control" name="notes" rows="2"><?= e($r['notes']) ?></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-top border-light-subtle">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i> Update Payment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
