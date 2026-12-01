<?php
$isEdit = !empty($editingInvoice['id']);
$invData = $editingInvoice ?? [
    'project_id'          => '',
    'invoice_number'      => $nextInvoiceNo,
    'copy_label'          => "Client's Copy",
    'invoice_date'        => date('Y-m-d'),
    'place_of_supply'     => 'Western Province',
    'due_date_text'       => 'Immediate on Receipt',
    'customer_details'    => '',
    'reference_text'      => '',
    'currency_code'       => 'LKR',
    'total_symbol'        => 'රු.',
    'tax_rate'            => '0',
    'amount_in_words'     => '',
    'company_name'        => 'UFOSE SOFTWARE',
    'company_address'     => "263/1 Franklandwattha,\n1 st Lane, Veyangoda.\nSri Lanka.\n+94 76 581 9302\nwww.ufosesoftware.com",
    'bank_account_name'   => 'J.S.T Jayasinghe',
    'bank_name'           => 'Hatton National Bank',
    'bank_branch'         => 'Veyangoda',
    'bank_account_number' => '214020011780',
];
$seedItems = !empty($editingItems) ? $editingItems : [[
    'description'        => '',
    'project_value'      => '0.00',
    'paid_amount'        => '0.00',
    'value_display_mode' => 'simple',
    'milestone_label'    => '100%',
    'amount_due'         => '0.00',
]];
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 fade-in">
    <div>
        <h2 class="h4 mb-1 fw-bold text-dark-title">Client Invoices Generator</h2>
        <p class="text-secondary mb-0 fs-sm">Auto-fill client &amp; project billing details, generate official UFOSE Software invoices with QR &amp; seal, and export PDF</p>
    </div>
    <?php if ($isEdit || !empty($_GET['duplicate'])): ?>
        <a href="<?= url('accountant/invoices') ?>" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-plus-lg me-1"></i> Start Fresh Invoice
        </a>
    <?php endif; ?>
</div>

<!-- Invoice Stats Row -->
<div class="row g-3 mb-4 fade-in stagger-item">
    <div class="col-md-4">
        <div class="custom-stat-card card-users">
            <div class="stat-icon-wrapper icon-users"><i class="bi bi-receipt fs-4"></i></div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-3 fw-bold text-dark-title"><?= $totalInvoices ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted">GENERATED INVOICES</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="custom-stat-card card-staff">
            <div class="stat-icon-wrapper icon-staff"><i class="bi bi-cash-stack fs-4"></i></div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-4 fw-bold text-success font-monospace">LKR <?= number_format($totalBilled, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted">TOTAL INVOICED VALUE</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="custom-stat-card card-pending">
            <div class="stat-icon-wrapper icon-pending"><i class="bi bi-calendar-check fs-4"></i></div>
            <div class="stat-content-wrapper">
                <div class="stat-number fs-4 fw-bold text-dark-title font-monospace">LKR <?= number_format($monthBilled, 2) ?></div>
                <div class="stat-label text-uppercase fw-bold fs-xs text-muted">THIS MONTH (<?= date('M Y') ?>)</div>
            </div>
        </div>
    </div>
</div>

<!-- Simplified Invoice Builder Card -->
<div class="hr-glass-card mb-4 fade-in">
    <div class="hr-glass-card-header">
        <div class="hr-glass-card-title">
            <span class="hr-title-icon"><i class="bi bi-file-earmark-plus-fill"></i></span>
            <span><?= $isEdit ? 'Edit Client Invoice — ' . e($invData['invoice_number']) : 'Create Official Client Invoice' ?></span>
        </div>
        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1.5 fw-semibold">
            <i class="bi bi-magic me-1"></i> Select Project for 1-Click Auto-Fill
        </span>
    </div>

    <div class="p-3 p-md-4">
        <form action="<?= $isEdit ? url("accountant/invoices/{$invData['id']}/update") : url('accountant/invoices/store') ?>" method="POST" id="clientInvoiceForm">
            <?= csrf_field() ?>

            <!-- Project Quick Selector & Header Meta -->
            <div class="row g-3 mb-3">
                <div class="col-lg-4 col-md-6">
                    <label for="invProjectSelect" class="form-label fs-xs fw-bold text-uppercase text-secondary">Link Project (Auto-Fill Client &amp; Budget)</label>
                    <select name="project_id" id="invProjectSelect" class="form-select" onchange="onInvoiceProjectChange()">
                        <option value="">— Custom Client / No Linked Project —</option>
                        <?php foreach ($projects as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"
                                data-name="<?= e($p['name']) ?>"
                                data-client="<?= e($p['client_name'] ?: '') ?>"
                                data-budget="<?= e((string) $p['budget']) ?>"
                                data-paid="<?= e((string) $p['paid_so_far']) ?>"
                                <?= (int) ($invData['project_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                                <?= e($p['name']) ?><?= $p['client_name'] ? ' — ' . e($p['client_name']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="projectAutoFillHint" class="fs-xs text-success fw-semibold mt-1" style="display:none;"></div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Invoice #</label>
                    <input type="text" name="invoice_number" class="form-control font-monospace fw-bold" value="<?= e($invData['invoice_number']) ?>" required>
                </div>
                <div class="col-lg-2 col-md-4 col-6">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Invoice Date</label>
                    <input type="date" name="invoice_date" class="form-control" value="<?= e($invData['invoice_date']) ?>" required>
                </div>
                <div class="col-lg-3 col-md-8 col-6">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Due Date / Terms</label>
                    <input type="text" name="due_date_text" class="form-control" value="<?= e($invData['due_date_text']) ?>" placeholder="Immediate on Receipt">
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-5">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Customer Details (Client Name / Address)</label>
                    <textarea name="customer_details" id="invCustomerDetails" rows="2" class="form-control" placeholder="e.g. Mr. Nipun Chinthaka" required><?= e($invData['customer_details']) ?></textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Reference (Project / Package)</label>
                    <input type="text" name="reference_text" id="invReferenceText" class="form-control" value="<?= e($invData['reference_text']) ?>" placeholder="e.g. Wilpattu-Safaris Social Media" required>
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Place of Supply</label>
                    <input type="text" name="place_of_supply" class="form-control" value="<?= e($invData['place_of_supply']) ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Copy Label</label>
                    <select name="copy_label" class="form-select">
                        <?php foreach (["Client's Copy", "Original Copy", "Office Copy", "Accounts Copy"] as $cl): ?>
                            <option value="<?= e($cl) ?>" <?= $invData['copy_label'] === $cl ? 'selected' : '' ?>><?= e($cl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Dynamic Line Items Builder -->
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold text-dark-title mb-0"><i class="bi bi-list-check text-success me-1"></i> Invoice Line Items</h6>
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" onclick="addInvoiceRow()">
                    <i class="bi bi-plus-lg me-1"></i> Add Item Row
                </button>
            </div>
            <div class="table-responsive border rounded-3 mb-3 bg-white bg-opacity-75">
                <table class="table table-sm align-middle mb-0" id="invoiceItemsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 36px;" class="ps-3">#</th>
                            <th>Item Description</th>
                            <th style="width: 130px;">Project Value</th>
                            <th style="width: 125px;">Paid Amount</th>
                            <th style="width: 120px;" class="text-end">Balance</th>
                            <th style="width: 165px;">Value Format</th>
                            <th style="width: 90px;">Milestone %</th>
                            <th style="width: 135px;">Amount Due</th>
                            <th style="width: 40px;"></th>
                        </tr>
                    </thead>
                    <tbody id="invoiceItemsBody">
                        <?php foreach ($seedItems as $idx => $it): ?>
                            <?php $seedBal = max(0.0, (float) $it['project_value'] - (float) $it['paid_amount']); ?>
                            <tr class="inv-item-row">
                                <td class="ps-3 fw-bold text-muted row-num"><?= $idx + 1 ?></td>
                                <td>
                                    <textarea name="item_description[]" rows="2" class="form-control form-control-sm" placeholder="e.g. Social Media Management Package Fee" required><?= e($it['description']) ?></textarea>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="item_project_value[]" class="form-control form-control-sm inv-pv" value="<?= e((string) $it['project_value']) ?>" oninput="clearDueManual(this); recalcRowValues(this)">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="item_paid_amount[]" class="form-control form-control-sm inv-paid" value="<?= e((string) $it['paid_amount']) ?>" oninput="clearDueManual(this); recalcRowValues(this)">
                                </td>
                                <td class="text-end font-monospace fw-bold text-primary inv-bal">
                                    <?= number_format($seedBal, 2) ?>
                                </td>
                                <td>
                                    <select name="item_value_mode[]" class="form-select form-select-sm inv-mode" onchange="clearDueManual(this); recalcRowValues(this)">
                                        <option value="simple" <?= $it['value_display_mode'] === 'simple' ? 'selected' : '' ?>>Simple Value</option>
                                        <option value="paid_deduction" <?= $it['value_display_mode'] === 'paid_deduction' ? 'selected' : '' ?>>- Paid (Red)</option>
                                        <option value="paid_breakdown" <?= $it['value_display_mode'] === 'paid_breakdown' ? 'selected' : '' ?>>Paid + Balance (Blue)</option>
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="item_milestone[]" class="form-control form-control-sm inv-mile" value="<?= e((string) $it['milestone_label']) ?>" placeholder="30%" oninput="clearDueManual(this); recalcRowValues(this)">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="item_amount_due[]" class="form-control form-control-sm font-monospace fw-bold inv-due" value="<?= e((string) $it['amount_due']) ?>" oninput="markDueManual(this); recalcInvoiceTotals();">
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeInvoiceRow(this)" title="Remove row"><i class="bi bi-x-circle fs-5"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Totals & Amount in Words -->
            <div class="row g-3 mb-3 align-items-end">
                <div class="col-md-2 col-6">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Currency</label>
                    <select name="currency_code" id="invCurrencyCode" class="form-select" onchange="recalcInvoiceTotals()">
                        <option value="LKR" <?= $invData['currency_code'] === 'LKR' ? 'selected' : '' ?>>LKR</option>
                        <option value="USD" <?= $invData['currency_code'] === 'USD' ? 'selected' : '' ?>>USD</option>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Total Symbol</label>
                    <select name="total_symbol" class="form-select">
                        <option value="රු." <?= $invData['total_symbol'] === 'රු.' ? 'selected' : '' ?>>රු.</option>
                        <option value="Rs." <?= $invData['total_symbol'] === 'Rs.' ? 'selected' : '' ?>>Rs.</option>
                        <option value="LKR" <?= $invData['total_symbol'] === 'LKR' ? 'selected' : '' ?>>LKR</option>
                        <option value="$" <?= $invData['total_symbol'] === '$' ? 'selected' : '' ?>>$</option>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">VAT / Tax (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="tax_rate" id="invTaxRate" class="form-control" value="<?= e((string) $invData['tax_rate']) ?>" oninput="recalcInvoiceTotals()">
                </div>
                <div class="col-md-6">
                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Total Amount (in Words) <span class="text-success text-lowercase fw-normal">(auto-generated)</span></label>
                    <input type="text" name="amount_in_words" id="invAmountWords" class="form-control" value="<?= e($invData['amount_in_words']) ?>" placeholder="Auto-filled from total amount...">
                </div>
            </div>

            <!-- Live Totals Preview Pill -->
            <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div class="d-flex gap-4 flex-wrap fs-sm">
                    <span>Project Value: <strong class="font-monospace" id="dispTotalPv">0.00</strong></span>
                    <span>Paid: <strong class="font-monospace text-danger" id="dispTotalPaid">0.00</strong></span>
                    <span>Remaining Balance: <strong class="font-monospace text-primary" id="dispTotalBal">0.00</strong></span>
                    <span>Taxable Amount: <strong class="font-monospace" id="dispTaxable">0.00</strong></span>
                    <span>VAT / Tax: <strong class="font-monospace" id="dispTaxAmt">0.00</strong></span>
                </div>
                <div class="fs-5 fw-bold text-success font-monospace">
                    Total Amount Due: <span id="dispTotalDue">0.00</span>
                </div>
            </div>

            <!-- Collapsible Company & Bank Remittance Defaults -->
            <div class="accordion mb-4" id="invSettingsAcc">
                <div class="accordion-item border rounded-3 overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed py-2.5 fs-sm fw-semibold bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#collapseBankCompany">
                            <i class="bi bi-bank me-2 text-success"></i> Company Header &amp; Bank Remittance Details (Pre-filled for UFOSE Software)
                        </button>
                    </h2>
                    <div id="collapseBankCompany" class="accordion-collapse collapse">
                        <div class="accordion-body bg-white">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Company Name</label>
                                    <input type="text" name="company_name" class="form-control form-control-sm" value="<?= e($invData['company_name']) ?>">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Company Address &amp; Contact</label>
                                    <textarea name="company_address" rows="3" class="form-control form-control-sm"><?= e($invData['company_address']) ?></textarea>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Account Name</label>
                                    <input type="text" name="bank_account_name" class="form-control form-control-sm" value="<?= e($invData['bank_account_name']) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Bank Name</label>
                                    <input type="text" name="bank_name" class="form-control form-control-sm" value="<?= e($invData['bank_name']) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Branch</label>
                                    <input type="text" name="bank_branch" class="form-control form-control-sm" value="<?= e($invData['bank_branch']) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fs-xs fw-bold text-uppercase text-secondary">Account Number</label>
                                    <input type="text" name="bank_account_number" class="form-control form-control-sm font-monospace" value="<?= e($invData['bank_account_number']) ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <?php if ($isEdit): ?>
                    <a href="<?= url("accountant/invoices/{$invData['id']}/preview") ?>" class="btn btn-outline-secondary rounded-pill px-4">Cancel Edit</a>
                <?php endif; ?>
                <button type="submit" class="btn btn-success rounded-pill px-4 py-2 fw-bold shadow-sm">
                    <i class="bi bi-file-earmark-check-fill me-1"></i> <?= $isEdit ? 'Update & Preview Invoice' : 'Generate Official Invoice & Preview' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Generated Invoices History -->
<div class="audit-logs-card fade-in">
    <div class="audit-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <div class="header-icon-box"><i class="bi bi-folder2-open"></i></div>
            <h5 class="header-title mb-0">Generated Client Invoices</h5>
        </div>
        <form action="<?= url('accountant/invoices') ?>" method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Search invoice #, client, project...">
            <button type="submit" class="btn btn-sm btn-success px-3">Search</button>
            <?php if ($search !== ''): ?>
                <a href="<?= url('accountant/invoices') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="audit-card-body">
        <div class="table-responsive">
            <table class="table custom-audit-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>INVOICE #</th>
                        <th>DATE</th>
                        <th>CLIENT &amp; REFERENCE</th>
                        <th>PROJECT</th>
                        <th class="text-end">AMOUNT DUE</th>
                        <th class="text-end">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                No client invoices generated yet. Select a project or enter client details above to create your first UFOSE Software invoice!
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv): ?>
                            <tr>
                                <td>
                                    <a href="<?= url("accountant/invoices/{$inv['id']}/preview") ?>" class="fw-bold font-monospace text-success text-decoration-none">
                                        <?= e($inv['invoice_number']) ?>
                                    </a>
                                    <div class="fs-xs text-muted"><?= e($inv['copy_label']) ?> • <?= (int) $inv['items_count'] ?> item(s)</div>
                                </td>
                                <td class="col-timestamp"><?= strtoupper(date('d M Y', strtotime($inv['invoice_date']))) ?></td>
                                <td>
                                    <div class="fw-bold text-dark-title"><?= e(strtok($inv['customer_details'], "\r\n")) ?></div>
                                    <div class="fs-xs text-muted">Ref: <?= e($inv['reference_text']) ?></div>
                                </td>
                                <td class="col-timestamp"><?= e($inv['project_name'] ?: 'Custom Client') ?></td>
                                <td class="text-end font-monospace fw-bold text-success">
                                    <?= e($inv['currency_code']) ?> <?= number_format((float) $inv['total_amount_due'], 2) ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <a href="<?= url("accountant/invoices/{$inv['id']}/preview") ?>" class="btn btn-sm btn-outline-success" title="Preview Exact Document"><i class="bi bi-eye"></i></a>
                                        <a href="<?= url("accountant/invoices/{$inv['id']}/pdf") ?>" class="btn btn-sm btn-success" title="Download PDF"><i class="bi bi-file-earmark-pdf-fill"></i></a>
                                        <a href="<?= url("accountant/invoices?edit={$inv['id']}") ?>" class="btn btn-sm btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <a href="<?= url("accountant/invoices?duplicate={$inv['id']}") ?>" class="btn btn-sm btn-outline-info" title="Duplicate"><i class="bi bi-files"></i></a>
                                        <form action="<?= url("accountant/invoices/{$inv['id']}/delete") ?>" method="POST" class="d-inline" onsubmit="return confirm('Delete invoice <?= e($inv['invoice_number']) ?>?');">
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

<script>
function onInvoiceProjectChange() {
    const sel = document.getElementById('invProjectSelect');
    const opt = sel.options[sel.selectedIndex];
    const hint = document.getElementById('projectAutoFillHint');
    if (!opt || !opt.value) {
        hint.style.display = 'none';
        return;
    }
    const name = opt.getAttribute('data-name') || '';
    const client = opt.getAttribute('data-client') || '';
    const budget = parseFloat(opt.getAttribute('data-budget') || '0') || 0;
    const paid = parseFloat(opt.getAttribute('data-paid') || '0') || 0;

    if (client) document.getElementById('invCustomerDetails').value = client;
    if (name) document.getElementById('invReferenceText').value = name;

    const firstRow = document.querySelector('#invoiceItemsBody .inv-item-row');
    if (firstRow) {
        const pvEl = firstRow.querySelector('.inv-pv');
        const paidEl = firstRow.querySelector('.inv-paid');
        const modeEl = firstRow.querySelector('.inv-mode');
        const descEl = firstRow.querySelector('textarea[name="item_description[]"]');
        if (descEl && !descEl.value.trim()) {
            descEl.value = name + ' Package Fee';
        }
        if (pvEl) pvEl.value = budget.toFixed(2);
        if (paidEl) paidEl.value = paid.toFixed(2);
        if (modeEl && paid > 0) modeEl.value = 'paid_deduction';
        clearDueManual(pvEl);
        recalcRowValues(pvEl);
    }

    hint.textContent = 'Auto-filled Budget: ' + budget.toLocaleString('en-US', {minimumFractionDigits:2}) + ' | Paid in Ledger: ' + paid.toLocaleString('en-US', {minimumFractionDigits:2});
    hint.style.display = 'block';
}

function addInvoiceRow() {
    const tbody = document.getElementById('invoiceItemsBody');
    const count = tbody.querySelectorAll('.inv-item-row').length + 1;
    const firstPv = tbody.querySelector('.inv-pv') ? tbody.querySelector('.inv-pv').value : '0.00';

    const tr = document.createElement('tr');
    tr.className = 'inv-item-row';
    tr.innerHTML = `
        <td class="ps-3 fw-bold text-muted row-num">${count}</td>
        <td><textarea name="item_description[]" rows="2" class="form-control form-control-sm" placeholder="Item description..." required></textarea></td>
        <td><input type="number" step="0.01" min="0" name="item_project_value[]" class="form-control form-control-sm inv-pv" value="${firstPv}" oninput="clearDueManual(this); recalcRowValues(this)"></td>
        <td><input type="number" step="0.01" min="0" name="item_paid_amount[]" class="form-control form-control-sm inv-paid" value="0.00" oninput="clearDueManual(this); recalcRowValues(this)"></td>
        <td class="text-end font-monospace fw-bold text-primary inv-bal">0.00</td>
        <td>
            <select name="item_value_mode[]" class="form-select form-select-sm inv-mode" onchange="clearDueManual(this); recalcRowValues(this)">
                <option value="simple">Simple Value</option>
                <option value="paid_deduction">- Paid (Red)</option>
                <option value="paid_breakdown">Paid + Balance (Blue)</option>
            </select>
        </td>
        <td><input type="text" name="item_milestone[]" class="form-control form-control-sm inv-mile" value="100%" placeholder="30%" oninput="clearDueManual(this); recalcRowValues(this)"></td>
        <td><input type="number" step="0.01" min="0" name="item_amount_due[]" class="form-control form-control-sm font-monospace fw-bold inv-due" value="0.00" oninput="markDueManual(this); recalcInvoiceTotals();"></td>
        <td class="text-center"><button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="removeInvoiceRow(this)" title="Remove row"><i class="bi bi-x-circle fs-5"></i></button></td>
    `;
    tbody.appendChild(tr);
    recalcRowValues(tr.querySelector('.inv-pv'));
}

function removeInvoiceRow(btn) {
    const tbody = document.getElementById('invoiceItemsBody');
    if (tbody.querySelectorAll('.inv-item-row').length <= 1) return;
    btn.closest('.inv-item-row').remove();
    tbody.querySelectorAll('.inv-item-row .row-num').forEach((td, i) => td.textContent = i + 1);
    recalcInvoiceTotals();
}

function markDueManual(input) {
    input.dataset.manual = '1';
}

function clearDueManual(el) {
    const row = el ? el.closest('.inv-item-row') : null;
    const dueEl = row ? row.querySelector('.inv-due') : null;
    if (dueEl) dueEl.dataset.manual = '';
}

function recalcRowValues(el) {
    const row = el ? el.closest('.inv-item-row') : null;
    if (!row) return;

    const pv = Math.max(0, parseFloat(row.querySelector('.inv-pv')?.value || '0') || 0);
    const paid = Math.max(0, parseFloat(row.querySelector('.inv-paid')?.value || '0') || 0);
    const balance = Math.max(0, pv - paid);

    const balEl = row.querySelector('.inv-bal');
    if (balEl) {
        balEl.textContent = balance.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
    }

    const dueEl = row.querySelector('.inv-due');
    if (dueEl && dueEl.dataset.manual !== '1') {
        const mStr = (row.querySelector('.inv-mile')?.value || '').trim();
        const pctMatch = mStr.match(/(\d+(?:\.\d+)?)/);
        const pct = pctMatch ? parseFloat(pctMatch[1]) : 100;

        if (pct === 100 || mStr === '') {
            dueEl.value = balance.toFixed(2);
        } else {
            dueEl.value = ((pv * pct) / 100).toFixed(2);
        }
    }

    recalcInvoiceTotals();
}

function intToEnglishWords(n) {
    const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    const scales = ['', 'Thousand', 'Million', 'Billion'];
    if (n === 0) return 'Zero';
    const parts = [];
    let si = 0;
    while (n > 0) {
        const chunk = n % 1000;
        if (chunk > 0) {
            let cw = '';
            const h = Math.floor(chunk / 100);
            const r = chunk % 100;
            if (h > 0) cw += ones[h] + ' Hundred';
            if (r > 0) {
                if (cw) cw += ' ';
                if (r < 20) cw += ones[r];
                else {
                    cw += tens[Math.floor(r / 10)];
                    if (r % 10 > 0) cw += ' ' + ones[r % 10];
                }
            }
            if (scales[si]) cw += ' ' + scales[si];
            parts.unshift(cw);
        }
        n = Math.floor(n / 1000);
        si++;
    }
    return parts.join(' ');
}

function amountToWordsClient(amt, currency) {
    let whole = Math.floor(amt);
    let cents = Math.round((amt - whole) * 100);
    if (cents === 100) { whole++; cents = 0; }
    const unit = currency === 'USD' ? 'Dollars' : 'Rupees';
    let str = intToEnglishWords(whole) + ' ' + unit;
    if (cents > 0) str += ' and ' + intToEnglishWords(cents) + ' Cents';
    return str + ' Only.';
}

function recalcInvoiceTotals() {
    let totalPv = 0;
    let totalPaid = 0;
    let totalBal = 0;
    let taxable = 0;

    document.querySelectorAll('#invoiceItemsBody .inv-item-row').forEach(row => {
        const pv = Math.max(0, parseFloat(row.querySelector('.inv-pv')?.value || '0') || 0);
        const paid = Math.max(0, parseFloat(row.querySelector('.inv-paid')?.value || '0') || 0);
        const bal = Math.max(0, pv - paid);
        const due = Math.max(0, parseFloat(row.querySelector('.inv-due')?.value || '0') || 0);

        const balEl = row.querySelector('.inv-bal');
        if (balEl) balEl.textContent = bal.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});

        totalPv += pv;
        totalPaid += paid;
        totalBal += bal;
        taxable += due;
    });

    const taxRate = parseFloat(document.getElementById('invTaxRate')?.value || '0') || 0;
    const taxAmt = (taxable * taxRate) / 100;
    const total = taxable + taxAmt;
    const currency = document.getElementById('invCurrencyCode')?.value || 'LKR';

    const fmt = n => currency + ' ' + n.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
    document.getElementById('dispTotalPv').textContent = fmt(totalPv);
    document.getElementById('dispTotalPaid').textContent = fmt(totalPaid);
    document.getElementById('dispTotalBal').textContent = fmt(totalBal);
    document.getElementById('dispTaxable').textContent = fmt(taxable);
    document.getElementById('dispTaxAmt').textContent = fmt(taxAmt);
    document.getElementById('dispTotalDue').textContent = fmt(total);

    const wordsInput = document.getElementById('invAmountWords');
    if (wordsInput && !wordsInput.dataset.manual) {
        wordsInput.value = amountToWordsClient(total, currency);
    }
}

document.getElementById('invAmountWords')?.addEventListener('input', function() {
    this.dataset.manual = this.value.trim() ? '1' : '';
});

document.addEventListener('DOMContentLoaded', function() {
    <?php if ($isEdit): ?>
        document.querySelectorAll('#invoiceItemsBody .inv-due').forEach(el => el.dataset.manual = '1');
        document.getElementById('invAmountWords').dataset.manual = '1';
    <?php endif; ?>
    recalcInvoiceTotals();
});
</script>
