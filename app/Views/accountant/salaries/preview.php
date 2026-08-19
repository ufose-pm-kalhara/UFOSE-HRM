<div class="d-flex justify-content-between align-items-center mb-4 fade-in">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 fs-xs">
                <li class="breadcrumb-item"><a href="<?= url('accountant/salaries') ?>" class="text-success">Salary Management</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($slip['slip_number']) ?></li>
            </ol>
        </nav>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Salary Slip Preview</h2>
        <p class="text-secondary mb-0 fs-sm">Official payslip for <?= e($slip['employee_name']) ?> (Period: <?= e($slip['pay_period']) ?>)</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('accountant/salaries') ?>" class="btn btn-outline-secondary d-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i>
            <span>Back to Salaries</span>
        </a>
        <a href="<?= url("accountant/salaries/slip/{$slip['id']}/pdf") ?>" class="btn btn-success d-flex align-items-center gap-2 px-4 shadow-sm">
            <i class="bi bi-file-earmark-pdf-fill"></i>
            <span>Download Official PDF</span>
        </a>
    </div>
</div>

<!-- Payslip Card Container -->
<div class="row justify-content-center fade-in">
    <div class="col-lg-10">
        <div class="card border-0 shadow-lg p-4 p-md-5" style="background: #ffffff !important; color: #1e293b !important; border-radius: 16px; border: 1px solid #e2e8f0 !important;">
            
            <!-- Header Section -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center border-bottom border-light-subtle pb-4 mb-4">
                <div class="mb-3 mb-md-0">
                    <img src="<?= asset('img/ufose logo.png') ?>" alt="UFOSE Software Logo" style="max-height: 55px;" class="img-fluid mb-2">
                    <div class="fs-xs text-muted">UFOSE Software — Human Resource Management System</div>
                </div>
                <div class="text-md-end">
                    <span class="badge bg-success-subtle text-success border border-success-subtle fs-6 px-3 py-1.5 fw-bold text-uppercase mb-2 d-inline-block">Official Payslip</span>
                    <div class="font-monospace fw-bold fs-5 text-dark"><?= e($slip['slip_number']) ?></div>
                    <div class="fs-xs text-muted">Pay Period: <b class="text-dark"><?= e($slip['pay_period']) ?></b></div>
                    <div class="fs-xs text-muted">Payment Date: <b><?= date('M d, Y', strtotime($slip['payment_date'])) ?></b></div>
                </div>
            </div>

            <!-- Employee Info Block -->
            <div class="p-3 mb-4 rounded-3" style="background: #f8faf8; border: 1px solid #e2e8f0;">
                <div class="row g-3">
                    <div class="col-md-6 col-lg-3">
                        <div class="fs-xs text-uppercase text-muted fw-bold mb-1">Employee Name</div>
                        <div class="fw-bold text-dark fs-6"><?= e($slip['employee_name']) ?></div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="fs-xs text-uppercase text-muted fw-bold mb-1">Designation / Role</div>
                        <div class="fw-semibold text-secondary"><?= e($slip['employee_position'] ?: 'Software Developer') ?></div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="fs-xs text-uppercase text-muted fw-bold mb-1">Email Address</div>
                        <div class="fw-medium text-secondary fs-xs"><?= e($slip['employee_email']) ?></div>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <div class="fs-xs text-uppercase text-muted fw-bold mb-1">Contact Phone</div>
                        <div class="fw-medium text-secondary fs-xs"><?= e($slip['employee_phone'] ?: 'N/A') ?></div>
                    </div>
                </div>
            </div>

            <!-- Earnings & Deductions Tables -->
            <div class="row g-4 mb-4">
                <!-- Earnings Column -->
                <div class="col-md-6">
                    <div class="border rounded-3 overflow-hidden" style="border-color: var(--border-color) !important;">
                        <div class="px-3 py-2 bg-success-subtle border-bottom border-success-subtle d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-success"><i class="bi bi-arrow-up-circle-fill me-1.5"></i>Earnings</h6>
                            <span class="fs-xs text-uppercase fw-semibold text-success">Amount (Rs)</span>
                        </div>
                        <table class="table table-sm custom-audit-table mb-0">
                            <tbody>
                                <tr>
                                    <td class="ps-3 text-secondary">Basic Salary</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['basic_salary'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 text-secondary">Housing Allowance</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['housing_allowance'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 text-secondary">Transport Allowance</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['transport_allowance'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 text-secondary">Meal Allowance</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['meal_allowance'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 text-secondary">Other Allowances</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['other_allowances'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 text-secondary">Overtime Pay</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['overtime_pay'], 2) ?></td>
                                </tr>
                                <tr class="table-light fw-bold">
                                    <td class="ps-3 text-dark-title">Total Gross Earnings</td>
                                    <td class="pe-3 text-end font-monospace text-success fs-6">Rs <?= number_format($slip['gross_salary'], 2) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Deductions Column -->
                <div class="col-md-6">
                    <div class="border rounded-3 overflow-hidden" style="border-color: var(--border-color) !important;">
                        <div class="px-3 py-2 bg-danger-subtle border-bottom border-danger-subtle d-flex justify-content-between align-items-center">
                            <h6 class="mb-0 fw-bold text-danger"><i class="bi bi-arrow-down-circle-fill me-1.5"></i>Deductions</h6>
                            <span class="fs-xs text-uppercase fw-semibold text-danger">Amount (Rs)</span>
                        </div>
                        <table class="table table-sm custom-audit-table mb-0">
                            <tbody>
                                <tr>
                                    <td class="ps-3 text-secondary">EPF Contribution</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['epf_deduction'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 text-secondary">Tax / PAYE Deduction</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['tax_deduction'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 text-secondary">Loan / Salary Advance</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['loan_deduction'], 2) ?></td>
                                </tr>
                                <tr>
                                    <td class="ps-3 text-secondary">Other Deductions</td>
                                    <td class="pe-3 text-end font-monospace fw-semibold">Rs <?= number_format($slip['other_deductions'], 2) ?></td>
                                </tr>
                                <tr><td class="ps-3 text-muted">&nbsp;</td><td class="pe-3">&nbsp;</td></tr>
                                <tr><td class="ps-3 text-muted">&nbsp;</td><td class="pe-3">&nbsp;</td></tr>
                                <tr class="table-light fw-bold">
                                    <td class="ps-3 text-dark-title">Total Deductions</td>
                                    <td class="pe-3 text-end font-monospace text-danger fs-6">Rs <?= number_format($slip['total_deductions'], 2) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Net Salary Payable Banner -->
            <div class="p-4 rounded-3 mb-4 d-flex justify-content-between align-items-center text-white" style="background: linear-gradient(135deg, #008000 0%, #00e676 100%); shadow: var(--shadow-md);">
                <div>
                    <div class="text-uppercase fs-xs fw-bold text-dark-title" style="letter-spacing: 1px; opacity: 0.85;">Net Salary Payable</div>
                    <div class="fs-xs opacity-75 d-none d-sm-block">Calculated as (Gross Earnings – Total Deductions)</div>
                </div>
                <div class="fs-2 font-monospace fw-bold text-dark" style="color: #000000 !important;">
                    Rs <?= number_format($slip['net_salary'], 2) ?>
                </div>
            </div>

            <?php if (!empty($slip['notes'])): ?>
                <div class="mb-4">
                    <label class="fs-xs fw-bold text-uppercase text-secondary">Notes & Additional Information</label>
                    <div class="p-3 bg-body-tertiary rounded-3 fs-sm text-secondary border">
                        <?= e($slip['notes']) ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Signatures Section -->
            <div class="row pt-5 mt-3 text-center text-muted fs-xs">
                <div class="col-6">
                    <div class="border-top pt-2 w-75 mx-auto border-secondary-subtle">
                        <div class="fw-bold text-dark-title">Authorized Finance Officer</div>
                        <div>UFOSE Finance Department</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="border-top pt-2 w-75 mx-auto border-secondary-subtle">
                        <div class="fw-bold text-dark-title">Employee Signature</div>
                        <div>Acknowledged & Received</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
