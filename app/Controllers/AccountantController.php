<?php
/**
 * AccountantController — Handles Project Budgeting, Salaries, Allocations & Expenses.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\AuditService;

class AccountantController extends Controller
{
    /**
     * Ensure user has Accountant or Admin role
     */
    public function __construct()
    {
        if (!hasRole('accountant') && !hasRole('admin')) {
            $this->withError('Unauthorized access.');
            $this->redirect(url('shared/profile'));
            exit;
        }
    }

    /**
     * Accountant Dashboard
     */
    public function dashboard(): void
    {
        $db = Database::getInstance();

        // Financial Metrics
        $totalProjects = $db->fetchColumn("SELECT COUNT(*) FROM projects");
        $totalBudget = $db->fetchColumn("SELECT COALESCE(SUM(budget), 0) FROM projects");
        $totalExpenses = $db->fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type = 'expense'");
        $totalSalaries = $db->fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type = 'salary'");
        $totalProfits = $db->fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type IN ('profit_entry', 'income')");

        // Recent Projects
        $recentProjects = $db->fetchAll("SELECT * FROM projects ORDER BY created_at DESC LIMIT 5");

        // Recent Financial Records
        $recentRecords = $db->fetchAll(
            "SELECT fr.*, p.name as project_name, u.name as staff_name FROM financial_records fr
             LEFT JOIN projects p ON fr.project_id = p.id
             LEFT JOIN users u ON fr.user_id = u.id
             ORDER BY fr.record_date DESC, fr.id DESC LIMIT 10"
        );

        $layout = 'app';
        $title = 'Accountant Dashboard';
        $page = 'dashboard';

        $this->view('accountant.dashboard', compact(
            'layout', 'title', 'page',
            'totalProjects', 'totalBudget', 'totalExpenses', 'totalSalaries', 'totalProfits',
            'recentProjects', 'recentRecords'
        ));
    }

    /**
     * Projects Management
     */
    public function projects(): void
    {
        $db = Database::getInstance();
        $projects = $db->fetchAll(
            "SELECT p.*, 
             COALESCE((SELECT SUM(amount) FROM financial_records WHERE project_id = p.id AND type = 'expense'), 0) as total_expenses,
             COALESCE((SELECT SUM(amount) FROM financial_records WHERE project_id = p.id AND type = 'salary'), 0) as total_salaries
             FROM projects p ORDER BY p.created_at DESC"
        );

        $layout = 'app';
        $title = 'Projects & Budgets';
        $page = 'projects';

        $this->view('accountant.projects.index', compact('layout', 'title', 'page', 'projects'));
    }

    /**
     * Store New Project
     */
    public function storeProject(): void
    {
        $inputs = $this->allInput();
        $errors = $this->validate($inputs, [
            'name' => 'required|max:191',
            'budget' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $projectId = $db->insert('projects', [
            'name' => trim($inputs['name']),
            'client_name' => trim($inputs['client_name'] ?? ''),
            'budget' => (float)$inputs['budget'],
            'status' => $inputs['status'] ?? 'active',
            'start_date' => !empty($inputs['start_date']) ? $inputs['start_date'] : null,
            'end_date' => !empty($inputs['end_date']) ? $inputs['end_date'] : null,
            'created_by' => Session::get('user_id'),
        ]);

        AuditService::log(Session::get('user_id'), 'project.created', 'projects', $projectId, ['name' => $inputs['name']]);
        $this->withSuccess('Project created successfully.');
        $this->redirect(url('accountant/projects'));
    }

    /**
     * Show Project Detail
     */
    public function showProject(int $id): void
    {
        $db = Database::getInstance();
        $project = $db->fetch("SELECT * FROM projects WHERE id = ?", [$id]);

        if (!$project) {
            $this->withError('Project not found.');
            $this->redirect(url('accountant/projects'));
            return;
        }

        // Financial summary for this project
        $totalExpenses = $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE project_id = ? AND type = 'expense'", [$id]
        );
        $totalSalaries = $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE project_id = ? AND type = 'salary'", [$id]
        );
        $totalAllocations = $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE project_id = ? AND type = 'allocation'", [$id]
        );
        $totalIncome = $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE project_id = ? AND type IN ('profit_entry', 'income')", [$id]
        );

        // All records for this project
        $records = $db->fetchAll(
            "SELECT fr.*, u.name as staff_name FROM financial_records fr
             LEFT JOIN users u ON fr.user_id = u.id
             WHERE fr.project_id = ?
             ORDER BY fr.record_date DESC, fr.id DESC", [$id]
        );

        $employees = $db->fetchAll("SELECT id, name FROM users WHERE status = 'active' ORDER BY name ASC");
        $projects = $db->fetchAll("SELECT id, name FROM projects ORDER BY name ASC");

        $layout = 'app';
        $title = $project['name'] . ' — Project Overview';
        $page = 'projects';

        $this->view('accountant.projects.show', compact(
            'layout', 'title', 'page', 'project', 'records', 'employees', 'projects',
            'totalExpenses', 'totalSalaries', 'totalAllocations', 'totalIncome'
        ));
    }

    /**
     * Edit Project Form
     */
    public function editProject(int $id): void
    {
        $db = Database::getInstance();
        $project = $db->fetch("SELECT * FROM projects WHERE id = ?", [$id]);

        if (!$project) {
            $this->withError('Project not found.');
            $this->redirect(url('accountant/projects'));
            return;
        }

        $layout = 'app';
        $title = 'Edit Project — ' . $project['name'];
        $page = 'projects';

        $this->view('accountant.projects.edit', compact('layout', 'title', 'page', 'project'));
    }

    /**
     * Update Project
     */
    public function updateProject(int $id): void
    {
        $inputs = $this->allInput();
        $errors = $this->validate($inputs, [
            'name' => 'required|max:191',
            'budget' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $db->update('projects', [
            'name' => trim($inputs['name']),
            'client_name' => trim($inputs['client_name'] ?? ''),
            'budget' => (float)$inputs['budget'],
            'status' => $inputs['status'] ?? 'active',
            'start_date' => !empty($inputs['start_date']) ? $inputs['start_date'] : null,
            'end_date' => !empty($inputs['end_date']) ? $inputs['end_date'] : null,
        ], ['id' => $id]);

        AuditService::log(Session::get('user_id'), 'project.updated', 'projects', $id, ['name' => $inputs['name']]);
        $this->withSuccess('Project updated successfully.');
        $this->redirect(url("accountant/projects/{$id}"));
    }

    /**
     * Delete Project
     */
    public function deleteProject(int $id): void
    {
        $db = Database::getInstance();

        // Delete associated financial records first
        $db->delete('financial_records', ['project_id' => $id]);
        $db->delete('projects', ['id' => $id]);

        AuditService::log(Session::get('user_id'), 'project.deleted', 'projects', $id);
        $this->withSuccess('Project and associated records deleted.');
        $this->redirect(url('accountant/projects'));
    }

    /**
     * Financial Ledger Records
     */
    public function ledger(): void
    {
        $db = Database::getInstance();
        $typeFilter = $this->input('type');

        $sql = "SELECT fr.*, p.name as project_name, u.name as staff_name FROM financial_records fr
                LEFT JOIN projects p ON fr.project_id = p.id
                LEFT JOIN users u ON fr.user_id = u.id";
        $params = [];

        if ($typeFilter) {
            $sql .= " WHERE fr.type = ?";
            $params[] = $typeFilter;
        }

        $sql .= " ORDER BY fr.record_date DESC, fr.id DESC";
        $records = $db->fetchAll($sql, $params);

        $projects = $db->fetchAll("SELECT id, name FROM projects ORDER BY name ASC");
        $employees = $db->fetchAll("SELECT id, name FROM users WHERE status = 'active' ORDER BY name ASC");

        $layout = 'app';
        $title = 'Financial Accounting';
        $page = 'ledger';

        $this->view('accountant.ledger.index', compact('layout', 'title', 'page', 'records', 'projects', 'employees', 'typeFilter'));
    }

    /**
     * Store Financial Entry (Salary, Expense, Allocation, Profit)
     */
    public function storeRecord(): void
    {
        $inputs = $this->allInput();

        // Sanitize numeric inputs (strip commas if any)
        if (isset($inputs['amount'])) {
            $inputs['amount'] = str_replace(',', '', (string)$inputs['amount']);
        }

        $errors = $this->validate($inputs, [
            'type' => 'required|in:expense,salary,allocation,profit_entry,income',
            'title' => 'required|max:255',
            'amount' => 'required|numeric',
            'record_date' => 'required|date',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();

        try {
            $recordId = $db->insert('financial_records', [
                'project_id' => !empty($inputs['project_id']) ? (int)$inputs['project_id'] : null,
                'type' => $inputs['type'],
                'title' => trim($inputs['title']),
                'amount' => (float)$inputs['amount'],
                'record_date' => $inputs['record_date'],
                'user_id' => !empty($inputs['user_id']) ? (int)$inputs['user_id'] : null,
                'notes' => trim($inputs['notes'] ?? ''),
                'created_by' => Session::get('user_id'),
            ]);

            AuditService::log(Session::get('user_id'), 'financial_record.created', 'financial_records', $recordId);
            $this->withSuccess('Accounting record added successfully.');
        } catch (\Throwable $e) {
            $this->withError('Failed to save record: ' . $e->getMessage());
        }

        $redirectTo = !empty($inputs['redirect_to']) ? $inputs['redirect_to'] : ($_SERVER['HTTP_REFERER'] ?? url('accountant/ledger'));
        $this->redirect($redirectTo);
    }

    /**
     * Update Financial Record
     */
    public function updateRecord(int $id): void
    {
        $inputs = $this->allInput();

        // Sanitize numeric inputs
        if (isset($inputs['amount'])) {
            $inputs['amount'] = str_replace(',', '', (string)$inputs['amount']);
        }

        $errors = $this->validate($inputs, [
            'type' => 'required|in:expense,salary,allocation,profit_entry,income',
            'title' => 'required|max:255',
            'amount' => 'required|numeric',
            'record_date' => 'required|date',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();

        try {
            $db->update('financial_records', [
                'project_id' => !empty($inputs['project_id']) ? (int)$inputs['project_id'] : null,
                'type' => $inputs['type'],
                'title' => trim($inputs['title']),
                'amount' => (float)$inputs['amount'],
                'record_date' => $inputs['record_date'],
                'user_id' => !empty($inputs['user_id']) ? (int)$inputs['user_id'] : null,
                'notes' => trim($inputs['notes'] ?? ''),
            ], ['id' => $id]);

            AuditService::log(Session::get('user_id'), 'financial_record.updated', 'financial_records', $id);
            $this->withSuccess('Accounting record updated successfully.');
        } catch (\Throwable $e) {
            $this->withError('Failed to update record: ' . $e->getMessage());
        }

        $redirectTo = !empty($inputs['redirect_to']) ? $inputs['redirect_to'] : ($_SERVER['HTTP_REFERER'] ?? url('accountant/ledger'));
        $this->redirect($redirectTo);
    }

    /**
     * Delete Financial Record
     */
    public function deleteRecord(int $id): void
    {
        $db = Database::getInstance();
        $db->delete('financial_records', ['id' => $id]);
        AuditService::log(Session::get('user_id'), 'financial_record.deleted', 'financial_records', $id);
        $this->withSuccess('Accounting record deleted.');
        $redirectTo = $_SERVER['HTTP_REFERER'] ?? url('accountant/ledger');
        $this->redirect($redirectTo);
    }

    /**
     * Salary Management Page
     */
    /**
     * Salary Management Page
     */
    public function salaries(): void
    {
        $db = Database::getInstance();

        // Get all salary records grouped by employee (left join salary_slips if available)
        $salaryRecords = $db->fetchAll(
            "SELECT fr.*, ss.id as slip_id, ss.slip_number, u.name as staff_name, u.position as staff_position, p.name as project_name
             FROM financial_records fr
             LEFT JOIN salary_slips ss ON ss.financial_record_id = fr.id
             LEFT JOIN users u ON fr.user_id = u.id
             LEFT JOIN projects p ON fr.project_id = p.id
             WHERE fr.type = 'salary'
             ORDER BY fr.record_date DESC, fr.id DESC"
        );

        // Summary per employee
        $employeeSummary = $db->fetchAll(
            "SELECT u.id, u.name, u.position,
                    COUNT(fr.id) as payment_count,
                    COALESCE(SUM(fr.amount), 0) as total_paid,
                    MAX(fr.record_date) as last_payment_date
             FROM users u
             INNER JOIN financial_records fr ON fr.user_id = u.id AND fr.type = 'salary'
             GROUP BY u.id, u.name, u.position
             ORDER BY total_paid DESC"
        );

        $totalSalaryPaid = $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type = 'salary'"
        );

        $projects = $db->fetchAll("SELECT id, name FROM projects ORDER BY name ASC");
        $employees = $db->fetchAll("SELECT id, name FROM users WHERE status = 'active' ORDER BY name ASC");

        $layout = 'app';
        $title = 'Salary Management';
        $page = 'salaries';

        $this->view('accountant.salaries.index', compact(
            'layout', 'title', 'page',
            'salaryRecords', 'employeeSummary', 'totalSalaryPaid',
            'projects', 'employees'
        ));
    }

    /**
     * Generate Salary Slip (Stores breakdown & financial record)
     */
    public function generateSalarySlip(): void
    {
        $inputs = $this->allInput();

        $errors = $this->validate($inputs, [
            'user_id' => 'required|numeric',
            'pay_period' => 'required|max:50',
            'payment_date' => 'required|date',
            'basic_salary' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $basic = (float) ($inputs['basic_salary'] ?? 0);
        $housing = (float) ($inputs['housing_allowance'] ?? 0);
        $transport = (float) ($inputs['transport_allowance'] ?? 0);
        $meal = (float) ($inputs['meal_allowance'] ?? 0);
        $otherAllowances = (float) ($inputs['other_allowances'] ?? 0);
        $overtime = (float) ($inputs['overtime_pay'] ?? 0);

        $epf = (float) ($inputs['epf_deduction'] ?? 0);
        $tax = (float) ($inputs['tax_deduction'] ?? 0);
        $loan = (float) ($inputs['loan_deduction'] ?? 0);
        $otherDeductions = (float) ($inputs['other_deductions'] ?? 0);

        $gross = $basic + $housing + $transport + $meal + $otherAllowances + $overtime;
        $totalDeductions = $epf + $tax + $loan + $otherDeductions;
        $netSalary = max(0, $gross - $totalDeductions);

        $db = Database::getInstance();

        try {
            // 1. Create Financial Record for Ledger
            $title = "Salary Slip (" . trim($inputs['pay_period']) . ")";
            $frId = $db->insert('financial_records', [
                'project_id' => !empty($inputs['project_id']) ? (int)$inputs['project_id'] : null,
                'type' => 'salary',
                'title' => $title,
                'amount' => $netSalary,
                'record_date' => $inputs['payment_date'],
                'user_id' => (int)$inputs['user_id'],
                'notes' => trim($inputs['notes'] ?? ''),
                'created_by' => Session::get('user_id'),
            ]);

            // 2. Generate unique slip number (e.g. SLIP-202608-0001)
            $slipNumber = 'SLIP-' . date('Ym', strtotime($inputs['payment_date'])) . '-' . str_pad((string)$frId, 4, '0', STR_PAD_LEFT);

            // 3. Create Salary Slip record
            $slipId = $db->insert('salary_slips', [
                'financial_record_id' => $frId,
                'slip_number' => $slipNumber,
                'user_id' => (int)$inputs['user_id'],
                'pay_period' => trim($inputs['pay_period']),
                'payment_date' => $inputs['payment_date'],
                'basic_salary' => $basic,
                'housing_allowance' => $housing,
                'transport_allowance' => $transport,
                'meal_allowance' => $meal,
                'other_allowances' => $otherAllowances,
                'overtime_pay' => $overtime,
                'epf_deduction' => $epf,
                'tax_deduction' => $tax,
                'loan_deduction' => $loan,
                'other_deductions' => $otherDeductions,
                'gross_salary' => $gross,
                'total_deductions' => $totalDeductions,
                'net_salary' => $netSalary,
                'notes' => trim($inputs['notes'] ?? ''),
                'created_by' => Session::get('user_id'),
            ]);

            AuditService::log(Session::get('user_id'), 'salary_slip.generated', 'salary_slips', $slipId);
            $this->withSuccess("Salary slip {$slipNumber} generated successfully.");
            $this->redirect(url("accountant/salaries/slip/{$slipId}/preview"));
            return;
        } catch (\Throwable $e) {
            $this->withError('Failed to generate salary slip: ' . $e->getMessage());
            $this->redirect(url('accountant/salaries'));
        }
    }

    /**
     * Preview Salary Slip Page
     */
    public function previewSalarySlip(int $id): void
    {
        $db = Database::getInstance();

        $slip = $db->fetch(
            "SELECT ss.*, u.name as employee_name, u.email as employee_email, u.position as employee_position, u.phone as employee_phone
             FROM salary_slips ss
             INNER JOIN users u ON ss.user_id = u.id
             WHERE ss.id = ?",
            [$id]
        );

        if (!$slip) {
            $this->withError('Salary slip not found.');
            $this->redirect(url('accountant/salaries'));
            return;
        }

        $layout = 'app';
        $title = "Salary Slip — {$slip['slip_number']}";
        $page = 'salaries';

        $this->view('accountant.salaries.preview', compact('layout', 'title', 'page', 'slip'));
    }

    /**
     * Download Salary Slip PDF
     */
    public function downloadSalarySlipPDF(int $id): void
    {
        $db = Database::getInstance();

        $slip = $db->fetch(
            "SELECT ss.*, u.name as employee_name, u.email as employee_email, u.position as employee_position, u.phone as employee_phone
             FROM salary_slips ss
             INNER JOIN users u ON ss.user_id = u.id
             WHERE ss.id = ?",
            [$id]
        );

        if (!$slip) {
            $this->withError('Salary slip not found.');
            $this->redirect(url('accountant/salaries'));
            return;
        }

        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('UFOSE HRM');
        $pdf->SetAuthor('UFOSE Finance Team');
        $pdf->SetTitle("Payslip - {$slip['slip_number']}");
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->AddPage();

        // Set PDF background to pure white
        $pdf->SetFillColor(255, 255, 255);

        // Logo & Company Header — use flat JPEG (no alpha channel) so TCPDF works without GD/Imagick
        $logoPath = dirname(__DIR__, 2) . '/assets/img/ufose_logo_flat.jpg';
        
        // Render Header via HTML to guarantee image & branding render on pure white page
        $logoHtml = file_exists($logoPath) ? '<img src="' . $logoPath . '" height="40" />' : '<span style="font-size:20px; font-weight:bold; color:#00a859;">UFOSE Software</span>';

        $headerHtml = '
        <table cellpadding="0" cellspacing="0" border="0" width="100%">
            <tr>
                <td width="40%" align="left" valign="middle">' . $logoHtml . '</td>
                <td width="60%" align="right" valign="middle">
                    <span style="font-size:18px; font-weight:bold; color:#00a859;">UFOSE Software</span><br />
                    <span style="font-size:10px; color:#64748b;">Official Employee Payslip</span>
                </td>
            </tr>
        </table>';

        $pdf->writeHTML($headerHtml, true, false, true, false, '');
        $pdf->Ln(2);

        // Green Accent Divider
        $pdf->SetDrawColor(0, 168, 89);
        $pdf->SetLineWidth(0.8);
        $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(4);

        // Payslip Meta Box
        $pdf->SetFillColor(245, 248, 245);
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetTextColor(0, 0, 0);

        $pdf->Cell(90, 7, "Slip No: {$slip['slip_number']}", 0, 0, 'L', true);
        $pdf->Cell(90, 7, "Pay Period: {$slip['pay_period']}", 0, 1, 'R', true);

        $pdf->SetFont('helvetica', '', 9.5);
        $pdf->Cell(90, 6, "Payment Date: " . date('M d, Y', strtotime($slip['payment_date'])), 0, 0, 'L', true);
        $pdf->Cell(90, 6, "Generated: " . date('M d, Y'), 0, 1, 'R', true);
        $pdf->Ln(6);

        // Employee Info Box
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetTextColor(0, 168, 89);
        $pdf->Cell(0, 6, 'EMPLOYEE DETAILS', 0, 1, 'L');
        $pdf->SetDrawColor(220, 220, 220);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(3);

        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(50, 50, 50);

        $pdf->Cell(35, 6, 'Employee Name:', 0, 0, 'L');
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(55, 6, $slip['employee_name'], 0, 0, 'L');

        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(35, 6, 'Designation:', 0, 0, 'L');
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(55, 6, $slip['employee_position'] ?: 'Software Developer', 0, 1, 'L');

        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(35, 6, 'Email Address:', 0, 0, 'L');
        $pdf->Cell(55, 6, $slip['employee_email'], 0, 0, 'L');

        $pdf->Cell(35, 6, 'Contact Phone:', 0, 0, 'L');
        $pdf->Cell(55, 6, $slip['employee_phone'] ?: 'N/A', 0, 1, 'L');
        $pdf->Ln(8);

        // Breakdown Tables Side-by-side
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetTextColor(0, 168, 89);
        $pdf->Cell(90, 6, 'EARNINGS (Rs)', 0, 0, 'L');
        $pdf->SetTextColor(220, 38, 38);
        $pdf->Cell(90, 6, 'DEDUCTIONS (Rs)', 0, 1, 'L');

        $pdf->SetDrawColor(0, 168, 89);
        $pdf->Line(15, $pdf->GetY(), 102, $pdf->GetY());
        $pdf->SetDrawColor(220, 38, 38);
        $pdf->Line(108, $pdf->GetY(), 195, $pdf->GetY());
        $pdf->Ln(3);

        $earnings = [
            ['Basic Salary', $slip['basic_salary']],
            ['Housing Allowance', $slip['housing_allowance']],
            ['Transport Allowance', $slip['transport_allowance']],
            ['Meal Allowance', $slip['meal_allowance']],
            ['Other Allowances', $slip['other_allowances']],
            ['Overtime Pay', $slip['overtime_pay']],
        ];

        $deductions = [
            ['EPF Deduction', $slip['epf_deduction']],
            ['Tax Deduction', $slip['tax_deduction']],
            ['Loan / Advance', $slip['loan_deduction']],
            ['Other Deductions', $slip['other_deductions']],
        ];

        $maxRows = max(count($earnings), count($deductions));
        $pdf->SetFont('helvetica', '', 9.5);
        $pdf->SetTextColor(0, 0, 0);

        for ($i = 0; $i < $maxRows; $i++) {
            $fill = ($i % 2 === 0);
            $pdf->SetFillColor(248, 250, 248);

            // Earnings Column
            if (isset($earnings[$i])) {
                $pdf->Cell(52, 6, $earnings[$i][0], 0, 0, 'L', $fill);
                $pdf->Cell(35, 6, number_format((float)$earnings[$i][1], 2), 0, 0, 'R', $fill);
            } else {
                $pdf->Cell(87, 6, '', 0, 0, 'L', $fill);
            }

            $pdf->Cell(6, 6, '', 0, 0); // Gap

            // Deductions Column
            if (isset($deductions[$i])) {
                $pdf->Cell(52, 6, $deductions[$i][0], 0, 0, 'L', $fill);
                $pdf->Cell(35, 6, number_format((float)$deductions[$i][1], 2), 0, 1, 'R', $fill);
            } else {
                $pdf->Cell(87, 6, '', 0, 1, 'L', $fill);
            }
        }

        $pdf->Ln(4);

        // Subtotals
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(235, 245, 238);
        $pdf->Cell(52, 7, 'Gross Earnings:', 0, 0, 'L', true);
        $pdf->SetTextColor(0, 128, 0);
        $pdf->Cell(35, 7, 'Rs ' . number_format((float)$slip['gross_salary'], 2), 0, 0, 'R', true);

        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(6, 7, '', 0, 0);

        $pdf->SetFillColor(254, 242, 242);
        $pdf->Cell(52, 7, 'Total Deductions:', 0, 0, 'L', true);
        $pdf->SetTextColor(220, 38, 38);
        $pdf->Cell(35, 7, 'Rs ' . number_format((float)$slip['total_deductions'], 2), 0, 1, 'R', true);

        $pdf->Ln(8);

        // NET PAY BOX
        $pdf->SetFillColor(0, 168, 89);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 13);
        $pdf->Cell(110, 10, ' NET SALARY PAYABLE:', 0, 0, 'L', true);
        $pdf->Cell(70, 10, 'Rs ' . number_format((float)$slip['net_salary'], 2) . ' ', 0, 1, 'R', true);

        if (!empty($slip['notes'])) {
            $pdf->Ln(6);
            $pdf->SetFont('helvetica', 'I', 9);
            $pdf->SetTextColor(100, 100, 100);
            $pdf->MultiCell(180, 5, "Notes: " . $slip['notes'], 0, 'L');
        }

        $pdf->Ln(20);

        // Signatures
        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetTextColor(80, 80, 80);

        $pdf->Cell(85, 5, '..........................................................', 0, 0, 'C');
        $pdf->Cell(10, 5, '', 0, 0);
        $pdf->Cell(85, 5, '..........................................................', 0, 1, 'C');

        $pdf->SetFont('helvetica', 'B', 9.5);
        $pdf->Cell(85, 5, 'Authorized Finance Officer', 0, 0, 'C');
        $pdf->Cell(10, 5, '', 0, 0);
        $pdf->Cell(85, 5, 'Employee Signature', 0, 1, 'C');

        $pdf->Output("Payslip_{$slip['slip_number']}.pdf", 'D');
        exit;
    }

    /**
     * Financial Reports Page
     */
    public function reports(): void
    {
        $db = Database::getInstance();

        // Overall totals
        $totalIncome = $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type IN ('profit_entry', 'income')"
        );
        $totalExpenses = $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type = 'expense'"
        );
        $totalSalaries = $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type = 'salary'"
        );
        $totalAllocations = $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type = 'allocation'"
        );
        $totalBudget = $db->fetchColumn("SELECT COALESCE(SUM(budget), 0) FROM projects");
        $netProfit = $totalIncome - $totalExpenses - $totalSalaries;

        // Monthly breakdown (last 12 months)
        $monthlyData = $db->fetchAll(
            "SELECT 
                DATE_FORMAT(record_date, '%Y-%m') as month,
                SUM(CASE WHEN type IN ('profit_entry', 'income') THEN amount ELSE 0 END) as income,
                SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expenses,
                SUM(CASE WHEN type = 'salary' THEN amount ELSE 0 END) as salaries,
                SUM(CASE WHEN type = 'allocation' THEN amount ELSE 0 END) as allocations
             FROM financial_records
             WHERE record_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY DATE_FORMAT(record_date, '%Y-%m')
             ORDER BY month DESC"
        );

        // Project-wise breakdown
        $projectBreakdown = $db->fetchAll(
            "SELECT p.id, p.name, p.budget, p.status,
                    COALESCE(SUM(CASE WHEN fr.type IN ('profit_entry', 'income') THEN fr.amount ELSE 0 END), 0) as income,
                    COALESCE(SUM(CASE WHEN fr.type = 'expense' THEN fr.amount ELSE 0 END), 0) as expenses,
                    COALESCE(SUM(CASE WHEN fr.type = 'salary' THEN fr.amount ELSE 0 END), 0) as salaries
             FROM projects p
             LEFT JOIN financial_records fr ON fr.project_id = p.id
             GROUP BY p.id, p.name, p.budget, p.status
             ORDER BY p.name ASC"
        );

        $layout = 'app';
        $title = 'Financial Reports';
        $page = 'reports';

        $this->view('accountant.reports.index', compact(
            'layout', 'title', 'page',
            'totalIncome', 'totalExpenses', 'totalSalaries', 'totalAllocations',
            'totalBudget', 'netProfit',
            'monthlyData', 'projectBreakdown'
        ));
    }

    /**
     * Export Financial Records as CSV
     */
    public function exportReportCSV(): void
    {
        $db = Database::getInstance();

        $records = $db->fetchAll(
            "SELECT fr.record_date, fr.type, fr.title, fr.amount, fr.notes,
                    COALESCE(p.name, 'N/A') as project_name,
                    COALESCE(u.name, 'N/A') as staff_name
             FROM financial_records fr
             LEFT JOIN projects p ON fr.project_id = p.id
             LEFT JOIN users u ON fr.user_id = u.id
             ORDER BY fr.record_date DESC, fr.id DESC"
        );

        $filename = 'financial_report_' . date('Y-m-d_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');

        // CSV Header
        fputcsv($output, ['Date', 'Type', 'Title', 'Amount (Rs)', 'Project', 'Staff', 'Notes']);

        // CSV Data
        foreach ($records as $r) {
            fputcsv($output, [
                $r['record_date'],
                ucfirst($r['type']),
                $r['title'],
                number_format($r['amount'], 2),
                $r['project_name'],
                $r['staff_name'],
                $r['notes'],
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Export Financial Report as PDF
     */
    public function exportReportPDF(): void
    {
        $db = Database::getInstance();

        // Overall totals
        $totalIncome = (float) $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type IN ('profit_entry', 'income')"
        );
        $totalExpenses = (float) $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type = 'expense'"
        );
        $totalSalaries = (float) $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type = 'salary'"
        );
        $totalAllocations = (float) $db->fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM financial_records WHERE type = 'allocation'"
        );
        $totalBudget = (float) $db->fetchColumn("SELECT COALESCE(SUM(budget), 0) FROM projects");
        $netProfit = $totalIncome - $totalExpenses - $totalSalaries;

        $records = $db->fetchAll(
            "SELECT fr.record_date, fr.type, fr.title, fr.amount, fr.notes,
                    COALESCE(p.name, 'N/A') as project_name,
                    COALESCE(u.name, 'N/A') as staff_name
             FROM financial_records fr
             LEFT JOIN projects p ON fr.project_id = p.id
             LEFT JOIN users u ON fr.user_id = u.id
             ORDER BY fr.record_date DESC, fr.id DESC
             LIMIT 50"
        );

        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('UFOSE HRM');
        $pdf->SetAuthor('Accountant');
        $pdf->SetTitle('UFOSE HRM Financial Report');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();

        // Title
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->SetTextColor(0, 168, 89);
        $pdf->Cell(0, 12, 'UFOSE HRM — Financial Report', 0, 1, 'C');

        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 6, 'Generated: ' . date('M d, Y h:i A'), 0, 1, 'C');
        $pdf->Ln(8);

        // Summary Section
        $pdf->SetFont('helvetica', 'B', 13);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(0, 8, 'Financial Summary', 0, 1, 'L');
        $pdf->SetDrawColor(0, 168, 89);
        $pdf->SetLineWidth(0.5);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(4);

        $summaryData = [
            ['Total Project Budgets', 'Rs ' . number_format($totalBudget, 2)],
            ['Total Income / Profit Entries', 'Rs ' . number_format($totalIncome, 2)],
            ['Total Operational Expenses', 'Rs ' . number_format($totalExpenses, 2)],
            ['Total Salary Payments', 'Rs ' . number_format($totalSalaries, 2)],
            ['Total Company Allocations', 'Rs ' . number_format($totalAllocations, 2)],
            ['Net Profit / Loss', ($netProfit >= 0 ? '+' : '') . 'Rs ' . number_format($netProfit, 2)],
        ];

        $pdf->SetFont('helvetica', '', 10);
        foreach ($summaryData as $i => $row) {
            $fill = ($i % 2 === 0);
            $pdf->SetFillColor(245, 247, 245);
            $pdf->Cell(95, 7, $row[0], 0, 0, 'L', $fill);
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->Cell(95, 7, $row[1], 0, 1, 'R', $fill);
            $pdf->SetFont('helvetica', '', 10);
        }

        $pdf->Ln(8);

        // Financial Records Table
        if (!empty($records)) {
            $pdf->SetFont('helvetica', 'B', 13);
            $pdf->Cell(0, 8, 'Recent Financial Transactions', 0, 1, 'L');
            $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
            $pdf->Ln(4);

            // Table Header
            $pdf->SetFont('helvetica', 'B', 9);
            $pdf->SetFillColor(0, 168, 89);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell(25, 7, 'Date', 1, 0, 'L', true);
            $pdf->Cell(25, 7, 'Type', 1, 0, 'L', true);
            $pdf->Cell(55, 7, 'Title', 1, 0, 'L', true);
            $pdf->Cell(45, 7, 'Project', 1, 0, 'L', true);
            $pdf->Cell(40, 7, 'Amount (Rs)', 1, 1, 'R', true);

            $pdf->SetFont('helvetica', '', 9);
            $pdf->SetTextColor(0, 0, 0);
            foreach ($records as $i => $r) {
                $fill = ($i % 2 === 0);
                $pdf->SetFillColor(245, 247, 245);
                $pdf->Cell(25, 6, date('M d, Y', strtotime($r['record_date'])), 1, 0, 'L', $fill);
                $pdf->Cell(25, 6, ucfirst($r['type']), 1, 0, 'L', $fill);
                $pdf->Cell(55, 6, substr($r['title'], 0, 30), 1, 0, 'L', $fill);
                $pdf->Cell(45, 6, substr($r['project_name'], 0, 24), 1, 0, 'L', $fill);
                
                $amountText = (in_array($r['type'], ['expense', 'salary']) ? '-' : '+') . number_format($r['amount'], 2);
                $pdf->Cell(40, 6, $amountText, 1, 1, 'R', $fill);
            }
        }

        $pdf->Output('financial_report_' . date('Y-m-d') . '.pdf', 'D');
        exit;
    }
}
