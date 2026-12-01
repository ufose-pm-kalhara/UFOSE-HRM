<?php
/**
 * ClientInvoiceController — Automated UFOSE Software Client Invoice Generator,
 * Live Preview (with QR & Official Circular Stamp) & Exact A4 PDF Export.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\AuditService;

class ClientInvoiceController extends Controller
{
    public function __construct()
    {
        if (!hasRole('accountant') && !hasRole('admin')) {
            $this->withError('Unauthorized access.');
            $this->redirect(url('shared/profile'));
            exit;
        }
    }

    /**
     * Client Invoices Workspace: Simplified Project-to-Invoice Generator + Saved Invoices List
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $search = trim((string) $this->input('q', ''));
        $sql = "SELECT ci.*, p.name AS project_name,
                       (SELECT COUNT(*) FROM client_invoice_items WHERE invoice_id = ci.id) AS items_count
                FROM client_invoices ci
                LEFT JOIN projects p ON ci.project_id = p.id";
        $params = [];
        if ($search !== '') {
            $sql .= " WHERE ci.invoice_number LIKE ? OR ci.customer_details LIKE ? OR ci.reference_text LIKE ? OR p.name LIKE ?";
            $like = "%{$search}%";
            $params = [$like, $like, $like, $like];
        }
        $sql .= " ORDER BY ci.invoice_date DESC, ci.id DESC";
        $invoices = $db->fetchAll($sql, $params);

        // Fetch projects with client, budget & ledger income paid so far for 1-click auto-fill
        $projects = $db->fetchAll(
            "SELECT p.id, p.name, p.client_name, p.budget, p.status,
                    COALESCE((SELECT SUM(fr.amount) FROM financial_records fr WHERE fr.project_id = p.id AND fr.type IN ('income', 'profit_entry')), 0) AS paid_so_far
             FROM projects p
             ORDER BY p.name ASC"
        );

        // Edit or duplicate seed if requested
        $editId = (int) $this->input('edit', 0);
        $dupId  = (int) $this->input('duplicate', 0);
        $editingInvoice = null;
        $editingItems   = [];

        if ($editId > 0) {
            $editingInvoice = $db->fetch("SELECT * FROM client_invoices WHERE id = ?", [$editId]);
            if ($editingInvoice) {
                $editingItems = $db->fetchAll("SELECT * FROM client_invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC, id ASC", [$editId]);
            }
        } elseif ($dupId > 0) {
            $dup = $db->fetch("SELECT * FROM client_invoices WHERE id = ?", [$dupId]);
            if ($dup) {
                $editingInvoice = $dup;
                unset($editingInvoice['id']);
                $editingInvoice['invoice_number'] = $this->suggestNextInvoiceNumber($db);
                $editingInvoice['invoice_date'] = date('Y-m-d');
                $editingItems = $db->fetchAll("SELECT * FROM client_invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC, id ASC", [$dupId]);
            }
        }

        $nextInvoiceNo = $this->suggestNextInvoiceNumber($db);

        // KPI metrics
        $totalInvoices = (int) $db->fetchColumn("SELECT COUNT(*) FROM client_invoices");
        $totalBilled   = (float) $db->fetchColumn("SELECT COALESCE(SUM(total_amount_due), 0) FROM client_invoices");
        $monthBilled   = (float) $db->fetchColumn(
            "SELECT COALESCE(SUM(total_amount_due), 0) FROM client_invoices WHERE DATE_FORMAT(invoice_date, '%Y-%m') = ?",
            [date('Y-m')]
        );

        $layout = 'app';
        $title = 'Client Invoices';
        $page = 'invoices';

        $this->view('accountant.invoices.index', compact(
            'layout',
            'title',
            'page',
            'invoices',
            'projects',
            'editingInvoice',
            'editingItems',
            'nextInvoiceNo',
            'search',
            'totalInvoices',
            'totalBilled',
            'monthBilled'
        ));
    }

    /**
     * Store a new Client Invoice & redirect to exact preview
     */
    public function store(): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $inputs = $this->allInput();
        $errors = $this->validate($inputs, [
            'invoice_number'   => 'required|max:64',
            'invoice_date'     => 'required|date',
            'customer_details' => 'required',
            'reference_text'   => 'required|max:255',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $items = $this->parseItemsInput($inputs);
        if (empty($items)) {
            $this->withError('Please add at least one invoice line item.');
            $this->redirect(url('accountant/invoices'));
            return;
        }

        try {
            $payload = $this->buildInvoicePayload($inputs, $items);
            $payload['created_by'] = Session::get('user_id');

            $invoiceId = $db->insert('client_invoices', $payload);
            $this->saveInvoiceItems($db, $invoiceId, $items);

            AuditService::log(Session::get('user_id'), 'client_invoice.created', 'client_invoices', $invoiceId, [
                'invoice_number' => $payload['invoice_number'],
                'total_amount_due' => $payload['total_amount_due'],
            ]);

            $this->withSuccess("Invoice {$payload['invoice_number']} created successfully.");
            $this->redirect(url("accountant/invoices/{$invoiceId}/preview"));
        } catch (\Throwable $e) {
            $this->withError('Failed to save invoice: ' . $e->getMessage());
            $this->redirect(url('accountant/invoices'));
        }
    }

    /**
     * Update an existing Client Invoice
     */
    public function update(int $id): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $existing = $db->fetch("SELECT * FROM client_invoices WHERE id = ?", [$id]);
        if (!$existing) {
            $this->withError('Invoice not found.');
            $this->redirect(url('accountant/invoices'));
            return;
        }

        $inputs = $this->allInput();
        $errors = $this->validate($inputs, [
            'invoice_number'   => 'required|max:64',
            'invoice_date'     => 'required|date',
            'customer_details' => 'required',
            'reference_text'   => 'required|max:255',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $items = $this->parseItemsInput($inputs);
        if (empty($items)) {
            $this->withError('Please keep at least one invoice line item.');
            $this->redirect(url("accountant/invoices?edit={$id}"));
            return;
        }

        try {
            $payload = $this->buildInvoicePayload($inputs, $items);
            $db->update('client_invoices', $payload, ['id' => $id]);
            $db->delete('client_invoice_items', ['invoice_id' => $id]);
            $this->saveInvoiceItems($db, $id, $items);

            AuditService::log(Session::get('user_id'), 'client_invoice.updated', 'client_invoices', $id, [
                'invoice_number' => $payload['invoice_number'],
            ]);

            $this->withSuccess("Invoice {$payload['invoice_number']} updated.");
            $this->redirect(url("accountant/invoices/{$id}/preview"));
        } catch (\Throwable $e) {
            $this->withError('Failed to update invoice: ' . $e->getMessage());
            $this->redirect(url("accountant/invoices?edit={$id}"));
        }
    }

    /**
     * Delete a Client Invoice
     */
    public function delete(int $id): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $db->delete('client_invoices', ['id' => $id]);
        AuditService::log(Session::get('user_id'), 'client_invoice.deleted', 'client_invoices', $id);
        $this->withSuccess('Invoice deleted.');
        $this->redirect(url('accountant/invoices'));
    }

    /**
     * Exact HTML Live Preview Page matching uploaded UFOSE Software Invoice PDF
     */
    public function preview(int $id): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $invoice = $db->fetch(
            "SELECT ci.*, p.name AS project_name FROM client_invoices ci LEFT JOIN projects p ON ci.project_id = p.id WHERE ci.id = ?",
            [$id]
        );
        if (!$invoice) {
            $this->withError('Invoice not found.');
            $this->redirect(url('accountant/invoices'));
            return;
        }

        $items = $db->fetchAll("SELECT * FROM client_invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC, id ASC", [$id]);

        $layout = 'app';
        $title  = 'Invoice Preview — ' . $invoice['invoice_number'];
        $page   = 'invoices';

        $this->view('accountant.invoices.preview', compact('layout', 'title', 'page', 'invoice', 'items'));
    }

    /**
     * Download Exact Industry-Standard UFOSE Software Client Invoice PDF
     */
    public function downloadPdf(int $id): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $invoice = $db->fetch("SELECT * FROM client_invoices WHERE id = ?", [$id]);
        if (!$invoice) {
            $this->withError('Invoice not found.');
            $this->redirect(url('accountant/invoices'));
            return;
        }

        $items = $db->fetchAll("SELECT * FROM client_invoice_items WHERE invoice_id = ? ORDER BY sort_order ASC, id ASC", [$id]);
        $pdf = $this->renderInvoicePdfObject($invoice, $items);

        $safeNo = preg_replace('/[^A-Za-z0-9_-]+/', '_', $invoice['invoice_number']);
        $pdf->Output("Invoice_{$safeNo}.pdf", 'D');
        exit;
    }

    // =========================================================================
    // EXACT TCPDF RENDERER (PIXEL-ACCURATE LAYOUT, QR CODE & CIRCULAR STAMP)
    // =========================================================================

    private function renderInvoicePdfObject(array $inv, array $items): \TCPDF
    {
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('UFOSE SOFTWARE Finance Division');
        $pdf->SetAuthor($inv['company_name'] ?: 'UFOSE SOFTWARE');
        $pdf->SetTitle('Invoice - ' . $inv['invoice_number']);
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();

        // Load Sinhala Unicode font lazily on Windows if needed for රු. glyph
        $hasNirmala = false;
        if (str_contains((string) $inv['total_symbol'], 'රු')) {
            $hasNirmala = $this->loadNirmalaFont($pdf);
        }

        $x0 = 14.0;
        $totalW = 182.0;
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.32);

        // 1. TOP HEADER BAR: INVOICE | Client's Copy
        $y = 14.0;
        $headerH = 13.5;
        $pdf->Rect($x0, $y, $totalW, $headerH);
        $pdf->SetXY($x0 + 2.5, $y + 1.8);
        $pdf->SetFont('helvetica', 'B', 22.5);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(105, 10, 'INVOICE', 0, 0, 'L');

        $pdf->SetXY($x0 + 110, $y + 4.2);
        $pdf->SetFont('times', 'I', 12.5);
        $pdf->SetTextColor(75, 85, 99);
        $pdf->Cell($totalW - 112.5, 7, (string) $inv['copy_label'], 0, 0, 'R');
        $y += $headerH;

        // 2. COMPANY DETAILS + INVOICE METADATA GRID (3 columns, 2 metadata rows)
        $col1W = 78.0;
        $col2W = 50.0;
        $col3W = 54.0;

        $addrLines = array_filter(array_map('trim', explode("\n", str_replace("\r", '', (string) $inv['company_address']))));
        $addrCount = max(5, count($addrLines) + 1);
        $metaH = max(40.0, 9.0 + ($addrCount * 4.5));
        $halfH = $metaH / 2.0;

        // Outer boxes for Section 2
        $pdf->Rect($x0, $y, $col1W, $metaH);
        $pdf->Rect($x0 + $col1W, $y, $col2W, $halfH);
        $pdf->Rect($x0 + $col1W + $col2W, $y, $col3W, $halfH);
        $pdf->Rect($x0 + $col1W, $y + $halfH, $col2W, $halfH);
        $pdf->Rect($x0 + $col1W + $col2W, $y + $halfH, $col3W, $halfH);

        // Company Logo + Address inside Col 1
        $logoPath = dirname(__DIR__, 2) . '/assets/img/ufose_logo_flat.jpg';
        if (file_exists($logoPath)) {
            $pdf->Image($logoPath, $x0 + 2.5, $y + 3.2, 25.0, 0, 'JPG');
        }
        $pdf->SetXY($x0 + 29.0, $y + 3.0);
        $pdf->SetFont('helvetica', 'B', 9.8);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->MultiCell($col1W - 31.0, 4.4, (string) $inv['company_name'], 0, 'L');

        $pdf->SetXY($x0 + 29.0, $pdf->GetY() + 0.5);
        $pdf->SetFont('helvetica', '', 9.2);
        $pdf->SetTextColor(31, 41, 55);
        $pdf->MultiCell($col1W - 31.0, 4.3, implode("\n", $addrLines), 0, 'L');

        // Metadata Cells
        $pdf->SetTextColor(0, 0, 0);
        // Invoice #
        $pdf->SetXY($x0 + $col1W + 2.5, $y + 2.0);
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->Cell($col2W - 5.0, 5.0, 'Invoice #:', 0, 1, 'L');
        $pdf->SetX($x0 + $col1W + 2.5);
        $pdf->MultiCell($col2W - 5.0, 5.0, (string) $inv['invoice_number'], 0, 'L');

        // Invoice Date
        $pdf->SetXY($x0 + $col1W + $col2W + 2.5, $y + 2.0);
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->Cell($col3W - 5.0, 5.0, 'Invoice Date:', 0, 1, 'L');
        $pdf->SetX($x0 + $col1W + $col2W + 2.5);
        $pdf->SetFont('times', 'B', 11.2);
        $pdf->Cell($col3W - 5.0, 6.0, strtoupper(date('d M Y', strtotime((string) $inv['invoice_date']))), 0, 1, 'L');

        // Place of Supply
        $pdf->SetXY($x0 + $col1W + 2.5, $y + $halfH + 2.0);
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->Cell($col2W - 5.0, 5.0, 'Place of Supply:', 0, 1, 'L');
        $pdf->SetX($x0 + $col1W + 2.5);
        $pdf->SetFont('times', '', 11.0);
        $pdf->MultiCell($col2W - 5.0, 5.0, (string) $inv['place_of_supply'], 0, 'L');

        // Due Date
        $pdf->SetXY($x0 + $col1W + $col2W + 2.5, $y + $halfH + 2.0);
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->Cell($col3W - 5.0, 5.0, 'Due Date:', 0, 1, 'L');
        $pdf->SetX($x0 + $col1W + $col2W + 2.5);
        $pdf->SetFont('times', '', 11.0);
        $pdf->MultiCell($col3W - 5.0, 5.0, (string) $inv['due_date_text'], 0, 'L');

        $y += $metaH;

        // 3. CUSTOMER DETAILS + PROJECT REFERENCE
        $pdf->SetFont('times', '', 11.0);
        $custLines = max(1, $pdf->getNumLines((string) $inv['customer_details'], $col1W - 5.0));
        $refLines  = max(1, $pdf->getNumLines('Reference : ' . (string) $inv['reference_text'], ($col2W + $col3W) - 5.0));
        $custH = max(23.0, 9.5 + max($custLines, $refLines) * 5.0);

        $pdf->Rect($x0, $y, $col1W, $custH);
        $pdf->Rect($x0 + $col1W, $y, $col2W + $col3W, $custH);

        $pdf->SetXY($x0 + 2.5, $y + 2.0);
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->Cell($col1W - 5.0, 5.0, 'Customer Details:', 0, 1, 'L');
        $pdf->SetX($x0 + 2.5);
        $pdf->SetFont('times', '', 11.0);
        $pdf->MultiCell($col1W - 5.0, 5.0, (string) $inv['customer_details'], 0, 'L');

        $pdf->SetXY($x0 + $col1W + 2.5, $y + 2.0);
        $pdf->SetFont('times', '', 11.0);
        $pdf->MultiCell(($col2W + $col3W) - 5.0, 5.0, 'Reference : ' . (string) $inv['reference_text'], 0, 'L');

        $y += $custH;

        // 4. LINE ITEMS TABLE
        $wCols = [12.0, 66.0, 40.0, 26.0, 38.0]; // sum = 182mm
        $curCode = (string) $inv['currency_code'];

        $drawTableHead = function () use ($pdf, $x0, &$y, $wCols, $curCode) {
            $headH = 13.0;
            $cx = $x0;
            foreach ($wCols as $cw) {
                $pdf->Rect($cx, $y, $cw, $headH);
                $cx += $cw;
            }
            $pdf->SetFont('times', 'B', 11.0);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetXY($x0 + 1.8, $y + 2.2);
            $pdf->Cell($wCols[0] - 3.6, 5.5, '#', 0, 0, 'L');
            $pdf->SetXY($x0 + $wCols[0] + 2.2, $y + 2.2);
            $pdf->Cell($wCols[1] - 4.4, 5.5, 'Item Description', 0, 0, 'L');
            $pdf->SetXY($x0 + $wCols[0] + $wCols[1] + 2.2, $y + 1.6);
            $pdf->MultiCell($wCols[2] - 4.4, 4.9, "Total Project\nValue ({$curCode})", 0, 'L');
            $pdf->SetXY($x0 + $wCols[0] + $wCols[1] + $wCols[2] + 2.2, $y + 2.2);
            $pdf->Cell($wCols[3] - 4.4, 5.5, 'Milestone %', 0, 0, 'L');
            $pdf->SetXY($x0 + $wCols[0] + $wCols[1] + $wCols[2] + $wCols[3] + 2.2, $y + 1.6);
            $pdf->MultiCell($wCols[4] - 4.7, 4.9, "Amount Due\n({$curCode})", 0, 'R');
            $y += $headH;
        };

        $drawColBorders = function (float $topY, float $height) use ($pdf, $x0, $totalW, $wCols) {
            $cx = $x0;
            $pdf->Line($cx, $topY, $cx, $topY + $height);
            foreach ($wCols as $cw) {
                $cx += $cw;
                $pdf->Line($cx, $topY, $cx, $topY + $height);
            }
        };

        $drawTableHead();

        // Item Rows (continuous vertical borders, no horizontal divider between items)
        foreach ($items as $idx => $it) {
            $pdf->SetFont('times', 'B', 11.0);
            $descLines = max(1, $pdf->getNumLines((string) $it['description'], $wCols[1] - 4.4));
            $valLines = $it['value_display_mode'] === 'paid_breakdown' ? 3 : ($it['value_display_mode'] === 'paid_deduction' ? 2 : 1);
            $rowH = max(18.0, 7.0 + max($descLines, $valLines) * 5.2);

            if ($y + $rowH > 236) {
                $pdf->Line($x0, $y, $x0 + $totalW, $y);
                $pdf->AddPage();
                $y = 14.0;
                $drawTableHead();
            }

            $drawColBorders($y, $rowH);

            // #
            $pdf->SetFont('times', '', 11.0);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetXY($x0 + 1.8, $y + 2.5);
            $pdf->Cell($wCols[0] - 3.6, 5.5, (string) ($idx + 1), 0, 0, 'L');

            // Description
            $pdf->SetFont('times', 'B', 11.0);
            $pdf->SetXY($x0 + $wCols[0] + 2.2, $y + 2.5);
            $pdf->MultiCell($wCols[1] - 4.4, 5.2, (string) $it['description'], 0, 'L');

            // Total Project Value (LKR) + Paid Breakdown
            $vx = $x0 + $wCols[0] + $wCols[1] + 2.2;
            $vw = $wCols[2] - 4.4;
            $vy = $y + 2.5;
            $pv   = (float) $it['project_value'];
            $paid = (float) $it['paid_amount'];

            $pdf->SetXY($vx, $vy);
            $pdf->SetFont('times', '', 11.0);
            $pdf->SetTextColor(0, 0, 0);
            if ($it['value_display_mode'] === 'paid_deduction') {
                $pdf->Cell($vw, 5.2, number_format($pv, 2) . ' -', 0, 1, 'L');
                $pdf->SetX($vx);
                $pdf->SetTextColor(220, 38, 38);
                $pdf->Cell($vw, 5.2, number_format($paid, 2) . ' (paid)', 0, 1, 'L');
            } elseif ($it['value_display_mode'] === 'paid_breakdown') {
                $pdf->Cell($vw, 5.2, number_format($pv, 2), 0, 1, 'L');
                $pdf->SetXY($vx, $vy + 6.0);
                $pdf->SetFont('times', 'B', 11.0);
                $pdf->SetTextColor(29, 78, 216);
                $pdf->Cell($vw, 5.2, number_format($paid, 2), 0, 1, 'L');
                $pdf->SetX($vx);
                $pdf->Cell($vw, 5.2, number_format(max(0.0, $pv - $paid), 2), 0, 1, 'L');
            } else {
                $pdf->Cell($vw, 5.2, number_format($pv, 2), 0, 1, 'L');
            }

            // Milestone %
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('times', '', 11.0);
            $pdf->SetXY($x0 + $wCols[0] + $wCols[1] + $wCols[2] + 2.2, $y + 2.5);
            $pdf->Cell($wCols[3] - 4.4, 5.5, (string) ($it['milestone_label'] ?: '—'), 0, 0, 'L');

            // Amount Due (LKR) — right-aligned directly above Totals column
            $due = (float) $it['amount_due'];
            $pdf->SetFont('times', 'B', 11.2);
            $pdf->SetXY($x0 + $wCols[0] + $wCols[1] + $wCols[2] + $wCols[3] + 2.2, $y + 2.5);
            $pdf->Cell($wCols[4] - 4.7, 5.5, $due > 0 ? number_format($due, 2) : '', 0, 0, 'R');

            $y += $rowH;
        }

        // Balanced spacer row inside item columns matching screenshot proportions
        if ($y < 148) {
            $padH = min(16.0, 152.0 - $y);
            if ($padH > 4) {
                $drawColBorders($y, $padH);
                $y += $padH;
            }
        }
        $pdf->Line($x0, $y, $x0 + $totalW, $y);

        // 5. TOTALS BLOCK (Every right-side price shares exact right edge: $rightEdge)
        $amtColX    = $x0 + $wCols[0] + $wCols[1] + $wCols[2] + $wCols[3]; // x0 + 144
        $amtColW    = $wCols[4] - 2.5; // 35.5
        $rightEdge  = $x0 + $totalW - 2.5; // 193.5mm
        $lblEndX    = $amtColX - 2.0; // label right edge cleanly left of price column

        // Row A: Total Items / Qty | Taxable Amount | value
        $sumH = 8.2;
        $pdf->Rect($x0, $y, $totalW, $sumH);
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY($x0 + 2.5, $y + 1.4);
        $pdf->Cell(74, 5.5, 'Total Items / Qty : ' . count($items), 0, 0, 'L');
        $pdf->SetXY($lblEndX - 62.0, $y + 1.4);
        $pdf->Cell(62.0, 5.5, 'Taxable Amount', 0, 0, 'R');
        $pdf->SetXY($amtColX, $y + 1.4);
        $pdf->Cell($amtColW, 5.5, number_format((float) $inv['taxable_amount'], 2), 0, 0, 'R');
        $y += $sumH;

        // Row B: Tax (VAT X%) | value
        $pdf->Rect($x0, $y, $totalW, $sumH);
        $pdf->SetXY($lblEndX - 62.0, $y + 1.4);
        $pdf->Cell(62.0, 5.5, 'Tax (VAT ' . rtrim(rtrim(number_format((float) $inv['tax_rate'], 2), '0'), '.') . '%)', 0, 0, 'R');
        $pdf->SetXY($amtColX, $y + 1.4);
        $pdf->Cell($amtColW, 5.5, number_format((float) $inv['tax_amount'], 2), 0, 0, 'R');
        $y += $sumH;

        // Row C: Total Amount Due + In Words
        $wordsH = 21.0;
        $pdf->Rect($x0, $y, $totalW, $wordsH);
        $pdf->SetXY($lblEndX - 62.0, $y + 2.0);
        $pdf->SetFont('times', 'B', 11.5);
        $pdf->Cell(62.0, 6.0, 'Total Amount Due', 0, 0, 'R');

        $amtStr  = number_format((float) $inv['total_amount_due'], 2);
        $sym     = (string) ($inv['total_symbol'] ?: 'Rs.');
        $ruImg   = dirname(__DIR__, 2) . '/assets/img/ru_symbol.jpg';
        if (str_contains($sym, 'රු') && file_exists($ruImg)) {
            $pdf->SetFont('times', 'B', 11.5);
            $numStr = ' ' . $amtStr;
            $numW   = $pdf->GetStringWidth($numStr);
            $symH   = 3.4;
            $symW   = 4.35;
            $pdf->Image($ruImg, $rightEdge - $numW - $symW - 0.4, $y + 3.0, $symW, $symH, 'JPG');
            $pdf->SetXY($rightEdge - $numW, $y + 2.0);
            $pdf->Cell($numW, 6.0, $numStr, 0, 0, 'R');
        } else {
            $pdf->SetFont('times', 'B', 11.5);
            $fallbackSym = str_contains($sym, 'රු') ? 'Rs.' : $sym;
            $pdf->SetXY($amtColX, $y + 2.0);
            $pdf->Cell($amtColW, 6.0, $fallbackSym . ' ' . $amtStr, 0, 0, 'R');
        }

        // Amount in words line (cleanly right-aligned to $rightEdge)
        $pdf->SetFont('times', 'B', 11.0);
        $labelText = 'Total amount (in words): ';
        $labelW    = $pdf->GetStringWidth($labelText);
        $wordsText = (string) $inv['amount_in_words'];
        $pdf->SetFont('times', '', 11.0);
        $valW = $pdf->GetStringWidth($wordsText);
        $fullWordsX = max($x0 + 3.0, $rightEdge - ($labelW + $valW));
        $pdf->SetXY($fullWordsX, $y + 11.2);
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->Cell($labelW, 6.0, $labelText, 0, 0, 'L');
        $pdf->SetFont('times', '', 11.0);
        $pdf->Cell($valW + 1.0, 6.0, $wordsText, 0, 0, 'L');
        $y += $wordsH;

        // 6. BOTTOM SECTION: BANK DETAILS | OFFICIAL STAMP (No QR Code)
        $botH = 44.0;
        $bankAreaW = 128.0;
        $stampAreaW = $totalW - $bankAreaW; // 54mm
        $pdf->Rect($x0, $y, $bankAreaW, $botH);
        $pdf->Rect($x0 + $bankAreaW, $y, $stampAreaW, $botH);

        // Bank Details Text
        $pdf->SetXY($x0 + 2.5, $y + 2.8);
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->Cell(120, 5.5, 'Bank Details for Remittance:', 0, 1, 'L');

        $pdf->SetXY($x0 + 2.5, $y + 10.4);
        $pdf->SetFont('times', '', 11.0);
        $accLblW = $pdf->GetStringWidth('Account Name: ');
        $pdf->Cell($accLblW, 5.5, 'Account Name: ', 0, 0, 'L');
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->Cell(118 - $accLblW, 5.5, (string) $inv['bank_account_name'], 0, 1, 'L');

        $pdf->SetX($x0 + 2.5);
        $pdf->SetFont('times', '', 11.0);
        $pdf->Cell(118, 5.5, 'Bank: ' . (string) $inv['bank_name'], 0, 1, 'L');

        $pdf->SetX($x0 + 2.5);
        $pdf->Cell(118, 5.5, 'Branch: ' . (string) $inv['bank_branch'], 0, 1, 'L');

        $pdf->SetX($x0 + 2.5);
        $pdf->SetFont('times', 'B', 11.0);
        $pdf->Cell(118, 5.8, 'Account Number : ' . (string) $inv['bank_account_number'], 0, 1, 'L');

        // For UFOSE Software + Official UfoseStamp Image
        $pdf->SetXY($x0 + $bankAreaW + 2, $y + 2.2);
        $pdf->SetFont('times', '', 10.0);
        $pdf->SetTextColor(75, 85, 99);
        $pdf->Cell($stampAreaW - 4, 5.0, 'For ' . (string) $inv['company_name'], 0, 1, 'C');

        $stampPath = dirname(__DIR__, 2) . '/assets/img/ufose_stamp_flat.png';
        if (file_exists($stampPath)) {
            $stampSize = 32.0;
            $stampX = $x0 + $bankAreaW + (($stampAreaW - $stampSize) / 2.0);
            $pdf->Image($stampPath, $stampX, $y + 9.0, $stampSize, $stampSize, 'PNG');
        } else {
            $this->drawOfficialCircularStamp(
                $pdf,
                $x0 + $bankAreaW + ($stampAreaW / 2.0),
                $y + 25.5,
                15.0,
                $logoPath
            );
        }

        $y += $botH;

        // 7. FOOTER BELOW BOX
        $pdf->SetXY($x0, $y + 5.0);
        $pdf->SetFont('times', 'I', 10.0);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->Cell($totalW, 5.5, 'E-Invoice only auto Generated | www.ufosesoftware.com | Ufose Software Company - Finance Division', 0, 0, 'C');

        return $pdf;
    }

    /**
     * Draw crisp blue circular UFOSE Software official stamp in TCPDF vector coordinates
     */
    private function drawOfficialCircularStamp(\TCPDF $pdf, float $cx, float $cy, float $r, string $logoPath): void
    {
        $pdf->SetDrawColor(29, 78, 216);
        $pdf->SetLineWidth(0.55);
        $pdf->Circle($cx, $cy, $r);

        $pdf->SetLineWidth(0.25);
        $pdf->Circle($cx, $cy, $r - 4.6);

        // Decorative border dots
        $pdf->SetFillColor(100, 116, 139);
        foreach ([15, 28, 152, 165, 195, 208, 332, 345] as $deg) {
            $rad = deg2rad($deg);
            $px = $cx + ($r - 2.3) * cos($rad);
            $py = $cy - ($r - 2.3) * sin($rad);
            $pdf->Circle($px, $py, 0.52, 0, 360, 'F');
        }

        // Top circular text: UFOSE SOFTWARE
        $pdf->SetTextColor(29, 78, 216);
        $pdf->SetFont('helvetica', 'B', 6.4);
        $this->drawArcText($pdf, $cx, $cy, $r - 2.4, 'UFOSE SOFTWARE', 142, 38, false);

        // Bottom circular text: CONFIDENTIAL
        $this->drawArcText($pdf, $cx, $cy, $r - 2.4, 'CONFIDENTIAL', 222, 318, true);

        // Centered miniature logo inside ring
        if (file_exists($logoPath)) {
            $pdf->Image($logoPath, $cx - 5.8, $cy - 4.0, 11.6, 0, 'JPG');
        } else {
            $pdf->SetXY($cx - 7, $cy - 2);
            $pdf->SetFont('helvetica', 'B', 6.5);
            $pdf->SetTextColor(22, 163, 74);
            $pdf->Cell(14, 4, 'UFOSE', 0, 0, 'C');
        }

        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetTextColor(0, 0, 0);
    }

    private function drawArcText(\TCPDF $pdf, float $cx, float $cy, float $radius, string $text, float $startDeg, float $endDeg, bool $bottom): void
    {
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $n = count($chars);
        if ($n === 0) {
            return;
        }
        $step = $n > 1 ? ($endDeg - $startDeg) / ($n - 1) : 0.0;

        foreach ($chars as $i => $ch) {
            $deg = $startDeg + ($i * $step);
            $rad = deg2rad($deg);
            $px = $cx + $radius * cos($rad);
            $py = $cy - $radius * sin($rad);
            $rot = $bottom ? ($deg - 270) : ($deg - 90);

            $pdf->StartTransform();
            $pdf->Rotate($rot, $px, $py);
            $pdf->SetXY($px - 1.5, $py - 1.5);
            $pdf->Cell(3.0, 3.0, $ch, 0, 0, 'C');
            $pdf->StopTransform();
        }
    }

    private function loadNirmalaFont(\TCPDF $pdf): bool
    {
        $cacheDir = dirname(__DIR__, 2) . '/storage/tcpdf_fonts/';
        $fontDef  = $cacheDir . 'nirmala.php';

        if (!file_exists($fontDef) && file_exists('C:/Windows/Fonts/NIRMALA.TTF')) {
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0775, true);
            }
            @\TCPDF_FONTS::addTTFfont('C:/Windows/Fonts/NIRMALA.TTF', 'TrueTypeUnicode', '', 96, $cacheDir);
        }

        if (file_exists($fontDef)) {
            $pdf->AddFont('nirmala', '', $fontDef);
            return true;
        }
        return false;
    }

    private function buildQrSvg(string $content): string
    {
        $qrPath = dirname(__DIR__, 2) . '/vendor/tecnickcom/tcpdf/tcpdf_barcodes_2d.php';
        if (!class_exists(\TCPDF2DBarcode::class) && file_exists($qrPath)) {
            require_once $qrPath;
        }
        $qr = new \TCPDF2DBarcode($content, 'QRCODE,M');
        return $qr->getBarcodeSVGcode(3, 3, '#000000');
    }

    private function buildQrContent(array $inv): string
    {
        if (!empty($inv['qr_payload'])) {
            return (string) $inv['qr_payload'];
        }
        return "UFOSE SOFTWARE E-INVOICE\n"
            . "Inv#: {$inv['invoice_number']}\n"
            . "Date: {$inv['invoice_date']}\n"
            . "Client: " . strtok((string) $inv['customer_details'], "\r\n") . "\n"
            . "Amount: {$inv['currency_code']} " . number_format((float) $inv['total_amount_due'], 2) . "\n"
            . "Bank: {$inv['bank_name']} ({$inv['bank_branch']}) Acct: {$inv['bank_account_number']}";
    }

    // =========================================================================
    // PAYLOAD PARSING, SEQUENTIAL NUMBERING & NUMBER-TO-WORDS
    // =========================================================================

    private function parseItemsInput(array $inputs): array
    {
        $descs = $inputs['item_description'] ?? [];
        $vals  = $inputs['item_project_value'] ?? [];
        $paids = $inputs['item_paid_amount'] ?? [];
        $modes = $inputs['item_value_mode'] ?? [];
        $miles = $inputs['item_milestone'] ?? [];
        $dues  = $inputs['item_amount_due'] ?? [];

        if (!is_array($descs)) {
            return [];
        }

        $clean = [];
        foreach ($descs as $i => $desc) {
            $desc = trim((string) $desc);
            if ($desc === '') {
                continue;
            }
            $pv   = (float) str_replace(',', '', (string) ($vals[$i] ?? 0));
            $paid = (float) str_replace(',', '', (string) ($paids[$i] ?? 0));
            $mode = in_array($modes[$i] ?? 'simple', ['simple', 'paid_deduction', 'paid_breakdown'], true)
                ? (string) $modes[$i]
                : 'simple';
            $mile = trim((string) ($miles[$i] ?? ''));
            $due  = (float) str_replace(',', '', (string) ($dues[$i] ?? 0));

            $clean[] = [
                'description' => $desc,
                'project_value' => round(max(0.0, $pv), 2),
                'paid_amount' => round(max(0.0, $paid), 2),
                'value_display_mode' => $mode,
                'milestone_label' => mb_substr($mile, 0, 32),
                'amount_due' => round(max(0.0, $due), 2),
            ];
        }
        return $clean;
    }

    private function buildInvoicePayload(array $inputs, array $items): array
    {
        $taxable = 0.0;
        foreach ($items as $it) {
            $taxable += (float) $it['amount_due'];
        }
        $taxable  = round($taxable, 2);
        $taxRate  = max(0.0, min(100.0, (float) ($inputs['tax_rate'] ?? 0)));
        $taxAmt   = round($taxable * ($taxRate / 100.0), 2);
        $totalDue = round($taxable + $taxAmt, 2);

        $currency = strtoupper(trim((string) ($inputs['currency_code'] ?? 'LKR'))) ?: 'LKR';
        $symbol   = trim((string) ($inputs['total_symbol'] ?? 'රු.')) ?: 'රු.';
        $words    = trim((string) ($inputs['amount_in_words'] ?? ''));
        if ($words === '') {
            $words = $this->numberToWords($totalDue, $currency);
        }

        $defaultAddr = "263/1 Franklandwattha,\n1 st Lane, Veyangoda.\nSri Lanka.\n+94 76 581 9302\nwww.ufosesoftware.com";

        return [
            'project_id'          => !empty($inputs['project_id']) ? (int) $inputs['project_id'] : null,
            'invoice_number'      => mb_substr(trim((string) $inputs['invoice_number']), 0, 64),
            'copy_label'          => mb_substr(trim((string) ($inputs['copy_label'] ?? "Client's Copy")) ?: "Client's Copy", 0, 60),
            'invoice_date'        => $inputs['invoice_date'],
            'place_of_supply'     => mb_substr(trim((string) ($inputs['place_of_supply'] ?? 'Western Province')) ?: 'Western Province', 0, 120),
            'due_date_text'       => mb_substr(trim((string) ($inputs['due_date_text'] ?? 'Immediate on Receipt')) ?: 'Immediate on Receipt', 0, 120),
            'customer_details'    => trim((string) $inputs['customer_details']),
            'reference_text'      => mb_substr(trim((string) $inputs['reference_text']), 0, 255),
            'currency_code'       => mb_substr($currency, 0, 10),
            'total_symbol'        => mb_substr($symbol, 0, 16),
            'tax_rate'            => $taxRate,
            'taxable_amount'      => $taxable,
            'tax_amount'          => $taxAmt,
            'total_amount_due'    => $totalDue,
            'amount_in_words'     => mb_substr($words, 0, 500),
            'company_name'        => mb_substr(trim((string) ($inputs['company_name'] ?? 'UFOSE SOFTWARE')) ?: 'UFOSE SOFTWARE', 0, 150),
            'company_address'     => trim((string) ($inputs['company_address'] ?? '')) ?: $defaultAddr,
            'bank_account_name'   => mb_substr(trim((string) ($inputs['bank_account_name'] ?? 'J.S.T Jayasinghe')) ?: 'J.S.T Jayasinghe', 0, 150),
            'bank_name'           => mb_substr(trim((string) ($inputs['bank_name'] ?? 'Hatton National Bank')) ?: 'Hatton National Bank', 0, 150),
            'bank_branch'         => mb_substr(trim((string) ($inputs['bank_branch'] ?? 'Veyangoda')) ?: 'Veyangoda', 0, 150),
            'bank_account_number' => mb_substr(trim((string) ($inputs['bank_account_number'] ?? '214020011780')) ?: '214020011780', 0, 100),
            'qr_payload'          => mb_substr(trim((string) ($inputs['qr_payload'] ?? '')), 0, 500) ?: null,
        ];
    }

    private function saveInvoiceItems(Database $db, int $invoiceId, array $items): void
    {
        foreach ($items as $idx => $it) {
            $db->insert('client_invoice_items', [
                'invoice_id'         => $invoiceId,
                'sort_order'         => $idx + 1,
                'description'        => $it['description'],
                'project_value'      => $it['project_value'],
                'paid_amount'        => $it['paid_amount'],
                'value_display_mode' => $it['value_display_mode'],
                'milestone_label'    => $it['milestone_label'],
                'amount_due'         => $it['amount_due'],
            ]);
        }
    }

    private function suggestNextInvoiceNumber(Database $db): string
    {
        $nextSeq = (int) $db->fetchColumn("SELECT COALESCE(MAX(id), 0) + 1 FROM client_invoices");
        return 'UFOSE/INV/' . date('Y') . '/WSJ-' . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    private function numberToWords(float $amount, string $currency = 'LKR'): string
    {
        $whole = (int) floor($amount);
        $cents = (int) round(($amount - $whole) * 100);
        if ($cents === 100) {
            $whole++;
            $cents = 0;
        }

        $unitName = $currency === 'USD' ? 'Dollars' : 'Rupees';
        $words = $whole === 0 ? 'Zero' : $this->intToEnglish($whole);
        $res = "{$words} {$unitName}";
        if ($cents > 0) {
            $subName = $currency === 'USD' ? 'Cents' : 'Cents';
            $res .= ' and ' . $this->intToEnglish($cents) . " {$subName}";
        }
        return $res . ' Only.';
    }

    private function intToEnglish(int $n): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $scales = ['', 'Thousand', 'Million', 'Billion'];

        if ($n === 0) {
            return 'Zero';
        }

        $parts = [];
        $scaleIdx = 0;
        while ($n > 0) {
            $chunk = $n % 1000;
            if ($chunk > 0) {
                $chunkWords = '';
                $h = intdiv($chunk, 100);
                $rem = $chunk % 100;
                if ($h > 0) {
                    $chunkWords .= $ones[$h] . ' Hundred';
                }
                if ($rem > 0) {
                    $chunkWords .= ($chunkWords !== '' ? ' ' : '');
                    if ($rem < 20) {
                        $chunkWords .= $ones[$rem];
                    } else {
                        $chunkWords .= $tens[intdiv($rem, 10)];
                        if ($rem % 10 > 0) {
                            $chunkWords .= ' ' . $ones[$rem % 10];
                        }
                    }
                }
                if ($scales[$scaleIdx] !== '') {
                    $chunkWords .= ' ' . $scales[$scaleIdx];
                }
                array_unshift($parts, $chunkWords);
            }
            $n = intdiv($n, 1000);
            $scaleIdx++;
        }
        return implode(' ', $parts);
    }

    private function ensureSchema(Database $db): void
    {
        if (empty($db->fetchAll("SHOW TABLES LIKE 'client_invoices'"))) {
            $db->getConnection()->exec("
                CREATE TABLE IF NOT EXISTS `client_invoices` (
                  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  `project_id` INT UNSIGNED NULL,
                  `invoice_number` VARCHAR(64) NOT NULL,
                  `copy_label` VARCHAR(60) NOT NULL DEFAULT 'Client''s Copy',
                  `invoice_date` DATE NOT NULL,
                  `place_of_supply` VARCHAR(120) NOT NULL DEFAULT 'Western Province',
                  `due_date_text` VARCHAR(120) NOT NULL DEFAULT 'Immediate on Receipt',
                  `customer_details` TEXT NOT NULL,
                  `reference_text` VARCHAR(255) NOT NULL,
                  `currency_code` VARCHAR(10) NOT NULL DEFAULT 'LKR',
                  `total_symbol` VARCHAR(16) NOT NULL DEFAULT 'රු.',
                  `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                  `taxable_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `tax_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `total_amount_due` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `amount_in_words` VARCHAR(500) NOT NULL,
                  `company_name` VARCHAR(150) NOT NULL DEFAULT 'UFOSE SOFTWARE',
                  `company_address` TEXT NOT NULL,
                  `bank_account_name` VARCHAR(150) NOT NULL DEFAULT 'J.S.T Jayasinghe',
                  `bank_name` VARCHAR(150) NOT NULL DEFAULT 'Hatton National Bank',
                  `bank_branch` VARCHAR(150) NOT NULL DEFAULT 'Veyangoda',
                  `bank_account_number` VARCHAR(100) NOT NULL DEFAULT '214020011780',
                  `qr_payload` VARCHAR(500) NULL,
                  `created_by` INT UNSIGNED NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  INDEX `idx_ci_project` (`project_id`),
                  INDEX `idx_ci_number` (`invoice_number`),
                  INDEX `idx_ci_date` (`invoice_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }

        if (empty($db->fetchAll("SHOW TABLES LIKE 'client_invoice_items'"))) {
            $db->getConnection()->exec("
                CREATE TABLE IF NOT EXISTS `client_invoice_items` (
                  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  `invoice_id` INT UNSIGNED NOT NULL,
                  `sort_order` INT UNSIGNED NOT NULL DEFAULT 1,
                  `description` TEXT NOT NULL,
                  `project_value` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `value_display_mode` ENUM('simple','paid_deduction','paid_breakdown') NOT NULL DEFAULT 'simple',
                  `milestone_label` VARCHAR(32) NULL,
                  `amount_due` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  INDEX `idx_cii_invoice` (`invoice_id`),
                  CONSTRAINT `fk_cii_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `client_invoices`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }
    }
}
