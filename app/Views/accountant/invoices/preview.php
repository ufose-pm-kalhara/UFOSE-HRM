<style>
.ufose-inv-paper {
    background: #ffffff;
    color: #000000;
    max-width: 820px;
    margin: 0 auto;
    padding: 40px 44px;
    border-radius: 6px;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.14);
    font-family: "Times New Roman", Times, Georgia, serif;
}
.ufose-inv-box {
    width: 100%;
    border-collapse: collapse;
    border: 1.5px solid #000000;
}
.ufose-inv-box td, .ufose-inv-box th {
    border: 1px solid #000000;
    padding: 7px 10px;
    vertical-align: top;
    color: #000000;
    font-size: 14px;
    line-height: 1.38;
}
.ufose-inv-title {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 28px;
    font-weight: 800;
    letter-spacing: 0.4px;
    color: #000000;
}
.ufose-inv-company {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11.5px;
    line-height: 1.42;
}
.ufose-inv-footer {
    text-align: center;
    font-style: italic;
    font-size: 12px;
    color: #111827;
    margin-top: 14px;
}
.ufose-qr-wrap svg {
    width: 104px !important;
    height: 104px !important;
    display: block;
    margin: 0 auto;
}
@media print {
    .sidebar, .top-navbar, .no-print-inv-bar { display: none !important; }
    body.hr-portal-ui .main-content { margin-left: 0 !important; width: 100% !important; }
    .ufose-inv-paper { box-shadow: none !important; padding: 0 !important; max-width: 100% !important; }
}
</style>

<!-- Top Action Bar -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 fade-in no-print-inv-bar">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 fs-xs">
                <li class="breadcrumb-item"><a href="<?= url('accountant/invoices') ?>" class="text-success">Client Invoices</a></li>
                <li class="breadcrumb-item active"><?= e($invoice['invoice_number']) ?></li>
            </ol>
        </nav>
        <h2 class="h4 mb-0 fw-bold text-dark-title">Official Client Invoice Preview</h2>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= url('accountant/invoices') ?>" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> All Invoices
        </a>
        <a href="<?= url("accountant/invoices?edit={$invoice['id']}") ?>" class="btn btn-light border rounded-pill px-3">
            <i class="bi bi-pencil me-1"></i> Edit
        </a>
        <a href="<?= url("accountant/invoices?duplicate={$invoice['id']}") ?>" class="btn btn-light border rounded-pill px-3">
            <i class="bi bi-files me-1"></i> Duplicate
        </a>
        <button type="button" onclick="window.print()" class="btn btn-outline-success rounded-pill px-3">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <a href="<?= url("accountant/invoices/{$invoice['id']}/pdf") ?>" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Download Official PDF
        </a>
    </div>
</div>

<!-- Exact Paper Preview -->
<div class="ufose-inv-paper fade-in">
    <table class="ufose-inv-box">
        <!-- Row 1: INVOICE | Client's Copy -->
        <tr>
            <td colspan="5" style="padding: 8px 12px;">
                <div class="d-flex justify-content-between align-items-end">
                    <span class="ufose-inv-title">INVOICE</span>
                    <span style="font-style: italic; font-size: 14px; color: #4b5563;"><?= e($invoice['copy_label']) ?></span>
                </div>
            </td>
        </tr>

        <!-- Row 2: Company Block + Metadata Grid -->
        <tr>
            <td colspan="2" rowspan="2" style="width: 44%; padding: 10px;">
                <div class="d-flex align-items-start gap-2">
                    <img src="<?= asset('img/ufose logo.png') ?>" alt="Ufose Software" style="width: 96px; height: auto; flex-shrink: 0;">
                    <div class="ufose-inv-company">
                        <div class="fw-bold"><?= e($invoice['company_name']) ?></div>
                        <div><?= nl2br(e($invoice['company_address'])) ?></div>
                    </div>
                </div>
            </td>
            <td style="width: 27%;">
                <div class="fw-bold">Invoice #:</div>
                <div class="fw-bold mt-1"><?= e($invoice['invoice_number']) ?></div>
            </td>
            <td colspan="2" style="width: 29%;">
                <div class="fw-bold">Invoice Date:</div>
                <div class="fw-bold mt-1"><?= strtoupper(date('d M Y', strtotime($invoice['invoice_date']))) ?></div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="fw-bold">Place of Supply:</div>
                <div class="mt-1"><?= e($invoice['place_of_supply']) ?></div>
            </td>
            <td colspan="2">
                <div class="fw-bold">Due Date:</div>
                <div class="mt-1"><?= e($invoice['due_date_text']) ?></div>
            </td>
        </tr>

        <!-- Row 3: Customer Details + Reference -->
        <tr>
            <td colspan="2" style="height: 68px;">
                <div class="fw-bold">Customer Details:</div>
                <div><?= nl2br(e($invoice['customer_details'])) ?></div>
            </td>
            <td colspan="3">
                Reference : <?= e($invoice['reference_text']) ?>
            </td>
        </tr>

        <!-- Row 4: Items Header -->
        <tr>
            <th style="width: 6%;">#</th>
            <th style="width: 38%;">Item Description</th>
            <th style="width: 20%;">Total Project<br>Value (<?= e($invoice['currency_code']) ?>)</th>
            <th style="width: 15%;">Milestone %</th>
            <th style="width: 21%;">Amount Due<br>(<?= e($invoice['currency_code']) ?>)</th>
        </tr>

        <!-- Line Items -->
        <?php foreach ($items as $idx => $it): ?>
            <tr>
                <td style="border-bottom: none; padding-top: 10px;"><?= $idx + 1 ?></td>
                <td style="border-bottom: none; padding-top: 10px; font-weight: bold;">
                    <?= nl2br(e($it['description'])) ?>
                </td>
                <td style="border-bottom: none; padding-top: 10px;">
                    <?php if ($it['value_display_mode'] === 'paid_deduction'): ?>
                        <div><?= number_format((float) $it['project_value'], 2) ?> -</div>
                        <div style="color: #dc2626;"><?= number_format((float) $it['paid_amount'], 2) ?> (paid)</div>
                    <?php elseif ($it['value_display_mode'] === 'paid_breakdown'): ?>
                        <div><?= number_format((float) $it['project_value'], 2) ?></div>
                        <div style="color: #1d4ed8; font-weight: bold; margin-top: 4px;"><?= number_format((float) $it['paid_amount'], 2) ?></div>
                        <div style="color: #1d4ed8; font-weight: bold;"><?= number_format(max(0.0, (float) $it['project_value'] - (float) $it['paid_amount']), 2) ?></div>
                    <?php else: ?>
                        <div><?= number_format((float) $it['project_value'], 2) ?></div>
                    <?php endif; ?>
                </td>
                <td style="border-bottom: none; padding-top: 10px;"><?= e($it['milestone_label'] ?: '—') ?></td>
                <td style="border-bottom: none; padding-top: 10px; font-weight: bold; vertical-align: bottom; padding-bottom: 14px;">
                    <?= (float) $it['amount_due'] > 0 ? number_format((float) $it['amount_due'], 2) : '' ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <!-- Airy Spacer Row Matching Original Layout -->
        <tr style="height: 34px;">
            <td style="border-top: none;"></td>
            <td style="border-top: none;"></td>
            <td style="border-top: none;"></td>
            <td style="border-top: none;"></td>
            <td style="border-top: none;"></td>
        </tr>

        <!-- Totals Summary -->
        <tr>
            <td colspan="2" style="border-right: none; font-weight: bold;">Total Items / Qty : <?= count($items) ?></td>
            <td colspan="2" style="border-left: none; border-right: none; text-align: right; font-weight: bold;">Taxable Amount</td>
            <td style="border-left: none; text-align: right; font-weight: bold;"><?= number_format((float) $invoice['taxable_amount'], 2) ?></td>
        </tr>
        <tr>
            <td colspan="4" style="border-right: none; text-align: right; font-weight: bold;">
                Tax (VAT <?= rtrim(rtrim(number_format((float) $invoice['tax_rate'], 2), '0'), '.') ?>%)
            </td>
            <td style="border-left: none; text-align: right; font-weight: bold;"><?= number_format((float) $invoice['tax_amount'], 2) ?></td>
        </tr>
        <tr>
            <td colspan="5" style="padding: 8px 10px 14px;">
                <div class="d-flex justify-content-end align-items-baseline gap-4 fw-bold" style="font-size: 15px;">
                    <span>Total Amount Due</span>
                    <span><?= e($invoice['total_symbol']) ?> <?= number_format((float) $invoice['total_amount_due'], 2) ?></span>
                </div>
                <div class="text-end mt-2" style="font-size: 14px;">
                    <span class="fw-bold">Total amount (in words):</span><?= e($invoice['amount_in_words']) ?>
                </div>
            </td>
        </tr>

        <!-- Bottom: Bank Details + QR + Circular Stamp -->
        <tr>
            <td colspan="3" style="padding: 10px 12px; border-right: 1px solid #000;">
                <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
                    <div>
                        <div class="fw-bold mb-2">Bank Details for Remittance:</div>
                        <div>Account Name: <strong><?= e($invoice['bank_account_name']) ?></strong></div>
                        <div>Bank: <?= e($invoice['bank_name']) ?></div>
                        <div>Branch: <?= e($invoice['bank_branch']) ?></div>
                        <div class="fw-bold">Account Number : <?= e($invoice['bank_account_number']) ?></div>
                    </div>
                    <div class="ufose-qr-wrap">
                        <?= $qrSvg ?>
                    </div>
                </div>
            </td>
            <td colspan="2" style="text-align: center; padding: 6px 10px 12px; vertical-align: middle;">
                <div style="font-size: 12px; color: #4b5563; text-align: right; margin-bottom: 4px;">For <?= e($invoice['company_name']) ?></div>
                <!-- Official Circular Stamp SVG -->
                <svg viewBox="0 0 140 140" width="112" height="112" aria-label="Official UFOSE Stamp">
                    <defs>
                        <path id="stampTopArc" d="M 24,70 A 46,46 0 1,1 116,70"/>
                        <path id="stampBotArc" d="M 21,76 A 50,50 0 0,0 119,76"/>
                    </defs>
                    <circle cx="70" cy="70" r="64" fill="none" stroke="#1e40af" stroke-width="2.5"/>
                    <circle cx="70" cy="70" r="60" fill="none" stroke="#1e40af" stroke-width="0.9"/>
                    <circle cx="70" cy="70" r="39" fill="none" stroke="#1e40af" stroke-width="1.2"/>
                    <text font-family="Arial, sans-serif" font-size="9.2" font-weight="800" fill="#1e3a8a" letter-spacing="1.6">
                        <textPath href="#stampTopArc" startOffset="50%" text-anchor="middle">UFOSE SOFTWARE</textPath>
                    </text>
                    <text font-family="Arial, sans-serif" font-size="8.4" font-weight="800" fill="#1e3a8a" letter-spacing="1.2">
                        <textPath href="#stampBotArc" startOffset="50%" text-anchor="middle">CONFIDENTIAL</textPath>
                    </text>
                    <circle cx="19" cy="60" r="2.2" fill="#64748b"/>
                    <circle cx="24" cy="43" r="2.2" fill="#64748b"/>
                    <circle cx="121" cy="60" r="2.2" fill="#64748b"/>
                    <circle cx="116" cy="43" r="2.2" fill="#64748b"/>
                    <circle cx="24" cy="98" r="2.2" fill="#64748b"/>
                    <circle cx="116" cy="98" r="2.2" fill="#64748b"/>
                    <image href="<?= asset('img/ufose logo.png') ?>" x="43" y="47" width="54" height="46" preserveAspectRatio="xMidYMid meet"/>
                </svg>
            </td>
        </tr>
    </table>

    <div class="ufose-inv-footer">
        E-Invoice only auto Generated | www.ufosesoftware.com | Ufose Software Company – Finance Division
    </div>
</div>
