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
        $redirectTo = !empty($inputs['redirect_to']) ? $inputs['redirect_to'] : ($_SERVER['HTTP_REFERER'] ?? url('accountant/ledger'));
        $this->redirect($redirectTo);
    }

    /**
     * Update Financial Record
     */
    public function updateRecord(int $id): void
    {
        $inputs = $this->allInput();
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
    public function salaries(): void
    {
        $db = Database::getInstance();

        // Get all salary records grouped by employee
        $salaryRecords = $db->fetchAll(
            "SELECT fr.*, u.name as staff_name, u.position as staff_position, p.name as project_name
             FROM financial_records fr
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
}
