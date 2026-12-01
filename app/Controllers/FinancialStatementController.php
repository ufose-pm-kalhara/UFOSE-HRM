<?php
/**
 * FinancialStatementController — Industry-standard Profit & Loss (Income Statement),
 * Classified Balance Sheet (Statement of Financial Position), and Cash Flow Statement (IAS 7)
 * with full XLSX (multi-sheet + formulas + native chart) and executive PDF export.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\AuditService;
use App\Services\XlsxExportService;

class FinancialStatementController extends Controller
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
     * Render Accountant Financial Statements Workspace (P&L, Balance Sheet, Cash Flow)
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $ctx = $this->resolveContext($db);
        $dataset = $this->buildStatementsDataset($db, $ctx);

        $statements = $db->fetchAll(
            "SELECT * FROM financial_statements ORDER BY period_to DESC, id DESC"
        );

        $whereStmt = $ctx['statement_id'] ? '(statement_id = ? OR statement_id IS NULL)' : 'statement_id IS NULL';
        $params = $ctx['statement_id'] ? [$ctx['statement_id']] : [];
        $customItems = $db->fetchAll(
            "SELECT * FROM financial_statement_items WHERE {$whereStmt} ORDER BY statement_type ASC, account_code ASC, item_date DESC, id DESC",
            $params
        );

        $layout = 'app';
        $title = 'Financial Statements (P&L, Balance Sheet, Cash Flow)';
        $page = 'statements';

        $this->view('accountant.statements.index', compact(
            'layout',
            'title',
            'page',
            'ctx',
            'dataset',
            'statements',
            'customItems'
        ));
    }

    /**
     * Save a named Financial Statement Period / Snapshot Configuration
     */
    public function storeStatement(): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $inputs = $this->allInput();
        $errors = $this->validate($inputs, [
            'title' => 'required|max:191',
            'period_from' => 'required|date',
            'period_to' => 'required|date',
            'as_of_date' => 'required|date',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $from = $inputs['period_from'];
        $to   = $inputs['period_to'];
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $openingCash = (float) str_replace(',', '', (string) ($inputs['opening_cash'] ?? 0));
        $taxRate     = max(0.0, min(100.0, (float) ($inputs['tax_rate'] ?? 0)));
        $currency    = trim((string) ($inputs['currency'] ?? 'Rs')) ?: 'Rs';

        $id = $db->insert('financial_statements', [
            'title'        => trim($inputs['title']),
            'period_from'  => $from,
            'period_to'    => $to,
            'as_of_date'   => $inputs['as_of_date'],
            'opening_cash' => $openingCash,
            'tax_rate'     => $taxRate,
            'currency'     => mb_substr($currency, 0, 10),
            'notes'        => trim((string) ($inputs['notes'] ?? '')),
            'created_by'   => Session::get('user_id'),
        ]);

        AuditService::log(Session::get('user_id'), 'financial_statement.created', 'financial_statements', $id, [
            'title' => $inputs['title'],
        ]);

        $this->withSuccess('Financial statement period saved successfully.');
        $this->redirect(url("accountant/statements?statement_id={$id}"));
    }

    /**
     * Delete a saved Financial Statement Period
     */
    public function deleteStatement(int $id): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $db->delete('financial_statements', ['id' => $id]);
        AuditService::log(Session::get('user_id'), 'financial_statement.deleted', 'financial_statements', $id);
        $this->withSuccess('Statement period deleted.');
        $this->redirect(url('accountant/statements'));
    }

    /**
     * Store a custom P&L, Balance Sheet, or Cash Flow Line Item / Account
     */
    public function storeItem(): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $inputs = $this->allInput();
        if (isset($inputs['amount'])) {
            $inputs['amount'] = str_replace(',', '', (string) $inputs['amount']);
        }

        $errors = $this->validate($inputs, [
            'statement_type' => 'required|in:pnl,balance_sheet,cash_flow',
            'category'       => 'required|max:64',
            'name'           => 'required|max:191',
            'amount'         => 'required|numeric',
            'item_date'      => 'required|date',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        if (!$this->isValidCategory($inputs['statement_type'], $inputs['category'])) {
            $this->withError('Invalid category selected for the chosen statement type.');
            $this->redirect($this->buildRedirectUrl($inputs));
            return;
        }

        $stmtId = !empty($inputs['statement_id']) ? (int) $inputs['statement_id'] : null;
        $code   = trim((string) ($inputs['account_code'] ?? ''));
        if ($code === '') {
            $code = $this->defaultAccountCode($inputs['category']);
        }

        try {
            $id = $db->insert('financial_statement_items', [
                'statement_id'   => $stmtId,
                'statement_type' => $inputs['statement_type'],
                'category'       => $inputs['category'],
                'account_code'   => mb_substr($code, 0, 20),
                'name'           => trim($inputs['name']),
                'amount'         => abs((float) $inputs['amount']),
                'item_date'      => $inputs['item_date'],
                'is_outflow'     => !empty($inputs['is_outflow']) ? 1 : 0,
                'notes'          => trim((string) ($inputs['notes'] ?? '')),
                'created_by'     => Session::get('user_id'),
            ]);

            AuditService::log(Session::get('user_id'), 'financial_statement_item.created', 'financial_statement_items', $id, [
                'statement_type' => $inputs['statement_type'],
                'category'       => $inputs['category'],
                'name'           => $inputs['name'],
            ]);

            $this->withSuccess('Statement line item added successfully.');
        } catch (\Throwable $e) {
            $this->withError('Failed to save line item: ' . $e->getMessage());
        }
        $this->redirect($this->buildRedirectUrl($inputs));
    }

    /**
     * Update an existing Statement Line Item
     */
    public function updateItem(int $id): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $inputs = $this->allInput();
        if (isset($inputs['amount'])) {
            $inputs['amount'] = str_replace(',', '', (string) $inputs['amount']);
        }

        $errors = $this->validate($inputs, [
            'statement_type' => 'required|in:pnl,balance_sheet,cash_flow',
            'category'       => 'required|max:64',
            'name'           => 'required|max:191',
            'amount'         => 'required|numeric',
            'item_date'      => 'required|date',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        if (!$this->isValidCategory($inputs['statement_type'], $inputs['category'])) {
            $this->withError('Invalid category for this statement type.');
            $this->redirect($this->buildRedirectUrl($inputs));
            return;
        }

        $code = trim((string) ($inputs['account_code'] ?? ''));
        if ($code === '') {
            $code = $this->defaultAccountCode($inputs['category']);
        }

        $db->update('financial_statement_items', [
            'statement_type' => $inputs['statement_type'],
            'category'       => $inputs['category'],
            'account_code'   => mb_substr($code, 0, 20),
            'name'           => trim($inputs['name']),
            'amount'         => abs((float) $inputs['amount']),
            'item_date'      => $inputs['item_date'],
            'is_outflow'     => !empty($inputs['is_outflow']) ? 1 : 0,
            'notes'          => trim((string) ($inputs['notes'] ?? '')),
        ], ['id' => $id]);

        AuditService::log(Session::get('user_id'), 'financial_statement_item.updated', 'financial_statement_items', $id);
        $this->withSuccess('Statement line item updated.');
        $this->redirect($this->buildRedirectUrl($inputs));
    }

    /**
     * Delete a Statement Line Item
     */
    public function deleteItem(int $id): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $db->delete('financial_statement_items', ['id' => $id]);
        AuditService::log(Session::get('user_id'), 'financial_statement_item.deleted', 'financial_statement_items', $id);
        $this->withSuccess('Statement line item removed.');
        $this->redirect($_SERVER['HTTP_REFERER'] ?? url('accountant/statements'));
    }

    /**
     * Export Multi-Sheet Styled Excel Workbook (.xlsx) with Formulas & Native Chart
     */
    public function exportXLSX(): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $ctx = $this->resolveContext($db);
        $data = $this->buildStatementsDataset($db, $ctx);
        $scope = $this->resolveExportScope((string) $this->input('statement', 'all'));
        $cur = $ctx['currency'];

        $xlsx = new XlsxExportService();

        if ($scope === 'all') {
            $summaryRows = [
                ['height' => 28, 'cells' => [['v' => "UFOSE SOFTWARE — Executive Financial Package ({$ctx['from']} to {$ctx['to']})", 't' => 's', 's' => 1]]],
                ['height' => 20, 'cells' => [['v' => "Statement: {$ctx['title']}  |  Balance Sheet As Of: {$ctx['as_of']}  |  Currency: {$cur}  |  Generated: " . date('M d, Y h:i A'), 't' => 's', 's' => 2]]],
                ['height' => 10, 'cells' => []],
                ['height' => 24, 'cells' => [
                    ['v' => 'Financial Statement Metric', 't' => 's', 's' => 4],
                    ['v' => "Amount ({$cur})", 't' => 's', 's' => 6],
                    ['v' => 'Key Ratio / Audit Note', 't' => 's', 's' => 4],
                ]],
                ['cells' => [['v' => 'Total Operating Revenue', 't' => 's', 's' => 7], ['v' => $data['pnl']['total_revenue'], 't' => 'n', 's' => 22], ['v' => '100.0% Revenue Base', 't' => 's', 's' => 7]]],
                ['cells' => [['v' => 'Cost of Sales / Direct Project Costs', 't' => 's', 's' => 10], ['v' => $data['pnl']['total_cogs'], 't' => 'n', 's' => 23], ['v' => 'Direct salaries, expenses & project allocations', 't' => 's', 's' => 10]]],
                ['cells' => [['v' => 'Gross Profit', 't' => 's', 's' => 7], ['v' => $data['pnl']['gross_profit'], 't' => 'n', 's' => 22], ['v' => 'Gross Margin: ' . $data['pnl']['gross_margin_pct'] . '%', 't' => 's', 's' => 7]]],
                ['cells' => [['v' => 'Operating Expenses (OPEX)', 't' => 's', 's' => 10], ['v' => $data['pnl']['total_opex'], 't' => 'n', 's' => 23], ['v' => 'Admin payroll & general overhead', 't' => 's', 's' => 10]]],
                ['cells' => [['v' => 'Operating Income (EBIT)', 't' => 's', 's' => 7], ['v' => $data['pnl']['operating_income'], 't' => 'n', 's' => 22], ['v' => 'Operating Margin: ' . $data['pnl']['operating_margin_pct'] . '%', 't' => 's', 's' => 7]]],
                ['cells' => [['v' => 'Net Profit / (Loss)', 't' => 's', 's' => 13], ['v' => $data['pnl']['net_profit'], 't' => 'n', 's' => 24], ['v' => 'Net Margin: ' . $data['pnl']['net_margin_pct'] . '%', 't' => 's', 's' => 13]]],
                ['cells' => [['v' => 'Operating Cash Flow (CFO)', 't' => 's', 's' => 7], ['v' => $data['cash_flow']['cfo'], 't' => 'n', 's' => 22], ['v' => 'Cash Conversion: ' . $data['ratios']['cash_conversion'] . 'x', 't' => 's', 's' => 7]]],
                ['cells' => [['v' => 'Ending Cash & Cash Equivalents', 't' => 's', 's' => 10], ['v' => $data['cash_flow']['closing_cash'], 't' => 'n', 's' => 23], ['v' => "Opening Cash ({$cur} " . number_format($ctx['opening_cash'], 2) . ") + Net Change", 't' => 's', 's' => 10]]],
                ['cells' => [['v' => 'Total Assets', 't' => 's', 's' => 7], ['v' => $data['balance_sheet']['total_assets'], 't' => 'n', 's' => 22], ['v' => 'Current Ratio: ' . $data['ratios']['current_ratio'], 't' => 's', 's' => 7]]],
                ['cells' => [['v' => 'Total Liabilities', 't' => 's', 's' => 10], ['v' => $data['balance_sheet']['total_liabilities'], 't' => 'n', 's' => 23], ['v' => 'Debt-to-Equity: ' . $data['ratios']['debt_to_equity'], 't' => 's', 's' => 10]]],
                ['cells' => [['v' => 'Total Equity', 't' => 's', 's' => 7], ['v' => $data['balance_sheet']['total_equity'], 't' => 'n', 's' => 22], ['v' => $data['balance_sheet']['is_balanced'] ? 'Accounting Equation: BALANCED (0.00)' : 'Variance: ' . number_format($data['balance_sheet']['variance'], 2), 't' => 's', 's' => $data['balance_sheet']['is_balanced'] ? 16 : 17]]],
            ];

            $xlsx->addSheet(
                'Executive Summary',
                $summaryRows,
                [1 => 38, 2 => 20, 3 => 46],
                ['A1:C1', 'A2:C2'],
                [
                    'title' => "Financial Position & Earnings Overview ({$cur})",
                    'seriesName' => $cur,
                    'categories' => 'A5:A15',
                    'values' => 'B5:B15',
                    'fromCol' => 0,
                    'fromRow' => 16,
                    'toCol' => 3,
                    'toRow' => 33,
                ]
            );
        }

        if ($scope === 'all' || $scope === 'pnl') {
            $xlsx->addSheet(
                'Profit & Loss',
                $this->buildPnlXlsxRows($ctx, $data),
                [1 => 14, 2 => 38, 3 => 24, 4 => 20, 5 => 14],
                ['A1:E1', 'A2:E2']
            );
        }

        if ($scope === 'all' || $scope === 'balance_sheet') {
            $xlsx->addSheet(
                'Balance Sheet',
                $this->buildBalanceSheetXlsxRows($ctx, $data),
                [1 => 14, 2 => 38, 3 => 26, 4 => 20, 5 => 16],
                ['A1:E1', 'A2:E2']
            );
        }

        if ($scope === 'all' || $scope === 'cash_flow') {
            $xlsx->addSheet(
                'Cash Flow Statement',
                $this->buildCashFlowXlsxRows($ctx, $data),
                [1 => 14, 2 => 40, 3 => 26, 4 => 20],
                ['A1:D1', 'A2:D2']
            );
        }

        $suffix = $scope === 'all' ? 'financial_statements' : $scope;
        $xlsx->download("ufose_{$suffix}_{$ctx['from']}_to_{$ctx['to']}.xlsx");
    }

    /**
     * Export Executive Industry-Standard PDF Report with Vector Charts & Accounting Tables
     */
    public function exportPDF(): void
    {
        $db = Database::getInstance();
        $this->ensureSchema($db);

        $ctx = $this->resolveContext($db);
        $data = $this->buildStatementsDataset($db, $ctx);
        $scope = $this->resolveExportScope((string) $this->input('statement', 'all'));
        $cur = $ctx['currency'];

        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('UFOSE HRM Accounting');
        $pdf->SetAuthor('UFOSE Finance Office');
        $pdf->SetTitle($ctx['title']);
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();

        // Top Emerald Executive Header
        $pdf->SetFillColor(6, 78, 59);
        $pdf->RoundedRect(12, 12, 186, 26, 4, '1111', 'F');
        $pdf->SetXY(18, 15);
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(174, 8, 'UFOSE SOFTWARE — ' . strtoupper($ctx['title']), 0, 1, 'L');
        $pdf->SetX(18);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetTextColor(209, 250, 229);
        $scopeLabel = $scope === 'all' ? 'Complete Financial Statements Package (IAS 1 / IAS 7)' : ucwords(str_replace('_', ' ', $scope));
        $pdf->Cell(174, 5.5, "{$scopeLabel}  |  Period: {$ctx['from']} to {$ctx['to']}  |  As Of: {$ctx['as_of']}  |  Currency: {$cur}", 0, 1, 'L');

        // 4 KPI Cards Row
        $yCards = 42;
        $cards = [
            ['OPERATING REVENUE', $this->fmtMoney($data['pnl']['total_revenue'], $cur), 'Gross Profit: ' . $data['pnl']['gross_margin_pct'] . '%', [16, 185, 129]],
            ['NET PROFIT / (LOSS)', $this->fmtMoney($data['pnl']['net_profit'], $cur, true), 'Net Margin: ' . $data['pnl']['net_margin_pct'] . '%', $data['pnl']['net_profit'] >= 0 ? [5, 150, 105] : [220, 38, 38]],
            ['TOTAL ASSETS', $this->fmtMoney($data['balance_sheet']['total_assets'], $cur), $data['balance_sheet']['is_balanced'] ? 'Balanced (A = L + E)' : 'Check Variance', [14, 165, 233]],
            ['CLOSING CASH', $this->fmtMoney($data['cash_flow']['closing_cash'], $cur), 'Op. CF: ' . $this->fmtMoney($data['cash_flow']['cfo'], $cur), [139, 92, 246]],
        ];

        $cardW = 44.2;
        $gap = 3;
        foreach ($cards as $i => $c) {
            $cx = 12 + ($i * ($cardW + $gap));
            $pdf->SetFillColor(248, 250, 252);
            $pdf->SetDrawColor($c[3][0], $c[3][1], $c[3][2]);
            $pdf->SetLineWidth(0.45);
            $pdf->RoundedRect($cx, $yCards, $cardW, 20, 2.5, '1111', 'DF');
            $pdf->SetFillColor($c[3][0], $c[3][1], $c[3][2]);
            $pdf->Rect($cx + 2, $yCards + 1.5, $cardW - 4, 1.4, 'F');

            $pdf->SetXY($cx + 3, $yCards + 4);
            $pdf->SetFont('helvetica', 'B', 6.8);
            $pdf->SetTextColor(100, 116, 139);
            $pdf->Cell($cardW - 6, 3.8, $c[0], 0, 1, 'L');

            $pdf->SetX($cx + 3);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->Cell($cardW - 6, 5.8, $c[1], 0, 1, 'L');

            $pdf->SetX($cx + 3);
            $pdf->SetFont('helvetica', '', 6.8);
            $pdf->SetTextColor(71, 85, 105);
            $pdf->Cell($cardW - 6, 3.8, $c[2], 0, 1, 'L');
        }

        // Vector Overview Chart
        $this->drawFinancialPdfChart($pdf, 12, 66, 186, 42, $data, $cur);
        $pdf->SetY(112);

        $rendered = 0;

        if ($scope === 'all' || $scope === 'pnl') {
            $this->renderPdfStatementSection(
                $pdf,
                "1. Statement of Profit & Loss ({$ctx['from']} to {$ctx['to']})",
                $this->buildPnlDisplayRows($data, $cur),
                $cur
            );
            $rendered++;
        }

        if ($scope === 'all' || $scope === 'balance_sheet') {
            if ($rendered > 0) {
                $pdf->AddPage();
            }
            $this->renderPdfStatementSection(
                $pdf,
                "2. Statement of Financial Position — Balance Sheet (As of {$ctx['as_of']})",
                $this->buildBalanceSheetDisplayRows($data, $cur),
                $cur,
                false
            );
            $rendered++;
        }

        if ($scope === 'all' || $scope === 'cash_flow') {
            if ($rendered > 0) {
                $pdf->AddPage();
            }
            $this->renderPdfStatementSection(
                $pdf,
                "3. Statement of Cash Flows — IAS 7 Indirect Method ({$ctx['from']} to {$ctx['to']})",
                $this->buildCashFlowDisplayRows($data, $cur),
                $cur,
                false
            );
        }

        // Key Ratios & Sign-off Block
        if ($pdf->GetY() > 235) {
            $pdf->AddPage();
        }
        $pdf->Ln(4);
        $pdf->SetFillColor(236, 253, 245);
        $pdf->SetDrawColor(16, 185, 129);
        $pdf->RoundedRect(12, $pdf->GetY(), 186, 16, 2.5, '1111', 'DF');
        $ry = $pdf->GetY() + 2.5;
        $pdf->SetXY(16, $ry);
        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->SetTextColor(6, 78, 59);
        $pdf->Cell(178, 4.5, 'KEY FINANCIAL RATIOS & AUDIT VERIFICATION', 0, 1, 'L');
        $pdf->SetX(16);
        $pdf->SetFont('helvetica', '', 8.2);
        $pdf->SetTextColor(30, 41, 59);
        $eqStatus = $data['balance_sheet']['is_balanced']
            ? 'BALANCED (Assets = Liabilities + Equity)'
            : 'VARIANCE (' . $this->fmtMoney($data['balance_sheet']['variance'], $cur, true) . ')';
        $pdf->Cell(178, 5.5,
            "Current Ratio: {$data['ratios']['current_ratio']}  |  "
            . "Debt-to-Equity: {$data['ratios']['debt_to_equity']}  |  "
            . "Working Capital: " . $this->fmtMoney($data['ratios']['working_capital'], $cur, true) . "  |  "
            . "Balance Check: {$eqStatus}",
            0, 1, 'L'
        );

        $pdf->SetY($ry + 22);
        $pdf->SetFont('helvetica', '', 8.5);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->Cell(88, 5, '________________________________________', 0, 0, 'C');
        $pdf->Cell(10, 5, '', 0, 0);
        $pdf->Cell(88, 5, '________________________________________', 0, 1, 'C');
        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->SetTextColor(15, 23, 42);
        $pdf->Cell(88, 5, 'Prepared By (Company Accountant)', 0, 0, 'C');
        $pdf->Cell(10, 5, '', 0, 0);
        $pdf->Cell(88, 5, 'Approved By (Finance Director / CEO)', 0, 1, 'C');

        $suffix = $scope === 'all' ? 'financial_statements' : $scope;
        $pdf->Output("ufose_{$suffix}_{$ctx['from']}_to_{$ctx['to']}.pdf", 'D');
        exit;
    }

    // =========================================================================
    // SCHEMA, CONTEXT & THREE-STATEMENT ACCOUNTING ENGINE
    // =========================================================================

    private function ensureSchema(Database $db): void
    {
        if (empty($db->fetchAll("SHOW TABLES LIKE 'financial_statements'"))) {
            $db->getConnection()->exec("
                CREATE TABLE IF NOT EXISTS `financial_statements` (
                  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  `title` VARCHAR(191) NOT NULL,
                  `period_from` DATE NOT NULL,
                  `period_to` DATE NOT NULL,
                  `as_of_date` DATE NOT NULL,
                  `opening_cash` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                  `currency` VARCHAR(10) NOT NULL DEFAULT 'Rs',
                  `notes` TEXT NULL,
                  `created_by` INT UNSIGNED NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  INDEX `idx_fs_dates` (`period_from`, `period_to`, `as_of_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }

        if (empty($db->fetchAll("SHOW TABLES LIKE 'financial_statement_items'"))) {
            $db->getConnection()->exec("
                CREATE TABLE IF NOT EXISTS `financial_statement_items` (
                  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                  `statement_id` INT UNSIGNED NULL,
                  `statement_type` ENUM('pnl','balance_sheet','cash_flow') NOT NULL,
                  `category` VARCHAR(64) NOT NULL,
                  `account_code` VARCHAR(20) NULL,
                  `name` VARCHAR(191) NOT NULL,
                  `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                  `item_date` DATE NOT NULL,
                  `is_outflow` TINYINT(1) NOT NULL DEFAULT 0,
                  `notes` TEXT NULL,
                  `created_by` INT UNSIGNED NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  INDEX `idx_fsi_stmt` (`statement_id`, `statement_type`),
                  INDEX `idx_fsi_date` (`item_date`),
                  CONSTRAINT `fk_fsi_statement` FOREIGN KEY (`statement_id`) REFERENCES `financial_statements`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        }
    }

    private function resolveContext(Database $db): array
    {
        $stmtId = (int) $this->input('statement_id', 0);
        $activeStmt = null;
        if ($stmtId > 0) {
            $activeStmt = $db->fetch("SELECT * FROM financial_statements WHERE id = ?", [$stmtId]);
        }

        $defaultFrom = $activeStmt ? $activeStmt['period_from'] : date('Y-01-01');
        $defaultTo   = $activeStmt ? $activeStmt['period_to']   : date('Y-m-d');
        $from = $this->sanitizeDate((string) $this->input('from', $defaultFrom), $defaultFrom);
        $to   = $this->sanitizeDate((string) $this->input('to', $defaultTo), $defaultTo);
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $defaultAsOf = $activeStmt ? $activeStmt['as_of_date'] : $to;
        $asOf = $this->sanitizeDate((string) $this->input('as_of', $defaultAsOf), $defaultAsOf);

        $openingCashRaw = $this->input('opening_cash', $activeStmt ? $activeStmt['opening_cash'] : 0);
        $taxRateRaw     = $this->input('tax_rate', $activeStmt ? $activeStmt['tax_rate'] : 0);

        return [
            'statement_id' => $activeStmt ? (int) $activeStmt['id'] : null,
            'title'        => $activeStmt ? (string) $activeStmt['title'] : 'Official Financial Statements',
            'from'         => $from,
            'to'           => $to,
            'as_of'        => $asOf,
            'opening_cash' => (float) str_replace(',', '', (string) $openingCashRaw),
            'tax_rate'     => max(0.0, min(100.0, (float) $taxRateRaw)),
            'currency'     => $activeStmt ? (string) $activeStmt['currency'] : 'Rs',
            'notes'        => $activeStmt ? (string) ($activeStmt['notes'] ?? '') : '',
        ];
    }

    private function buildStatementsDataset(Database $db, array $ctx): array
    {
        $from = $ctx['from'];
        $to   = $ctx['to'];
        $asOf = $ctx['as_of'];
        $stmtId = $ctx['statement_id'];

        // 1. Pull real Ledger Activity from financial_records in period
        $ledgerRows = $db->fetchAll(
            "SELECT fr.*, p.name AS project_name
             FROM financial_records fr
             LEFT JOIN projects p ON fr.project_id = p.id
             WHERE fr.record_date BETWEEN ? AND ?
             ORDER BY fr.record_date ASC, fr.id ASC",
            [$from, $to]
        );

        $ledgerClientIncome     = 0.0;
        $ledgerProfitEntries    = 0.0;
        $ledgerDirectSalaries   = 0.0;
        $ledgerDirectExpenses   = 0.0;
        $ledgerDirectAllocs     = 0.0;
        $ledgerAdminSalaries    = 0.0;
        $ledgerAdminExpenses    = 0.0;
        $ledgerAdminAllocs      = 0.0;

        foreach ($ledgerRows as $r) {
            $amt = (float) $r['amount'];
            $hasProject = !empty($r['project_id']);
            switch ($r['type']) {
                case 'income':
                    $ledgerClientIncome += $amt;
                    break;
                case 'profit_entry':
                    $ledgerProfitEntries += $amt;
                    break;
                case 'salary':
                    if ($hasProject) {
                        $ledgerDirectSalaries += $amt;
                    } else {
                        $ledgerAdminSalaries += $amt;
                    }
                    break;
                case 'expense':
                    if ($hasProject) {
                        $ledgerDirectExpenses += $amt;
                    } else {
                        $ledgerAdminExpenses += $amt;
                    }
                    break;
                case 'allocation':
                    if ($hasProject) {
                        $ledgerDirectAllocs += $amt;
                    } else {
                        $ledgerAdminAllocs += $amt;
                    }
                    break;
            }
        }

        // 2. Pull Custom Financial Statement Items (either linked to active statement or company-wide NULL)
        $whereStmt = $stmtId ? '(statement_id = ? OR statement_id IS NULL)' : 'statement_id IS NULL';
        $params = $stmtId ? [$stmtId] : [];
        $allItems = $db->fetchAll(
            "SELECT * FROM financial_statement_items
             WHERE {$whereStmt}
             ORDER BY account_code ASC, item_date ASC, id ASC",
            $params
        );

        $pnlCustom = [
            'revenue' => [],
            'cogs' => [],
            'opex' => [],
            'other_income' => [],
            'other_expense' => [],
            'tax' => [],
        ];
        $bsCustom = [
            'current_asset' => [],
            'non_current_asset' => [],
            'current_liability' => [],
            'non_current_liability' => [],
            'equity' => [],
        ];
        $cfCustom = [
            'operating_adj' => [],
            'investing' => [],
            'financing' => [],
        ];

        foreach ($allItems as $item) {
            $d = $item['item_date'];
            if ($item['statement_type'] === 'pnl' && $d >= $from && $d <= $to && isset($pnlCustom[$item['category']])) {
                $pnlCustom[$item['category']][] = $item;
            } elseif ($item['statement_type'] === 'balance_sheet' && $d <= $asOf && isset($bsCustom[$item['category']])) {
                $bsCustom[$item['category']][] = $item;
            } elseif ($item['statement_type'] === 'cash_flow' && $d >= $from && $d <= $to && isset($cfCustom[$item['category']])) {
                $cfCustom[$item['category']][] = $item;
            }
        }

        // --- PROFIT & LOSS STATEMENT (Multi-Step IFRS / GAAP) ---
        $revenueLines = [];
        if ($ledgerClientIncome > 0) {
            $revenueLines[] = ['code' => '4010', 'name' => 'Client Service & Project Revenue', 'source' => 'Ledger Income', 'amount' => round($ledgerClientIncome, 2)];
        }
        if ($ledgerProfitEntries > 0) {
            $revenueLines[] = ['code' => '4020', 'name' => 'Realized Profit & Consulting Fees', 'source' => 'Ledger Profit Entries', 'amount' => round($ledgerProfitEntries, 2)];
        }
        foreach ($pnlCustom['revenue'] as $it) {
            $revenueLines[] = ['code' => $it['account_code'] ?: '4090', 'name' => $it['name'], 'source' => 'Statement Entry', 'amount' => round((float) $it['amount'], 2)];
        }
        $totalRevenue = $this->sumAmounts($revenueLines);

        $cogsLines = [];
        if ($ledgerDirectSalaries > 0) {
            $cogsLines[] = ['code' => '5010', 'name' => 'Direct Project Delivery Payroll', 'source' => 'Ledger Project Salaries', 'amount' => round($ledgerDirectSalaries, 2)];
        }
        if ($ledgerDirectExpenses > 0) {
            $cogsLines[] = ['code' => '5020', 'name' => 'Direct Project Costs & Subcontractors', 'source' => 'Ledger Project Expenses', 'amount' => round($ledgerDirectExpenses, 2)];
        }
        if ($ledgerDirectAllocs > 0) {
            $cogsLines[] = ['code' => '5030', 'name' => 'Direct Project Resource Allocations', 'source' => 'Ledger Project Allocations', 'amount' => round($ledgerDirectAllocs, 2)];
        }
        foreach ($pnlCustom['cogs'] as $it) {
            $cogsLines[] = ['code' => $it['account_code'] ?: '5090', 'name' => $it['name'], 'source' => 'Statement Entry', 'amount' => round((float) $it['amount'], 2)];
        }
        $totalCogs = $this->sumAmounts($cogsLines);
        $grossProfit = round($totalRevenue - $totalCogs, 2);

        $opexLines = [];
        if ($ledgerAdminSalaries > 0) {
            $opexLines[] = ['code' => '6010', 'name' => 'Administrative & General Payroll', 'source' => 'Ledger General Salaries', 'amount' => round($ledgerAdminSalaries, 2)];
        }
        if ($ledgerAdminExpenses > 0) {
            $opexLines[] = ['code' => '6020', 'name' => 'Operational & Overhead Expenses', 'source' => 'Ledger General Expenses', 'amount' => round($ledgerAdminExpenses, 2)];
        }
        if ($ledgerAdminAllocs > 0) {
            $opexLines[] = ['code' => '6030', 'name' => 'General Company Allocations', 'source' => 'Ledger Allocations', 'amount' => round($ledgerAdminAllocs, 2)];
        }
        foreach ($pnlCustom['opex'] as $it) {
            $opexLines[] = ['code' => $it['account_code'] ?: '6090', 'name' => $it['name'], 'source' => 'Statement Entry', 'amount' => round((float) $it['amount'], 2)];
        }
        $totalOpex = $this->sumAmounts($opexLines);
        $operatingIncome = round($grossProfit - $totalOpex, 2);

        $otherIncomeLines = [];
        foreach ($pnlCustom['other_income'] as $it) {
            $otherIncomeLines[] = ['code' => $it['account_code'] ?: '7010', 'name' => $it['name'], 'source' => 'Statement Entry', 'amount' => round((float) $it['amount'], 2)];
        }
        $otherExpenseLines = [];
        foreach ($pnlCustom['other_expense'] as $it) {
            $otherExpenseLines[] = ['code' => $it['account_code'] ?: '7050', 'name' => $it['name'], 'source' => 'Statement Entry', 'amount' => round((float) $it['amount'], 2)];
        }
        $totalOtherIncome  = $this->sumAmounts($otherIncomeLines);
        $totalOtherExpense = $this->sumAmounts($otherExpenseLines);
        $ebt = round($operatingIncome + $totalOtherIncome - $totalOtherExpense, 2);

        $taxLines = [];
        foreach ($pnlCustom['tax'] as $it) {
            $taxLines[] = ['code' => $it['account_code'] ?: '8010', 'name' => $it['name'], 'source' => 'Paid / Statement Tax', 'amount' => round((float) $it['amount'], 2)];
        }
        $taxProvision = ($ctx['tax_rate'] > 0 && $ebt > 0) ? round($ebt * ($ctx['tax_rate'] / 100), 2) : 0.0;
        if ($taxProvision > 0) {
            $taxLines[] = ['code' => '8020', 'name' => "Accrued Corporate Tax Provision ({$ctx['tax_rate']}%)", 'source' => 'Auto Provision', 'amount' => $taxProvision];
        }
        $totalTax = $this->sumAmounts($taxLines);
        $netProfit = round($ebt - $totalTax, 2);

        $grossMarginPct     = $totalRevenue > 0 ? round(($grossProfit / $totalRevenue) * 100, 1) : 0.0;
        $operatingMarginPct = $totalRevenue > 0 ? round(($operatingIncome / $totalRevenue) * 100, 1) : 0.0;
        $netMarginPct       = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 1) : 0.0;

        // --- CASH FLOW STATEMENT (IAS 7 Indirect Method) ---
        $operatingCfLines = [
            ['code' => 'CF-01', 'name' => 'Net Profit / (Loss) for Period', 'source' => 'From P&L Statement', 'amount' => $netProfit],
        ];
        if ($taxProvision > 0) {
            $operatingCfLines[] = ['code' => 'CF-02', 'name' => 'Add: Accrued Income Tax Provision (Non-Cash)', 'source' => 'P&L Tax Adjustment', 'amount' => $taxProvision];
        }
        foreach ($cfCustom['operating_adj'] as $it) {
            $signed = $it['is_outflow'] ? -abs((float) $it['amount']) : abs((float) $it['amount']);
            $operatingCfLines[] = ['code' => $it['account_code'] ?: 'CF-10', 'name' => $it['name'], 'source' => 'Working Capital / Non-Cash', 'amount' => round($signed, 2)];
        }
        $cfo = $this->sumAmounts($operatingCfLines);

        $investingCfLines = [];
        foreach ($cfCustom['investing'] as $it) {
            $signed = $it['is_outflow'] ? -abs((float) $it['amount']) : abs((float) $it['amount']);
            $investingCfLines[] = ['code' => $it['account_code'] ?: 'CF-20', 'name' => $it['name'], 'source' => $it['is_outflow'] ? 'Capital Outflow' : 'Investing Inflow', 'amount' => round($signed, 2)];
        }
        $cfi = $this->sumAmounts($investingCfLines);

        $financingCfLines = [];
        foreach ($cfCustom['financing'] as $it) {
            $signed = $it['is_outflow'] ? -abs((float) $it['amount']) : abs((float) $it['amount']);
            $financingCfLines[] = ['code' => $it['account_code'] ?: 'CF-30', 'name' => $it['name'], 'source' => $it['is_outflow'] ? 'Financing Outflow' : 'Financing Inflow', 'amount' => round($signed, 2)];
        }
        $cff = $this->sumAmounts($financingCfLines);

        $netCashChange = round($cfo + $cfi + $cff, 2);
        $openingCash   = round((float) $ctx['opening_cash'], 2);
        $closingCash   = round($openingCash + $netCashChange, 2);

        // --- CLASSIFIED BALANCE SHEET (Statement of Financial Position as of $asOf) ---
        $currentAssetsLines = [
            ['code' => '1010', 'name' => 'Cash & Cash Equivalents', 'source' => 'From Cash Flow Closing Cash', 'amount' => $closingCash],
        ];
        foreach ($bsCustom['current_asset'] as $it) {
            $signed = $it['is_outflow'] ? -abs((float) $it['amount']) : abs((float) $it['amount']);
            $currentAssetsLines[] = ['code' => $it['account_code'] ?: '1100', 'name' => $it['name'], 'source' => 'Balance Sheet Account', 'amount' => round($signed, 2)];
        }
        $totalCurrentAssets = $this->sumAmounts($currentAssetsLines);

        $nonCurrentAssetsLines = [];
        foreach ($bsCustom['non_current_asset'] as $it) {
            $signed = $it['is_outflow'] ? -abs((float) $it['amount']) : abs((float) $it['amount']);
            $nonCurrentAssetsLines[] = ['code' => $it['account_code'] ?: '1500', 'name' => $it['name'], 'source' => $it['is_outflow'] ? 'Contra Asset' : 'Fixed / Intangible Asset', 'amount' => round($signed, 2)];
        }
        $totalNonCurrentAssets = $this->sumAmounts($nonCurrentAssetsLines);
        $totalAssets = round($totalCurrentAssets + $totalNonCurrentAssets, 2);

        $currentLiabLines = [];
        if ($taxProvision > 0) {
            $currentLiabLines[] = ['code' => '2110', 'name' => 'Income Tax Payable (Provision)', 'source' => 'Auto from P&L Tax Rate', 'amount' => $taxProvision];
        }
        foreach ($bsCustom['current_liability'] as $it) {
            $signed = $it['is_outflow'] ? -abs((float) $it['amount']) : abs((float) $it['amount']);
            $currentLiabLines[] = ['code' => $it['account_code'] ?: '2010', 'name' => $it['name'], 'source' => 'Current Liability', 'amount' => round($signed, 2)];
        }
        $totalCurrentLiabilities = $this->sumAmounts($currentLiabLines);

        $nonCurrentLiabLines = [];
        foreach ($bsCustom['non_current_liability'] as $it) {
            $signed = $it['is_outflow'] ? -abs((float) $it['amount']) : abs((float) $it['amount']);
            $nonCurrentLiabLines[] = ['code' => $it['account_code'] ?: '2500', 'name' => $it['name'], 'source' => 'Long-Term Liability', 'amount' => round($signed, 2)];
        }
        $totalNonCurrentLiabilities = $this->sumAmounts($nonCurrentLiabLines);
        $totalLiabilities = round($totalCurrentLiabilities + $totalNonCurrentLiabilities, 2);

        $equityLines = [];
        foreach ($bsCustom['equity'] as $it) {
            $signed = $it['is_outflow'] ? -abs((float) $it['amount']) : abs((float) $it['amount']);
            $equityLines[] = ['code' => $it['account_code'] ?: '3010', 'name' => $it['name'], 'source' => $it['is_outflow'] ? 'Drawings / Dividends' : 'Equity Account', 'amount' => round($signed, 2)];
        }
        $equityLines[] = ['code' => '3200', 'name' => 'Current Period Net Profit / (Loss)', 'source' => 'Retained from P&L', 'amount' => $netProfit];
        $totalEquity = $this->sumAmounts($equityLines);

        $totalLiabilitiesAndEquity = round($totalLiabilities + $totalEquity, 2);
        $variance   = round($totalAssets - $totalLiabilitiesAndEquity, 2);
        $isBalanced = abs($variance) < 0.01;

        // Industry Financial Ratios
        $currentRatio   = $totalCurrentLiabilities > 0 ? number_format($totalCurrentAssets / $totalCurrentLiabilities, 2) . 'x' : ($totalCurrentAssets > 0 ? 'No Curr. Liab.' : '0.00x');
        $debtToEquity   = abs($totalEquity) > 0.01 ? number_format($totalLiabilities / abs($totalEquity), 2) . 'x' : '0.00x';
        $workingCapital = round($totalCurrentAssets - $totalCurrentLiabilities, 2);
        $cashConversion = abs($netProfit) > 0.01 ? number_format($cfo / $netProfit, 2) : '0.00';

        return [
            'pnl' => [
                'revenue_lines' => $revenueLines,
                'total_revenue' => $totalRevenue,
                'cogs_lines' => $cogsLines,
                'total_cogs' => $totalCogs,
                'gross_profit' => $grossProfit,
                'gross_margin_pct' => $grossMarginPct,
                'opex_lines' => $opexLines,
                'total_opex' => $totalOpex,
                'operating_income' => $operatingIncome,
                'operating_margin_pct' => $operatingMarginPct,
                'other_income_lines' => $otherIncomeLines,
                'total_other_income' => $totalOtherIncome,
                'other_expense_lines' => $otherExpenseLines,
                'total_other_expense' => $totalOtherExpense,
                'ebt' => $ebt,
                'tax_lines' => $taxLines,
                'total_tax' => $totalTax,
                'net_profit' => $netProfit,
                'net_margin_pct' => $netMarginPct,
            ],
            'balance_sheet' => [
                'current_assets' => $currentAssetsLines,
                'total_current_assets' => $totalCurrentAssets,
                'non_current_assets' => $nonCurrentAssetsLines,
                'total_non_current_assets' => $totalNonCurrentAssets,
                'total_assets' => $totalAssets,
                'current_liabilities' => $currentLiabLines,
                'total_current_liabilities' => $totalCurrentLiabilities,
                'non_current_liabilities' => $nonCurrentLiabLines,
                'total_non_current_liabilities' => $totalNonCurrentLiabilities,
                'total_liabilities' => $totalLiabilities,
                'equity_lines' => $equityLines,
                'total_equity' => $totalEquity,
                'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,
                'variance' => $variance,
                'is_balanced' => $isBalanced,
            ],
            'cash_flow' => [
                'operating_lines' => $operatingCfLines,
                'cfo' => $cfo,
                'investing_lines' => $investingCfLines,
                'cfi' => $cfi,
                'financing_lines' => $financingCfLines,
                'cff' => $cff,
                'net_cash_change' => $netCashChange,
                'opening_cash' => $openingCash,
                'closing_cash' => $closingCash,
            ],
            'ratios' => [
                'current_ratio' => $currentRatio,
                'debt_to_equity' => $debtToEquity,
                'working_capital' => $workingCapital,
                'cash_conversion' => $cashConversion,
            ],
            'ledger_count' => count($ledgerRows),
        ];
    }

    // =========================================================================
    // XLSX WORKSHEET ROW BUILDERS (WITH REAL EXCEL FORMULAS)
    // =========================================================================

    private function buildPnlXlsxRows(array $ctx, array $data): array
    {
        $cur = $ctx['currency'];
        $pnl = $data['pnl'];
        $rows = [
            ['height' => 28, 'cells' => [['v' => "STATEMENT OF PROFIT & LOSS (INCOME STATEMENT)", 't' => 's', 's' => 1]]],
            ['height' => 20, 'cells' => [['v' => "{$ctx['title']}  |  For Period: {$ctx['from']} to {$ctx['to']}  |  Currency: {$cur}", 't' => 's', 's' => 2]]],
            ['height' => 10, 'cells' => []],
            ['height' => 24, 'cells' => [
                ['v' => 'Acct Code', 't' => 's', 's' => 5],
                ['v' => 'Line Item Description', 't' => 's', 's' => 4],
                ['v' => 'Source / Classification', 't' => 's', 's' => 4],
                ['v' => "Amount ({$cur})", 't' => 's', 's' => 6],
                ['v' => '% Revenue', 't' => 's', 's' => 6],
            ]],
        ];

        $revRowNum = null; // Resolve after pushing revenue total so % column references it cleanly
        $addSection = function (string $title) use (&$rows) {
            $rows[] = ['height' => 21, 'cells' => [['v' => $title, 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3]]];
        };

        // 1. Revenue
        $addSection('OPERATING REVENUE');
        $revStart = count($rows) + 1;
        if (empty($pnl['revenue_lines'])) {
            $rows[] = ['cells' => [['v' => '4000', 't' => 's', 's' => 8], ['v' => 'No Operating Revenue Recorded', 't' => 's', 's' => 7], ['v' => 'Ledger', 't' => 's', 's' => 7], ['v' => 0, 't' => 'n', 's' => 22], ['v' => 0, 't' => 'n', 's' => 9]]];
        } else {
            foreach ($pnl['revenue_lines'] as $i => $ln) {
                $odd = $i % 2 === 1;
                $rows[] = ['cells' => [
                    ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                    ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                    ['v' => $pnl['total_revenue'] > 0 ? round(($ln['amount'] / $pnl['total_revenue']) * 100, 1) : 0, 't' => 'n', 's' => $odd ? 12 : 9],
                ]];
            }
        }
        $revEnd = count($rows);
        $revTotRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '4999', 't' => 's', 's' => 14],
            ['v' => 'TOTAL OPERATING REVENUE', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$revStart}:D{$revEnd})", 't' => 'f', 's' => 24],
            ['v' => 100.0, 't' => 'n', 's' => 15],
        ]];

        // 2. Cost of Revenue
        $addSection('LESS: COST OF SERVICES / DIRECT PROJECT COSTS');
        $cogsStart = count($rows) + 1;
        if (empty($pnl['cogs_lines'])) {
            $rows[] = ['cells' => [['v' => '5000', 't' => 's', 's' => 8], ['v' => 'No Direct Cost of Sales Recorded', 't' => 's', 's' => 7], ['v' => 'Ledger', 't' => 's', 's' => 7], ['v' => 0, 't' => 'n', 's' => 22], ['v' => 0, 't' => 'n', 's' => 9]]];
        } else {
            foreach ($pnl['cogs_lines'] as $i => $ln) {
                $odd = $i % 2 === 1;
                $rows[] = ['cells' => [
                    ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                    ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                    ['v' => "IF(D{$revTotRow}=0,0,ROUND(D" . (count($rows) + 1) . "/D{$revTotRow}*100,1))", 't' => 'f', 's' => $odd ? 12 : 9],
                ]];
            }
        }
        $cogsEnd = count($rows);
        $cogsTotRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '5999', 't' => 's', 's' => 14],
            ['v' => 'TOTAL COST OF SERVICES (COGS)', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$cogsStart}:D{$cogsEnd})", 't' => 'f', 's' => 24],
            ['v' => "IF(D{$revTotRow}=0,0,ROUND(D{$cogsTotRow}/D{$revTotRow}*100,1))", 't' => 'f', 's' => 15],
        ]];

        // Gross Profit
        $gpRow = count($rows) + 1;
        $rows[] = ['height' => 24, 'cells' => [
            ['v' => '', 't' => 's', 's' => 3],
            ['v' => 'GROSS PROFIT', 't' => 's', 's' => 3],
            ['v' => 'Revenue - COGS', 't' => 's', 's' => 3],
            ['v' => "D{$revTotRow}-D{$cogsTotRow}", 't' => 'f', 's' => 25],
            ['v' => "IF(D{$revTotRow}=0,0,ROUND(D{$gpRow}/D{$revTotRow}*100,1))", 't' => 'f', 's' => 25],
        ]];

        // 3. Operating Expenses
        $addSection('LESS: OPERATING EXPENSES (SG&A)');
        $opexStart = count($rows) + 1;
        if (empty($pnl['opex_lines'])) {
            $rows[] = ['cells' => [['v' => '6000', 't' => 's', 's' => 8], ['v' => 'No Operating Expenses Recorded', 't' => 's', 's' => 7], ['v' => 'Ledger', 't' => 's', 's' => 7], ['v' => 0, 't' => 'n', 's' => 22], ['v' => 0, 't' => 'n', 's' => 9]]];
        } else {
            foreach ($pnl['opex_lines'] as $i => $ln) {
                $odd = $i % 2 === 1;
                $rows[] = ['cells' => [
                    ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                    ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                    ['v' => "IF(D{$revTotRow}=0,0,ROUND(D" . (count($rows) + 1) . "/D{$revTotRow}*100,1))", 't' => 'f', 's' => $odd ? 12 : 9],
                ]];
            }
        }
        $opexEnd = count($rows);
        $opexTotRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '6999', 't' => 's', 's' => 14],
            ['v' => 'TOTAL OPERATING EXPENSES', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$opexStart}:D{$opexEnd})", 't' => 'f', 's' => 24],
            ['v' => "IF(D{$revTotRow}=0,0,ROUND(D{$opexTotRow}/D{$revTotRow}*100,1))", 't' => 'f', 's' => 15],
        ]];

        // Operating Income (EBIT)
        $ebitRow = count($rows) + 1;
        $rows[] = ['height' => 24, 'cells' => [
            ['v' => '', 't' => 's', 's' => 3],
            ['v' => 'OPERATING INCOME (EBIT)', 't' => 's', 's' => 3],
            ['v' => 'Gross Profit - OPEX', 't' => 's', 's' => 3],
            ['v' => "D{$gpRow}-D{$opexTotRow}", 't' => 'f', 's' => 25],
            ['v' => "IF(D{$revTotRow}=0,0,ROUND(D{$ebitRow}/D{$revTotRow}*100,1))", 't' => 'f', 's' => 25],
        ]];

        // 4. Non-Operating & Tax
        $addSection('NON-OPERATING INCOME / (EXPENSES)');
        $oiRow = count($rows) + 1;
        $rows[] = ['cells' => [['v' => '7010', 't' => 's', 's' => 8], ['v' => 'Other Non-Operating Income', 't' => 's', 's' => 7], ['v' => 'Statement Entries', 't' => 's', 's' => 7], ['v' => $pnl['total_other_income'], 't' => 'n', 's' => 22], ['v' => "IF(D{$revTotRow}=0,0,ROUND(D{$oiRow}/D{$revTotRow}*100,1))", 't' => 'f', 's' => 9]]];
        $oeRow = count($rows) + 1;
        $rows[] = ['cells' => [['v' => '7050', 't' => 's', 's' => 11], ['v' => 'Less: Other Non-Operating / Finance Costs', 't' => 's', 's' => 10], ['v' => 'Statement Entries', 't' => 's', 's' => 10], ['v' => $pnl['total_other_expense'], 't' => 'n', 's' => 23], ['v' => "IF(D{$revTotRow}=0,0,ROUND(D{$oeRow}/D{$revTotRow}*100,1))", 't' => 'f', 's' => 12]]];

        $ebtRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '', 't' => 's', 's' => 14],
            ['v' => 'EARNINGS BEFORE TAX (EBT)', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "D{$ebitRow}+D{$oiRow}-D{$oeRow}", 't' => 'f', 's' => 24],
            ['v' => "IF(D{$revTotRow}=0,0,ROUND(D{$ebtRow}/D{$revTotRow}*100,1))", 't' => 'f', 's' => 15],
        ]];

        $taxRow = count($rows) + 1;
        $rows[] = ['cells' => [['v' => '8010', 't' => 's', 's' => 8], ['v' => 'Less: Corporate Income Tax Expense & Provision', 't' => 's', 's' => 7], ['v' => "Rate: {$ctx['tax_rate']}%", 't' => 's', 's' => 7], ['v' => $pnl['total_tax'], 't' => 'n', 's' => 22], ['v' => "IF(D{$revTotRow}=0,0,ROUND(D{$taxRow}/D{$revTotRow}*100,1))", 't' => 'f', 's' => 9]]];

        $netRow = count($rows) + 1;
        $rows[] = ['height' => 25, 'cells' => [
            ['v' => '9999', 't' => 's', 's' => 3],
            ['v' => 'NET PROFIT / (NET LOSS)', 't' => 's', 's' => 3],
            ['v' => 'Bottom-Line Earnings', 't' => 's', 's' => 3],
            ['v' => "D{$ebtRow}-D{$taxRow}", 't' => 'f', 's' => 25],
            ['v' => "IF(D{$revTotRow}=0,0,ROUND(D{$netRow}/D{$revTotRow}*100,1))", 't' => 'f', 's' => 25],
        ]];

        return $rows;
    }

    private function buildBalanceSheetXlsxRows(array $ctx, array $data): array
    {
        $cur = $ctx['currency'];
        $bs  = $data['balance_sheet'];
        $rows = [
            ['height' => 28, 'cells' => [['v' => 'STATEMENT OF FINANCIAL POSITION (CLASSIFIED BALANCE SHEET)', 't' => 's', 's' => 1]]],
            ['height' => 20, 'cells' => [['v' => "{$ctx['title']}  |  As Of Date: {$ctx['as_of']}  |  Currency: {$cur}", 't' => 's', 's' => 2]]],
            ['height' => 10, 'cells' => []],
            ['height' => 24, 'cells' => [
                ['v' => 'Acct Code', 't' => 's', 's' => 5],
                ['v' => 'Account / Asset / Liability / Equity', 't' => 's', 's' => 4],
                ['v' => 'Classification / Source', 't' => 's', 's' => 4],
                ['v' => "Balance ({$cur})", 't' => 's', 's' => 6],
                ['v' => '% Total Assets', 't' => 's', 's' => 6],
            ]],
        ];

        $addSec = function (string $t) use (&$rows) {
            $rows[] = ['height' => 21, 'cells' => [['v' => $t, 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3]]];
        };
        $pctAssets = fn(float $v): float => $bs['total_assets'] > 0 ? round(($v / $bs['total_assets']) * 100, 1) : 0.0;

        // ASSETS
        $addSec('ASSETS — CURRENT ASSETS');
        $caStart = count($rows) + 1;
        foreach ($bs['current_assets'] as $i => $ln) {
            $odd = $i % 2 === 1;
            $rows[] = ['cells' => [
                ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                ['v' => $pctAssets($ln['amount']), 't' => 'n', 's' => $odd ? 12 : 9],
            ]];
        }
        $caEnd = count($rows);
        $caTotRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '1499', 't' => 's', 's' => 14],
            ['v' => 'TOTAL CURRENT ASSETS', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$caStart}:D{$caEnd})", 't' => 'f', 's' => 24],
            ['v' => $pctAssets($bs['total_current_assets']), 't' => 'n', 's' => 15],
        ]];

        $addSec('ASSETS — NON-CURRENT ASSETS');
        $ncaStart = count($rows) + 1;
        if (empty($bs['non_current_assets'])) {
            $rows[] = ['cells' => [['v' => '1500', 't' => 's', 's' => 8], ['v' => 'No Non-Current Assets Recorded', 't' => 's', 's' => 7], ['v' => 'Balance Sheet Account', 't' => 's', 's' => 7], ['v' => 0, 't' => 'n', 's' => 22], ['v' => 0, 't' => 'n', 's' => 9]]];
        } else {
            foreach ($bs['non_current_assets'] as $i => $ln) {
                $odd = $i % 2 === 1;
                $rows[] = ['cells' => [
                    ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                    ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                    ['v' => $pctAssets($ln['amount']), 't' => 'n', 's' => $odd ? 12 : 9],
                ]];
            }
        }
        $ncaEnd = count($rows);
        $ncaTotRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '1999', 't' => 's', 's' => 14],
            ['v' => 'TOTAL NON-CURRENT ASSETS', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$ncaStart}:D{$ncaEnd})", 't' => 'f', 's' => 24],
            ['v' => $pctAssets($bs['total_non_current_assets']), 't' => 'n', 's' => 15],
        ]];

        $totAssetsRow = count($rows) + 1;
        $rows[] = ['height' => 25, 'cells' => [
            ['v' => '1000', 't' => 's', 's' => 3],
            ['v' => 'TOTAL ASSETS', 't' => 's', 's' => 3],
            ['v' => 'Current + Non-Current', 't' => 's', 's' => 3],
            ['v' => "D{$caTotRow}+D{$ncaTotRow}", 't' => 'f', 's' => 25],
            ['v' => 100.0, 't' => 'n', 's' => 25],
        ]];

        // LIABILITIES
        $addSec('LIABILITIES — CURRENT LIABILITIES');
        $clStart = count($rows) + 1;
        if (empty($bs['current_liabilities'])) {
            $rows[] = ['cells' => [['v' => '2000', 't' => 's', 's' => 8], ['v' => 'No Current Liabilities Recorded', 't' => 's', 's' => 7], ['v' => 'Current Liability', 't' => 's', 's' => 7], ['v' => 0, 't' => 'n', 's' => 22], ['v' => 0, 't' => 'n', 's' => 9]]];
        } else {
            foreach ($bs['current_liabilities'] as $i => $ln) {
                $odd = $i % 2 === 1;
                $rows[] = ['cells' => [
                    ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                    ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                    ['v' => $pctAssets($ln['amount']), 't' => 'n', 's' => $odd ? 12 : 9],
                ]];
            }
        }
        $clEnd = count($rows);
        $clTotRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '2499', 't' => 's', 's' => 14],
            ['v' => 'TOTAL CURRENT LIABILITIES', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$clStart}:D{$clEnd})", 't' => 'f', 's' => 24],
            ['v' => $pctAssets($bs['total_current_liabilities']), 't' => 'n', 's' => 15],
        ]];

        $addSec('LIABILITIES — NON-CURRENT LIABILITIES');
        $nclStart = count($rows) + 1;
        if (empty($bs['non_current_liabilities'])) {
            $rows[] = ['cells' => [['v' => '2500', 't' => 's', 's' => 8], ['v' => 'No Long-Term Liabilities Recorded', 't' => 's', 's' => 7], ['v' => 'Long-Term Liability', 't' => 's', 's' => 7], ['v' => 0, 't' => 'n', 's' => 22], ['v' => 0, 't' => 'n', 's' => 9]]];
        } else {
            foreach ($bs['non_current_liabilities'] as $i => $ln) {
                $odd = $i % 2 === 1;
                $rows[] = ['cells' => [
                    ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                    ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                    ['v' => $pctAssets($ln['amount']), 't' => 'n', 's' => $odd ? 12 : 9],
                ]];
            }
        }
        $nclEnd = count($rows);
        $nclTotRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '2999', 't' => 's', 's' => 14],
            ['v' => 'TOTAL NON-CURRENT LIABILITIES', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$nclStart}:D{$nclEnd})", 't' => 'f', 's' => 24],
            ['v' => $pctAssets($bs['total_non_current_liabilities']), 't' => 'n', 's' => 15],
        ]];

        $totLiabRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '2000', 't' => 's', 's' => 14],
            ['v' => 'TOTAL LIABILITIES', 't' => 's', 's' => 13],
            ['v' => 'Current + Non-Current', 't' => 's', 's' => 14],
            ['v' => "D{$clTotRow}+D{$nclTotRow}", 't' => 'f', 's' => 24],
            ['v' => $pctAssets($bs['total_liabilities']), 't' => 'n', 's' => 15],
        ]];

        // EQUITY
        $addSec("SHAREHOLDERS' / OWNER'S EQUITY");
        $eqStart = count($rows) + 1;
        foreach ($bs['equity_lines'] as $i => $ln) {
            $odd = $i % 2 === 1;
            $rows[] = ['cells' => [
                ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                ['v' => $pctAssets($ln['amount']), 't' => 'n', 's' => $odd ? 12 : 9],
            ]];
        }
        $eqEnd = count($rows);
        $totEqRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => '3999', 't' => 's', 's' => 14],
            ['v' => 'TOTAL EQUITY', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$eqStart}:D{$eqEnd})", 't' => 'f', 's' => 24],
            ['v' => $pctAssets($bs['total_equity']), 't' => 'n', 's' => 15],
        ]];

        $totLERow = count($rows) + 1;
        $rows[] = ['height' => 25, 'cells' => [
            ['v' => '3000', 't' => 's', 's' => 3],
            ['v' => 'TOTAL LIABILITIES & EQUITY', 't' => 's', 's' => 3],
            ['v' => 'Must Equal Total Assets', 't' => 's', 's' => 3],
            ['v' => "D{$totLiabRow}+D{$totEqRow}", 't' => 'f', 's' => 25],
            ['v' => $pctAssets($bs['total_liabilities_and_equity']), 't' => 'n', 's' => 25],
        ]];

        $rows[] = ['height' => 22, 'cells' => [
            ['v' => 'CHK', 't' => 's', 's' => $bs['is_balanced'] ? 16 : 17],
            ['v' => 'ACCOUNTING EQUATION CHECK (ASSETS - L&E)', 't' => 's', 's' => 13],
            ['v' => $bs['is_balanced'] ? 'BALANCED' : 'OUT OF BALANCE', 't' => 's', 's' => $bs['is_balanced'] ? 16 : 17],
            ['v' => "D{$totAssetsRow}-D{$totLERow}", 't' => 'f', 's' => 24],
            ['v' => 0, 't' => 'n', 's' => 15],
        ]];

        return $rows;
    }

    private function buildCashFlowXlsxRows(array $ctx, array $data): array
    {
        $cur = $ctx['currency'];
        $cf  = $data['cash_flow'];
        $rows = [
            ['height' => 28, 'cells' => [['v' => 'STATEMENT OF CASH FLOWS (IAS 7 INDIRECT METHOD)', 't' => 's', 's' => 1]]],
            ['height' => 20, 'cells' => [['v' => "{$ctx['title']}  |  Period: {$ctx['from']} to {$ctx['to']}  |  Currency: {$cur}", 't' => 's', 's' => 2]]],
            ['height' => 10, 'cells' => []],
            ['height' => 24, 'cells' => [
                ['v' => 'Ref Code', 't' => 's', 's' => 5],
                ['v' => 'Cash Flow Activity', 't' => 's', 's' => 4],
                ['v' => 'Classification', 't' => 's', 's' => 4],
                ['v' => "Cash Impact ({$cur})", 't' => 's', 's' => 6],
            ]],
        ];

        $addSec = function (string $t) use (&$rows) {
            $rows[] = ['height' => 21, 'cells' => [['v' => $t, 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3], ['v' => '', 't' => 's', 's' => 3]]];
        };

        // Operating
        $addSec('CASH FLOWS FROM OPERATING ACTIVITIES');
        $opStart = count($rows) + 1;
        foreach ($cf['operating_lines'] as $i => $ln) {
            $odd = $i % 2 === 1;
            $rows[] = ['cells' => [
                ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
            ]];
        }
        $opEnd = count($rows);
        $cfoRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => 'CFO', 't' => 's', 's' => 14],
            ['v' => 'NET CASH FROM OPERATING ACTIVITIES', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$opStart}:D{$opEnd})", 't' => 'f', 's' => 24],
        ]];

        // Investing
        $addSec('CASH FLOWS FROM INVESTING ACTIVITIES');
        $invStart = count($rows) + 1;
        if (empty($cf['investing_lines'])) {
            $rows[] = ['cells' => [['v' => 'CF-20', 't' => 's', 's' => 8], ['v' => 'No Investing Cash Flows Recorded', 't' => 's', 's' => 7], ['v' => 'Statement Entries', 't' => 's', 's' => 7], ['v' => 0, 't' => 'n', 's' => 22]]];
        } else {
            foreach ($cf['investing_lines'] as $i => $ln) {
                $odd = $i % 2 === 1;
                $rows[] = ['cells' => [
                    ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                    ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                ]];
            }
        }
        $invEnd = count($rows);
        $cfiRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => 'CFI', 't' => 's', 's' => 14],
            ['v' => 'NET CASH FROM INVESTING ACTIVITIES', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$invStart}:D{$invEnd})", 't' => 'f', 's' => 24],
        ]];

        // Financing
        $addSec('CASH FLOWS FROM FINANCING ACTIVITIES');
        $finStart = count($rows) + 1;
        if (empty($cf['financing_lines'])) {
            $rows[] = ['cells' => [['v' => 'CF-30', 't' => 's', 's' => 8], ['v' => 'No Financing Cash Flows Recorded', 't' => 's', 's' => 7], ['v' => 'Statement Entries', 't' => 's', 's' => 7], ['v' => 0, 't' => 'n', 's' => 22]]];
        } else {
            foreach ($cf['financing_lines'] as $i => $ln) {
                $odd = $i % 2 === 1;
                $rows[] = ['cells' => [
                    ['v' => $ln['code'], 't' => 's', 's' => $odd ? 11 : 8],
                    ['v' => $ln['name'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['source'], 't' => 's', 's' => $odd ? 10 : 7],
                    ['v' => $ln['amount'], 't' => 'n', 's' => $odd ? 23 : 22],
                ]];
            }
        }
        $finEnd = count($rows);
        $cffRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => 'CFF', 't' => 's', 's' => 14],
            ['v' => 'NET CASH FROM FINANCING ACTIVITIES', 't' => 's', 's' => 13],
            ['v' => 'Subtotal', 't' => 's', 's' => 14],
            ['v' => "SUM(D{$finStart}:D{$finEnd})", 't' => 'f', 's' => 24],
        ]];

        // Reconciliation
        $netRow = count($rows) + 1;
        $rows[] = ['height' => 22, 'cells' => [
            ['v' => 'NET', 't' => 's', 's' => 14],
            ['v' => 'NET INCREASE / (DECREASE) IN CASH', 't' => 's', 's' => 13],
            ['v' => 'CFO + CFI + CFF', 't' => 's', 's' => 14],
            ['v' => "D{$cfoRow}+D{$cfiRow}+D{$cffRow}", 't' => 'f', 's' => 24],
        ]];

        $openRow = count($rows) + 1;
        $rows[] = ['cells' => [
            ['v' => 'OPEN', 't' => 's', 's' => 8],
            ['v' => 'Cash & Cash Equivalents — Beginning of Period', 't' => 's', 's' => 7],
            ['v' => 'Opening Balance', 't' => 's', 's' => 7],
            ['v' => $cf['opening_cash'], 't' => 'n', 's' => 22],
        ]];

        $rows[] = ['height' => 25, 'cells' => [
            ['v' => 'CLOSE', 't' => 's', 's' => 3],
            ['v' => 'CASH & CASH EQUIVALENTS — END OF PERIOD', 't' => 's', 's' => 3],
            ['v' => 'Ties to Balance Sheet', 't' => 's', 's' => 3],
            ['v' => "D{$openRow}+D{$netRow}", 't' => 'f', 's' => 25],
        ]];

        return $rows;
    }

    // =========================================================================
    // PDF DISPLAY ROW FORMATTERS & VECTOR CHART DRAWING
    // =========================================================================

    private function buildPnlDisplayRows(array $data, string $cur): array
    {
        $pnl = $data['pnl'];
        $rows = [];
        $pct = fn(float $v): string => ($pnl['total_revenue'] > 0 ? number_format(($v / $pnl['total_revenue']) * 100, 1) . '%' : '0.0%');

        $rows[] = ['kind' => 'section', 'label' => 'OPERATING REVENUE'];
        foreach ($pnl['revenue_lines'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur), 'extra' => $pct($ln['amount'])];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => '4999', 'name' => 'Total Operating Revenue', 'source' => '', 'amount' => $this->fmtMoney($pnl['total_revenue'], $cur), 'extra' => '100.0%'];

        $rows[] = ['kind' => 'section', 'label' => 'LESS: COST OF SERVICES / DIRECT PROJECT COSTS'];
        foreach ($pnl['cogs_lines'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => '(' . $this->fmtMoney($ln['amount'], $cur) . ')', 'extra' => $pct($ln['amount'])];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => '5999', 'name' => 'Total Cost of Services (COGS)', 'source' => '', 'amount' => '(' . $this->fmtMoney($pnl['total_cogs'], $cur) . ')', 'extra' => $pct($pnl['total_cogs'])];
        $rows[] = ['kind' => 'highlight', 'code' => '', 'name' => 'GROSS PROFIT', 'source' => 'Gross Margin', 'amount' => $this->fmtMoney($pnl['gross_profit'], $cur, true), 'extra' => $pnl['gross_margin_pct'] . '%'];

        $rows[] = ['kind' => 'section', 'label' => 'LESS: OPERATING EXPENSES (SG&A)'];
        foreach ($pnl['opex_lines'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => '(' . $this->fmtMoney($ln['amount'], $cur) . ')', 'extra' => $pct($ln['amount'])];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => '6999', 'name' => 'Total Operating Expenses (OPEX)', 'source' => '', 'amount' => '(' . $this->fmtMoney($pnl['total_opex'], $cur) . ')', 'extra' => $pct($pnl['total_opex'])];
        $rows[] = ['kind' => 'highlight', 'code' => '', 'name' => 'OPERATING INCOME (EBIT)', 'source' => 'Operating Margin', 'amount' => $this->fmtMoney($pnl['operating_income'], $cur, true), 'extra' => $pnl['operating_margin_pct'] . '%'];

        if (!empty($pnl['other_income_lines']) || !empty($pnl['other_expense_lines'])) {
            $rows[] = ['kind' => 'section', 'label' => 'NON-OPERATING ITEMS'];
            foreach ($pnl['other_income_lines'] as $ln) {
                $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur), 'extra' => $pct($ln['amount'])];
            }
            foreach ($pnl['other_expense_lines'] as $ln) {
                $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => '(' . $this->fmtMoney($ln['amount'], $cur) . ')', 'extra' => $pct($ln['amount'])];
            }
        }
        $rows[] = ['kind' => 'subtotal', 'code' => '', 'name' => 'Earnings Before Tax (EBT)', 'source' => '', 'amount' => $this->fmtMoney($pnl['ebt'], $cur, true), 'extra' => $pct($pnl['ebt'])];

        foreach ($pnl['tax_lines'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => '(' . $this->fmtMoney($ln['amount'], $cur) . ')', 'extra' => $pct($ln['amount'])];
        }
        $rows[] = ['kind' => 'total', 'code' => '9999', 'name' => 'NET PROFIT / (NET LOSS)', 'source' => 'Bottom Line', 'amount' => $this->fmtMoney($pnl['net_profit'], $cur, true), 'extra' => $pnl['net_margin_pct'] . '%'];

        return $rows;
    }

    private function buildBalanceSheetDisplayRows(array $data, string $cur): array
    {
        $bs = $data['balance_sheet'];
        $pct = fn(float $v): string => ($bs['total_assets'] > 0 ? number_format(($v / $bs['total_assets']) * 100, 1) . '%' : '0.0%');
        $rows = [];

        $rows[] = ['kind' => 'section', 'label' => 'ASSETS — CURRENT ASSETS'];
        foreach ($bs['current_assets'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur, true), 'extra' => $pct($ln['amount'])];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => '1499', 'name' => 'Total Current Assets', 'source' => '', 'amount' => $this->fmtMoney($bs['total_current_assets'], $cur, true), 'extra' => $pct($bs['total_current_assets'])];

        $rows[] = ['kind' => 'section', 'label' => 'ASSETS — NON-CURRENT ASSETS'];
        foreach ($bs['non_current_assets'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur, true), 'extra' => $pct($ln['amount'])];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => '1999', 'name' => 'Total Non-Current Assets', 'source' => '', 'amount' => $this->fmtMoney($bs['total_non_current_assets'], $cur, true), 'extra' => $pct($bs['total_non_current_assets'])];
        $rows[] = ['kind' => 'total', 'code' => '1000', 'name' => 'TOTAL ASSETS', 'source' => 'Current + Non-Current', 'amount' => $this->fmtMoney($bs['total_assets'], $cur, true), 'extra' => '100.0%'];

        $rows[] = ['kind' => 'section', 'label' => 'LIABILITIES — CURRENT LIABILITIES'];
        foreach ($bs['current_liabilities'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur, true), 'extra' => $pct($ln['amount'])];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => '2499', 'name' => 'Total Current Liabilities', 'source' => '', 'amount' => $this->fmtMoney($bs['total_current_liabilities'], $cur, true), 'extra' => $pct($bs['total_current_liabilities'])];

        $rows[] = ['kind' => 'section', 'label' => 'LIABILITIES — NON-CURRENT LIABILITIES'];
        foreach ($bs['non_current_liabilities'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur, true), 'extra' => $pct($ln['amount'])];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => '2999', 'name' => 'Total Non-Current Liabilities', 'source' => '', 'amount' => $this->fmtMoney($bs['total_non_current_liabilities'], $cur, true), 'extra' => $pct($bs['total_non_current_liabilities'])];
        $rows[] = ['kind' => 'highlight', 'code' => '2000', 'name' => 'TOTAL LIABILITIES', 'source' => '', 'amount' => $this->fmtMoney($bs['total_liabilities'], $cur, true), 'extra' => $pct($bs['total_liabilities'])];

        $rows[] = ['kind' => 'section', 'label' => "SHAREHOLDERS' / OWNER'S EQUITY"];
        foreach ($bs['equity_lines'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur, true), 'extra' => $pct($ln['amount'])];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => '3999', 'name' => 'Total Equity', 'source' => '', 'amount' => $this->fmtMoney($bs['total_equity'], $cur, true), 'extra' => $pct($bs['total_equity'])];
        $rows[] = ['kind' => 'total', 'code' => '3000', 'name' => 'TOTAL LIABILITIES & EQUITY', 'source' => $bs['is_balanced'] ? 'BALANCED' : 'Variance: ' . $this->fmtMoney($bs['variance'], $cur, true), 'amount' => $this->fmtMoney($bs['total_liabilities_and_equity'], $cur, true), 'extra' => $pct($bs['total_liabilities_and_equity'])];

        return $rows;
    }

    private function buildCashFlowDisplayRows(array $data, string $cur): array
    {
        $cf = $data['cash_flow'];
        $rows = [];

        $rows[] = ['kind' => 'section', 'label' => '1. CASH FLOWS FROM OPERATING ACTIVITIES'];
        foreach ($cf['operating_lines'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur, true), 'extra' => 'Operating'];
        }
        $rows[] = ['kind' => 'highlight', 'code' => 'CFO', 'name' => 'Net Cash Provided by / (Used in) Operating Activities', 'source' => '', 'amount' => $this->fmtMoney($cf['cfo'], $cur, true), 'extra' => 'Subtotal'];

        $rows[] = ['kind' => 'section', 'label' => '2. CASH FLOWS FROM INVESTING ACTIVITIES'];
        foreach ($cf['investing_lines'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur, true), 'extra' => 'Investing'];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => 'CFI', 'name' => 'Net Cash Used in / (Provided by) Investing Activities', 'source' => '', 'amount' => $this->fmtMoney($cf['cfi'], $cur, true), 'extra' => 'Subtotal'];

        $rows[] = ['kind' => 'section', 'label' => '3. CASH FLOWS FROM FINANCING ACTIVITIES'];
        foreach ($cf['financing_lines'] as $ln) {
            $rows[] = ['kind' => 'item', 'code' => $ln['code'], 'name' => $ln['name'], 'source' => $ln['source'], 'amount' => $this->fmtMoney($ln['amount'], $cur, true), 'extra' => 'Financing'];
        }
        $rows[] = ['kind' => 'subtotal', 'code' => 'CFF', 'name' => 'Net Cash Provided by / (Used in) Financing Activities', 'source' => '', 'amount' => $this->fmtMoney($cf['cff'], $cur, true), 'extra' => 'Subtotal'];

        $rows[] = ['kind' => 'highlight', 'code' => 'NET', 'name' => 'Net Increase / (Decrease) in Cash & Cash Equivalents', 'source' => 'CFO + CFI + CFF', 'amount' => $this->fmtMoney($cf['net_cash_change'], $cur, true), 'extra' => 'Net Change'];
        $rows[] = ['kind' => 'item', 'code' => 'OPEN', 'name' => 'Cash & Cash Equivalents — Beginning of Period', 'source' => 'Opening Balance', 'amount' => $this->fmtMoney($cf['opening_cash'], $cur, true), 'extra' => 'Opening'];
        $rows[] = ['kind' => 'total', 'code' => 'CLOSE', 'name' => 'CASH & CASH EQUIVALENTS — END OF PERIOD', 'source' => 'Ties to Balance Sheet', 'amount' => $this->fmtMoney($cf['closing_cash'], $cur, true), 'extra' => 'Closing'];

        return $rows;
    }

    private function renderPdfStatementSection(\TCPDF $pdf, string $title, array $rows, string $cur, bool $showPercentHeader = true): void
    {
        if ($pdf->GetY() > 245) {
            $pdf->AddPage();
        }
        $pdf->SetFont('helvetica', 'B', 11.5);
        $pdf->SetTextColor(6, 78, 59);
        $pdf->Cell(0, 7, $title, 0, 1, 'L');
        $pdf->SetDrawColor(16, 185, 129);
        $pdf->SetLineWidth(0.45);
        $pdf->Line(12, $pdf->GetY(), 198, $pdf->GetY());
        $pdf->Ln(2.5);

        $cols = [
            ['w' => 18, 'align' => 'C', 'label' => 'Code'],
            ['w' => 84, 'align' => 'L', 'label' => 'Account / Line Item'],
            ['w' => 36, 'align' => 'L', 'label' => 'Source / Note'],
            ['w' => 32, 'align' => 'R', 'label' => "Amount ({$cur})"],
            ['w' => 16, 'align' => 'R', 'label' => $showPercentHeader ? '% Rev' : 'Note/%'],
        ];

        $drawHead = function () use ($pdf, $cols) {
            $pdf->SetFillColor(5, 150, 105);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetDrawColor(5, 150, 105);
            $pdf->SetLineWidth(0.2);
            $pdf->SetFont('helvetica', 'B', 8);
            foreach ($cols as $c) {
                $pdf->Cell($c['w'], 6.8, $c['label'], 1, 0, $c['align'], true);
            }
            $pdf->Ln();
        };

        $drawHead();
        $pdf->SetDrawColor(203, 213, 225);

        foreach ($rows as $idx => $r) {
            if ($pdf->GetY() > 268) {
                $pdf->AddPage();
                $drawHead();
                $pdf->SetDrawColor(203, 213, 225);
            }

            $kind = $r['kind'];
            if ($kind === 'section') {
                $pdf->SetFillColor(209, 250, 229);
                $pdf->SetTextColor(6, 78, 59);
                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->Cell(186, 6.2, $r['label'], 1, 1, 'L', true);
                continue;
            }

            if ($kind === 'total') {
                $pdf->SetFillColor(6, 78, 59);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('helvetica', 'B', 8.3);
                $fill = true;
            } elseif ($kind === 'highlight') {
                $pdf->SetFillColor(236, 253, 245);
                $pdf->SetTextColor(6, 95, 70);
                $pdf->SetFont('helvetica', 'B', 8.2);
                $fill = true;
            } elseif ($kind === 'subtotal') {
                $pdf->SetFillColor(226, 232, 240);
                $pdf->SetTextColor(15, 23, 42);
                $pdf->SetFont('helvetica', 'B', 8);
                $fill = true;
            } else {
                $fill = $idx % 2 === 1;
                $pdf->SetFillColor(248, 250, 252);
                $pdf->SetTextColor(30, 41, 59);
                $pdf->SetFont('helvetica', '', 7.8);
            }

            $pdf->Cell($cols[0]['w'], 6, $this->clip((string) ($r['code'] ?? ''), 10), 1, 0, 'C', $fill);
            $pdf->Cell($cols[1]['w'], 6, $this->clip((string) ($r['name'] ?? ''), 48), 1, 0, 'L', $fill);
            $pdf->Cell($cols[2]['w'], 6, $this->clip((string) ($r['source'] ?? ''), 22), 1, 0, 'L', $fill);
            $pdf->Cell($cols[3]['w'], 6, (string) ($r['amount'] ?? ''), 1, 0, 'R', $fill);
            $pdf->Cell($cols[4]['w'], 6, $this->clip((string) ($r['extra'] ?? ''), 10), 1, 1, 'R', $fill);
        }
    }

    private function drawFinancialPdfChart(\TCPDF $pdf, float $x, float $y, float $w, float $h, array $data, string $cur): void
    {
        $pdf->SetFillColor(248, 250, 252);
        $pdf->SetDrawColor(203, 213, 225);
        $pdf->SetLineWidth(0.3);
        $pdf->RoundedRect($x, $y, $w, $h, 3, '1111', 'DF');

        $pdf->SetXY($x + 4, $y + 2);
        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->SetTextColor(6, 78, 59);
        $pdf->Cell($w - 8, 4.5, "Three-Statement Financial Snapshot ({$cur})", 0, 1, 'L');

        $bars = [
            ['Revenue',   $data['pnl']['total_revenue'],                    [16, 185, 129]],
            ['COGS',      $data['pnl']['total_cogs'],                       [245, 158, 11]],
            ['OPEX',      $data['pnl']['total_opex'],                       [239, 68, 68]],
            ['Net Prof.', max(0.0, $data['pnl']['net_profit']),             [5, 150, 105]],
            ['Assets',    max(0.0, $data['balance_sheet']['total_assets']), [14, 165, 233]],
            ['Liab.',     max(0.0, $data['balance_sheet']['total_liabilities']), [249, 115, 22]],
            ['Equity',    max(0.0, $data['balance_sheet']['total_equity']), [139, 92, 246]],
            ['End Cash',  max(0.0, $data['cash_flow']['closing_cash']),     [20, 184, 166]],
        ];

        $maxVal = 1.0;
        foreach ($bars as $b) {
            if ($b[1] > $maxVal) {
                $maxVal = $b[1];
            }
        }

        $plotX = $x + 6;
        $plotY = $y + 9;
        $plotW = $w - 12;
        $plotH = $h - 17;

        $pdf->SetDrawColor(226, 232, 240);
        for ($g = 0; $g <= 3; $g++) {
            $gy = $plotY + $plotH - ($plotH * ($g / 3));
            $pdf->Line($plotX, $gy, $plotX + $plotW, $gy);
        }

        $slotW = $plotW / count($bars);
        $barW  = min(14, $slotW * 0.56);

        foreach ($bars as $idx => $b) {
            $val  = (float) $b[1];
            $barH = ($val / $maxVal) * $plotH;
            $bx   = $plotX + ($idx * $slotW) + (($slotW - $barW) / 2);
            $by   = $plotY + $plotH - $barH;

            $pdf->SetFillColor($b[2][0], $b[2][1], $b[2][2]);
            if ($barH > 0.5) {
                $pdf->Rect($bx, $by, $barW, $barH, 'F');
            }

            $pdf->SetXY($bx - 4, max($plotY - 3, $by - 3.6));
            $pdf->SetFont('helvetica', 'B', 5.8);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->Cell($barW + 8, 3.5, $this->compactNumber($val), 0, 0, 'C');

            $pdf->SetXY($bx - 4, $plotY + $plotH + 0.8);
            $pdf->SetFont('helvetica', '', 6);
            $pdf->SetTextColor(71, 85, 105);
            $pdf->Cell($barW + 8, 4, $b[0], 0, 0, 'C');
        }
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function sumAmounts(array $lines): float
    {
        $total = 0.0;
        foreach ($lines as $ln) {
            $total += (float) ($ln['amount'] ?? 0);
        }
        return round($total, 2);
    }

    private function fmtMoney(float $val, string $cur, bool $accountingParens = false): string
    {
        $abs = number_format(abs($val), 2);
        if ($val < -0.004) {
            return $accountingParens ? "({$cur} {$abs})" : "-{$cur} {$abs}";
        }
        return "{$cur} {$abs}";
    }

    private function compactNumber(float $n): string
    {
        if ($n >= 1000000) {
            return round($n / 1000000, 1) . 'M';
        }
        if ($n >= 1000) {
            return round($n / 1000, 1) . 'K';
        }
        return number_format($n, 0);
    }

    private function isValidCategory(string $statementType, string $category): bool
    {
        $allowed = [
            'pnl' => ['revenue', 'cogs', 'opex', 'other_income', 'other_expense', 'tax'],
            'balance_sheet' => ['current_asset', 'non_current_asset', 'current_liability', 'non_current_liability', 'equity'],
            'cash_flow' => ['operating_adj', 'investing', 'financing'],
        ];
        return isset($allowed[$statementType]) && in_array($category, $allowed[$statementType], true);
    }

    private function defaultAccountCode(string $category): string
    {
        $map = [
            'revenue' => '4090',
            'cogs' => '5090',
            'opex' => '6090',
            'other_income' => '7010',
            'other_expense' => '7050',
            'tax' => '8010',
            'current_asset' => '1100',
            'non_current_asset' => '1500',
            'current_liability' => '2010',
            'non_current_liability' => '2500',
            'equity' => '3010',
            'operating_adj' => 'CF-10',
            'investing' => 'CF-20',
            'financing' => 'CF-30',
        ];
        return $map[$category] ?? '9000';
    }

    private function resolveExportScope(string $val): string
    {
        return in_array($val, ['all', 'pnl', 'balance_sheet', 'cash_flow'], true) ? $val : 'all';
    }

    private function sanitizeDate(string $val, string $fallback): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($val)) && strtotime($val) !== false
            ? trim($val)
            : $fallback;
    }

    private function clip(string $text, int $max): string
    {
        return mb_strlen($text) <= $max ? $text : mb_substr($text, 0, max(1, $max - 1)) . '…';
    }

    private function buildRedirectUrl(array $inputs): string
    {
        $params = [];
        if (!empty($inputs['statement_id'])) {
            $params['statement_id'] = (int) $inputs['statement_id'];
        }
        if (!empty($inputs['from'])) {
            $params['from'] = $inputs['from'];
        }
        if (!empty($inputs['to'])) {
            $params['to'] = $inputs['to'];
        }
        if (!empty($inputs['as_of'])) {
            $params['as_of'] = $inputs['as_of'];
        }
        $qs = !empty($params) ? ('?' . http_build_query($params)) : '';
        return url('accountant/statements') . $qs;
    }
}
