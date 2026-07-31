<?php
/**
 * ReportController — Admin reports, analytics, CSV and PDF exports.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

class ReportController extends Controller
{
    /**
     * Reports dashboard with analytics
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $now = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');

        // Attendance stats for the month
        $totalAttendance = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM attendance WHERE DATE(clock_in_at) BETWEEN ? AND ?",
            [$monthStart, $monthEnd]
        );

        $lateCount = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM attendance WHERE attendance_status = 'late' AND DATE(clock_in_at) BETWEEN ? AND ?",
            [$monthStart, $monthEnd]
        );

        $avgHours = $db->fetchColumn(
            "SELECT AVG(total_hours) FROM attendance WHERE total_hours IS NOT NULL AND DATE(clock_in_at) BETWEEN ? AND ?",
            [$monthStart, $monthEnd]
        );

        // Leave stats
        $leaveStats = [
            'total' => (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM leave_requests WHERE created_at BETWEEN ? AND ?",
                [$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59']
            ),
            'approved' => (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM leave_requests WHERE status = 'approved' AND created_at BETWEEN ? AND ?",
                [$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59']
            ),
            'pending' => (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'"
            ),
            'rejected' => (int) $db->fetchColumn(
                "SELECT COUNT(*) FROM leave_requests WHERE status = 'rejected' AND created_at BETWEEN ? AND ?",
                [$monthStart . ' 00:00:00', $monthEnd . ' 23:59:59']
            ),
        ];

        // Task stats
        $taskStats = [
            'total' => (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks"),
            'done' => (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE status = 'done'"),
            'in_progress' => (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE status = 'in_progress'"),
            'overdue' => (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE status = 'overdue'"),
        ];
        $taskStats['completion_rate'] = $taskStats['total'] > 0 
            ? round(($taskStats['done'] / $taskStats['total']) * 100, 1) 
            : 0;

        // Top attendance by employee
        $topAttendees = $db->fetchAll(
            "SELECT u.name, u.avatar_path, COUNT(a.id) as days_attended, 
                    COALESCE(ROUND(AVG(a.total_hours), 1), 0) as avg_hours
             FROM attendance a
             INNER JOIN users u ON a.user_id = u.id
             WHERE DATE(a.clock_in_at) BETWEEN ? AND ?
             GROUP BY a.user_id
             ORDER BY days_attended DESC
             LIMIT 10",
            [$monthStart, $monthEnd]
        );

        // Daily attendance trend (last 14 days)
        $attendanceTrend = $db->fetchAll(
            "SELECT DATE(clock_in_at) as date, COUNT(*) as count
             FROM attendance
             WHERE DATE(clock_in_at) >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
             GROUP BY DATE(clock_in_at)
             ORDER BY date ASC"
        );

        $layout = 'app';
        $title = 'Reports & Analytics';
        $page = 'reports';

        $this->view('admin.reports.index', compact(
            'layout', 'title', 'page',
            'totalAttendance', 'lateCount', 'avgHours',
            'leaveStats', 'taskStats', 'topAttendees', 'attendanceTrend',
            'monthStart', 'monthEnd'
        ));
    }

    /**
     * Export attendance data as CSV
     */
    public function exportCSV(): void
    {
        $db = Database::getInstance();
        $from = $this->input('from', date('Y-m-01'));
        $to = $this->input('to', date('Y-m-d'));

        $records = $db->fetchAll(
            "SELECT u.name, u.email, u.position, a.clock_in_at, a.clock_out_at, 
                    a.total_hours, a.break_minutes, a.overtime_hours, 
                    a.attendance_status, a.status, a.clock_in_ip
             FROM attendance a
             INNER JOIN users u ON a.user_id = u.id
             WHERE DATE(a.clock_in_at) BETWEEN ? AND ?
             ORDER BY a.clock_in_at DESC",
            [$from, $to]
        );

        $filename = "attendance_report_{$from}_to_{$to}.csv";

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache');

        $output = fopen('php://output', 'w');

        // Header row
        fputcsv($output, [
            'Employee Name', 'Email', 'Position', 
            'Clock In', 'Clock Out', 'Total Hours', 
            'Break (mins)', 'Overtime (hrs)', 'Attendance Status', 
            'Shift Status', 'IP Address'
        ]);

        foreach ($records as $row) {
            fputcsv($output, [
                $row['name'],
                $row['email'],
                $row['position'] ?: '—',
                $row['clock_in_at'],
                $row['clock_out_at'] ?: '—',
                $row['total_hours'] !== null ? number_format((float)$row['total_hours'], 2) : '—',
                $row['break_minutes'] ?: '0',
                $row['overtime_hours'] !== null ? number_format((float)$row['overtime_hours'], 2) : '0',
                ucwords(str_replace('_', ' ', $row['attendance_status'] ?: 'unknown')),
                ucwords(str_replace('_', ' ', $row['status'] ?: 'unknown')),
                $row['clock_in_ip'] ?: '—',
            ]);
        }

        fclose($output);
        exit;
    }

    /**
     * Export a summary PDF report using TCPDF
     */
    public function exportPDF(): void
    {
        $db = Database::getInstance();
        $from = $this->input('from', date('Y-m-01'));
        $to = $this->input('to', date('Y-m-d'));

        // Gather summary data
        $totalEmployees = (int) $db->fetchColumn("SELECT COUNT(*) FROM users WHERE status = 'active'");
        $totalAttendance = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM attendance WHERE DATE(clock_in_at) BETWEEN ? AND ?",
            [$from, $to]
        );
        $avgHours = $db->fetchColumn(
            "SELECT ROUND(AVG(total_hours), 2) FROM attendance WHERE total_hours IS NOT NULL AND DATE(clock_in_at) BETWEEN ? AND ?",
            [$from, $to]
        );
        $lateCount = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM attendance WHERE attendance_status = 'late' AND DATE(clock_in_at) BETWEEN ? AND ?",
            [$from, $to]
        );
        $leaveApproved = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM leave_requests WHERE status = 'approved' AND start_date BETWEEN ? AND ?",
            [$from, $to]
        );
        $tasksDone = (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE status = 'done'");
        $tasksTotal = (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks");

        // Create PDF
        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('UFOSE HRM');
        $pdf->SetAuthor('Admin');
        $pdf->SetTitle("UFOSE HRM Report ({$from} to {$to})");
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();

        // Title
        $pdf->SetFont('helvetica', 'B', 22);
        $pdf->SetTextColor(0, 128, 0);
        $pdf->Cell(0, 15, 'UFOSE HRM Report', 0, 1, 'C');

        $pdf->SetFont('helvetica', '', 11);
        $pdf->SetTextColor(80, 80, 80);
        $pdf->Cell(0, 8, "Period: {$from} to {$to}", 0, 1, 'C');
        $pdf->Cell(0, 6, 'Generated: ' . date('M d, Y h:i A'), 0, 1, 'C');
        $pdf->Ln(10);

        // Summary section
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->Cell(0, 10, 'Summary Statistics', 0, 1, 'L');
        $pdf->SetDrawColor(0, 128, 0);
        $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
        $pdf->Ln(5);

        $pdf->SetFont('helvetica', '', 11);
        $summaryData = [
            ['Active Employees', $totalEmployees],
            ['Attendance Records', $totalAttendance],
            ['Average Hours Worked', ($avgHours !== null ? $avgHours . ' hrs' : 'N/A')],
            ['Late Arrivals', $lateCount],
            ['Approved Leave Requests', $leaveApproved],
            ['Tasks Completed', "{$tasksDone} / {$tasksTotal}"],
        ];

        $pdf->SetFillColor(245, 245, 245);
        foreach ($summaryData as $i => $row) {
            $fill = ($i % 2 === 0);
            $pdf->Cell(95, 8, $row[0], 0, 0, 'L', $fill);
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->Cell(95, 8, $row[1], 0, 1, 'R', $fill);
            $pdf->SetFont('helvetica', '', 11);
        }

        $pdf->Ln(10);

        // Top Attendees table
        $topAttendees = $db->fetchAll(
            "SELECT u.name, COUNT(a.id) as days, ROUND(AVG(a.total_hours), 1) as avg_hrs
             FROM attendance a
             INNER JOIN users u ON a.user_id = u.id
             WHERE DATE(a.clock_in_at) BETWEEN ? AND ?
             GROUP BY a.user_id
             ORDER BY days DESC
             LIMIT 10",
            [$from, $to]
        );

        if (!empty($topAttendees)) {
            $pdf->SetFont('helvetica', 'B', 14);
            $pdf->Cell(0, 10, 'Top Attendees', 0, 1, 'L');
            $pdf->SetDrawColor(0, 128, 0);
            $pdf->Line(10, $pdf->GetY(), 200, $pdf->GetY());
            $pdf->Ln(5);

            // Table header
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetFillColor(0, 128, 0);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell(80, 8, 'Employee', 1, 0, 'L', true);
            $pdf->Cell(55, 8, 'Days Attended', 1, 0, 'C', true);
            $pdf->Cell(55, 8, 'Avg Hours', 1, 1, 'C', true);

            $pdf->SetFont('helvetica', '', 10);
            $pdf->SetTextColor(0, 0, 0);
            foreach ($topAttendees as $i => $att) {
                $fill = ($i % 2 === 0);
                $pdf->SetFillColor(245, 245, 245);
                $pdf->Cell(80, 7, $att['name'], 1, 0, 'L', $fill);
                $pdf->Cell(55, 7, $att['days'], 1, 0, 'C', $fill);
                $pdf->Cell(55, 7, ($att['avg_hrs'] ?: '0') . ' hrs', 1, 1, 'C', $fill);
            }
        }

        // Output
        $pdf->Output("ufose_report_{$from}_to_{$to}.pdf", 'D');
        exit;
    }
}
