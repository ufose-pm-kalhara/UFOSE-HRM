<style>
.ufose-inv-paper {
    background: #ffffff;
    color: #000000;
    max-width: 860px;
    margin: 0 auto;
    padding: 36px 42px;
    border-radius: 6px;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.14);
    font-family: "Times New Roman", Times, Georgia, serif;
    font-size: 16px;
    line-height: 1.42;
}
.ufose-inv-frame {
    border: 1.4px solid #000000;
    width: 100%;
    box-sizing: border-box;
    color: #000000;
}
.ufose-inv-topbar {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    padding: 8px 12px;
    border-bottom: 1px solid #000000;
}
.ufose-inv-title {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 31px;
    font-weight: 800;
    letter-spacing: 0.4px;
    color: #000000;
    line-height: 1.05;
}
.ufose-inv-copy {
    font-style: italic;
    font-size: 17px;
    color: #4b5563;
}
.ufose-inv-metagrid {
    display: grid;
    grid-template-columns: 42.9% 27.5% 29.6%;
    border-bottom: 1px solid #000000;
}
.ufose-inv-companybox {
    padding: 10px 12px;
    border-right: 1px solid #000000;
    display: flex;
    align-items: flex-start;
    gap: 10px;
}
.ufose-inv-companytext {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 13px;
    line-height: 1.44;
    color: #111827;
}
.ufose-inv-metacell {
    padding: 8px 11px;
    font-size: 15.5px;
    line-height: 1.38;
}
.ufose-inv-metacell-top {
    border-bottom: 1px solid #000000;
    min-height: 76px;
}
.ufose-inv-metacell-bot {
    min-height: 72px;
}
.ufose-inv-metamid {
    border-right: 1px solid #000000;
}
.ufose-inv-custgrid {
    display: grid;
    grid-template-columns: 42.9% 57.1%;
    border-bottom: 1px solid #000000;
}
.ufose-inv-custbox {
    padding: 8px 12px;
    min-height: 82px;
    font-size: 15.5px;
    border-right: 1px solid #000000;
}
.ufose-inv-refbox {
    padding: 8px 12px;
    font-size: 15.5px;
}
.ufose-inv-itemhead,
.ufose-inv-itemrow,
.ufose-inv-spacer {
    display: grid;
    grid-template-columns: 6.6% 36.3% 22.0% 14.3% 20.8%;
}
.ufose-inv-itemhead {
    border-bottom: 1px solid #000000;
    font-weight: bold;
    font-size: 15.5px;
}
.ufose-inv-itemhead > div,
.ufose-inv-itemrow > div,
.ufose-inv-spacer > div {
    padding: 8px 10px;
    border-right: 1px solid #000000;
    font-size: 15.5px;
}
.ufose-inv-itemhead > div:last-child,
.ufose-inv-itemrow > div:last-child,
.ufose-inv-spacer > div:last-child {
    border-right: none;
}
.ufose-inv-itemrow > div {
    padding-top: 10px;
    padding-bottom: 10px;
}
.ufose-inv-spacer > div {
    height: 46px;
    padding: 0;
}
.ufose-inv-itemswrap {
    border-bottom: 1px solid #000000;
}
.ufose-inv-sumrow {
    display: grid;
    grid-template-columns: 42.9% 36.3% 20.8%;
    border-bottom: 1px solid #000000;
    font-weight: bold;
    font-size: 15.5px;
}
.ufose-inv-sumrow > div {
    padding: 6px 10px;
}
.ufose-inv-wordsrow {
    padding: 8px 10px 14px;
    border-bottom: 1px solid #000000;
    font-size: 15.5px;
}
.ufose-inv-bottom {
    display: grid;
    grid-template-columns: 70.3% 29.7%;
}
.ufose-inv-bankarea {
    padding: 14px 16px;
    border-right: 1px solid #000000;
    font-size: 15.5px;
    line-height: 1.5;
}
.ufose-inv-stamparea {
    padding: 8px 12px 14px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: space-between;
}
.ufose-inv-footer {
    text-align: center;
    font-style: italic;
    font-size: 14px;
    color: #111827;
    margin-top: 16px;
}
@media (max-width: 767.98px) {
    .ufose-inv-paper { padding: 14px; }
    .ufose-inv-metagrid, .ufose-inv-custgrid, .ufose-inv-bottom { grid-template-columns: 1fr; }
    .ufose-inv-companybox, .ufose-inv-metamid, .ufose-inv-custbox, .ufose-inv-bankarea { border-right: none; border-bottom: 1px solid #000000; }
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

<!-- Exact Paper Preview Matching PDF 1:1 -->
<div class="ufose-inv-paper fade-in">
    <div class="ufose-inv-frame">
        <!-- Row 1: INVOICE | Client's Copy -->
        <div class="ufose-inv-topbar">
            <span class="ufose-inv-title">INVOICE</span>
            <span class="ufose-inv-copy"><?= e($invoice['copy_label']) ?></span>
        </div>

        <!-- Row 2: Company Block + Metadata Grid -->
        <div class="ufose-inv-metagrid">
            <div class="ufose-inv-companybox">
                <img src="<?= asset('img/ufose logo.png') ?>" alt="Ufose Software" style="width: 96px; height: auto; flex-shrink: 0;">
                <div class="ufose-inv-companytext">
                    <div style="font-weight: 700;"><?= e($invoice['company_name']) ?></div>
                    <div><?= nl2br(e($invoice['company_address'])) ?></div>
                </div>
            </div>
            <div class="ufose-inv-metamid">
                <div class="ufose-inv-metacell ufose-inv-metacell-top">
                    <div style="font-weight: 700;">Invoice #:</div>
                    <div style="font-weight: 700; margin-top: 3px;"><?= e($invoice['invoice_number']) ?></div>
                </div>
                <div class="ufose-inv-metacell ufose-inv-metacell-bot">
                    <div style="font-weight: 700;">Place of Supply:</div>
                    <div style="margin-top: 3px;"><?= e($invoice['place_of_supply']) ?></div>
                </div>
            </div>
            <div>
                <div class="ufose-inv-metacell ufose-inv-metacell-top">
                    <div style="font-weight: 700;">Invoice Date:</div>
                    <div style="font-weight: 700; margin-top: 4px;"><?= strtoupper(date('d M Y', strtotime($invoice['invoice_date']))) ?></div>
                </div>
                <div class="ufose-inv-metacell ufose-inv-metacell-bot">
                    <div style="font-weight: 700;">Due Date:</div>
                    <div style="margin-top: 3px;"><?= e($invoice['due_date_text']) ?></div>
                </div>
            </div>
        </div>

        <!-- Row 3: Customer Details + Reference -->
        <div class="ufose-inv-custgrid">
            <div class="ufose-inv-custbox">
                <div style="font-weight: 700;">Customer Details:</div>
                <div style="margin-top: 2px;"><?= nl2br(e($invoice['customer_details'])) ?></div>
            </div>
            <div class="ufose-inv-refbox">
                Reference : <?= e($invoice['reference_text']) ?>
            </div>
        </div>

        <!-- Row 4: Items Header & Continuous Vertical Columns -->
        <div class="ufose-inv-itemhead">
            <div>#</div>
            <div>Item Description</div>
            <div>Total Project<br>Value (<?= e($invoice['currency_code']) ?>)</div>
            <div>Milestone %</div>
            <div style="text-align: right;">Amount Due<br>(<?= e($invoice['currency_code']) ?>)</div>
        </div>
        <div class="ufose-inv-itemswrap">
            <?php foreach ($items as $idx => $it): ?>
                <div class="ufose-inv-itemrow">
                    <div><?= $idx + 1 ?></div>
                    <div style="font-weight: 700;"><?= nl2br(e($it['description'])) ?></div>
                    <div>
                        <?php if ($it['value_display_mode'] === 'paid_deduction'): ?>
                            <div><?= number_format((float) $it['project_value'], 2) ?> -</div>
                            <div style="color: #dc2626;"><?= number_format((float) $it['paid_amount'], 2) ?> (paid)</div>
                        <?php elseif ($it['value_display_mode'] === 'paid_breakdown'): ?>
                            <div><?= number_format((float) $it['project_value'], 2) ?></div>
                            <div style="color: #1d4ed8; font-weight: 700; margin-top: 4px;"><?= number_format((float) $it['paid_amount'], 2) ?></div>
                            <div style="color: #1d4ed8; font-weight: 700;"><?= number_format(max(0.0, (float) $it['project_value'] - (float) $it['paid_amount']), 2) ?></div>
                        <?php else: ?>
                            <div><?= number_format((float) $it['project_value'], 2) ?></div>
                        <?php endif; ?>
                    </div>
                    <div><?= e($it['milestone_label'] ?: '—') ?></div>
                    <div style="font-weight: 700; text-align: right;">
                        <?= (float) $it['amount_due'] > 0 ? number_format((float) $it['amount_due'], 2) : '' ?>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="ufose-inv-spacer">
                <div></div><div></div><div></div><div></div><div></div>
            </div>
        </div>

        <!-- Row 5: Totals Summary -->
        <div class="ufose-inv-sumrow">
            <div>Total Items / Qty : <?= count($items) ?></div>
            <div style="text-align: right;">Taxable Amount</div>
            <div style="text-align: right;"><?= number_format((float) $invoice['taxable_amount'], 2) ?></div>
        </div>
        <div class="ufose-inv-sumrow">
            <div></div>
            <div style="text-align: right;">Tax (VAT <?= rtrim(rtrim(number_format((float) $invoice['tax_rate'], 2), '0'), '.') ?>%)</div>
            <div style="text-align: right;"><?= number_format((float) $invoice['tax_amount'], 2) ?></div>
        </div>
        <div class="ufose-inv-wordsrow">
            <div style="display: grid; grid-template-columns: 79.2% 20.8%; font-weight: 700; font-size: 16.5px; align-items: baseline;">
                <span style="text-align: right; padding-right: 10px;">Total Amount Due</span>
                <span style="text-align: right;"><?= e($invoice['total_symbol']) ?> <?= number_format((float) $invoice['total_amount_due'], 2) ?></span>
            </div>
            <div style="text-align: right; margin-top: 10px;">
                <span style="font-weight: 700;">Total amount (in words):</span> <?= e($invoice['amount_in_words']) ?>
            </div>
        </div>

        <!-- Row 6: Bank Details + Official Stamp (No QR Code) -->
        <div class="ufose-inv-bottom">
            <div class="ufose-inv-bankarea">
                <div style="font-weight: 700; margin-bottom: 8px;">Bank Details for Remittance:</div>
                <div>Account Name: <strong><?= e($invoice['bank_account_name']) ?></strong></div>
                <div>Bank: <?= e($invoice['bank_name']) ?></div>
                <div>Branch: <?= e($invoice['bank_branch']) ?></div>
                <div style="font-weight: 700;">Account Number : <?= e($invoice['bank_account_number']) ?></div>
            </div>
            <div class="ufose-inv-stamparea">
                <div style="font-size: 13.5px; color: #4b5563; margin-bottom: 4px;">For <?= e($invoice['company_name']) ?></div>
                <img src="<?= asset('img/ufose_stamp_flat.png') ?>" alt="Official Stamp" style="width: 124px; height: 124px; object-fit: contain;">
            </div>
        </div>
    </div>

    <div class="ufose-inv-footer">
        E-Invoice only auto Generated | www.ufosesoftware.com | Ufose Software Company – Finance Division
    </div>
</div>
