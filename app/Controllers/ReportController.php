<?php
/**
 * ReportController — Executive Reports & Analytics (XLSX, Graphical PDF, CSV + Live Charts).
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\AttendanceService;
use App\Services\XlsxExportService;

class ReportController extends Controller
{
    /**
     * Render modern Reports & Analytics dashboard
     */
    public function index(): void
    {
        $from = $this->sanitizeDate((string) $this->input('from', date('Y-m-01')), date('Y-m-01'));
        $to   = $this->sanitizeDate((string) $this->input('to', date('Y-m-d')), date('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $dataset = $this->buildReportDataset($from, $to);

        $layout = 'app';
        $title = 'Reports & Analytics';
        $page = 'reports';

        $this->view('admin.reports.index', [
            'layout' => $layout,
            'title' => $title,
            'page' => $page,
            'monthStart' => $from,
            'monthEnd' => $to,
            'summary' => $dataset['summary'],
            'taskStats' => $dataset['taskStats'],
            'leaveStats' => $dataset['leaveStats'],
            'leaveByCategory' => $dataset['leaveByCategory'],
            'employeePerformance' => $dataset['employeePerformance'],
            'attendanceTrend' => $dataset['attendanceTrend'],
            'leaveRequests' => $dataset['leaveRequests'],
            'leaveBalances' => $dataset['leaveBalances'],
        ]);
    }

    /**
     * Export colored multi-sheet Excel (.xlsx) report with formulas & native bar chart
     */
    public function exportXLSX(): void
    {
        $from = $this->sanitizeDate((string) $this->input('from', date('Y-m-01')), date('Y-m-01'));
        $to   = $this->sanitizeDate((string) $this->input('to', date('Y-m-d')), date('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $reportType = in_array($this->input('report_type'), ['comprehensive', 'attendance', 'leave'], true)
            ? $this->input('report_type')
            : 'comprehensive';

        $data = $this->buildReportDataset($from, $to);
        $xlsx = new XlsxExportService();

        // SHEET 1: Executive Summary & Employee Performance (+ Bar Chart)
        $perfRows = [
            ['height' => 28, 'cells' => [['v' => "UFOSE HRM — Performance, Attendance & Leave Summary ({$from} to {$to})", 't' => 's', 's' => 1]]],
            ['height' => 20, 'cells' => [['v' => 'Generated on ' . date('M d, Y h:i A') . ' | Scope: ' . ucfirst($reportType), 't' => 's', 's' => 2]]],
            ['height' => 12, 'cells' => []],
            ['height' => 22, 'cells' => [
                ['v' => 'KPI Metric', 't' => 's', 's' => 4],
                ['v' => 'Value', 't' => 's', 's' => 6],
                ['v' => 'Benchmark / Context', 't' => 's', 's' => 4],
            ]],
            ['cells' => [['v' => 'Active Employees', 't' => 's', 's' => 7], ['v' => $data['summary']['active_employees'], 't' => 'n', 's' => 19], ['v' => 'Current active staff', 't' => 's', 's' => 7]]],
            ['cells' => [['v' => 'Shifts Worked', 't' => 's', 's' => 10], ['v' => $data['summary']['total_shifts'], 't' => 'n', 's' => 20], ['v' => 'Clock-in entries in period', 't' => 's', 's' => 10]]],
            ['cells' => [['v' => 'Total Hours Done', 't' => 's', 's' => 7], ['v' => $data['summary']['total_hours_decimal'], 't' => 'n', 's' => 9], ['v' => 'Formatted: ' . $data['summary']['total_hours_human'], 't' => 's', 's' => 7]]],
            ['cells' => [['v' => 'Avg Work Hours / Shift', 't' => 's', 's' => 10], ['v' => $data['summary']['avg_hours_decimal'], 't' => 'n', 's' => 12], ['v' => 'Formatted: ' . $data['summary']['avg_hours_human'], 't' => 's', 's' => 10]]],
            ['cells' => [['v' => 'On-Time Punctuality (%)', 't' => 's', 's' => 7], ['v' => $data['summary']['punctuality_rate'], 't' => 'n', 's' => 9], ['v' => $data['summary']['late_count'] . ' late arrivals', 't' => 's', 's' => 7]]],
            ['cells' => [['v' => 'Approved Leave Days', 't' => 's', 's' => 10], ['v' => $data['leaveStats']['approved_days'], 't' => 'n', 's' => 9], ['v' => $data['leaveStats']['approved'] . ' approved / ' . $data['leaveStats']['pending'] . ' pending', 't' => 's', 's' => 10]]],
            ['cells' => [['v' => 'Task Completion (%)', 't' => 's', 's' => 7], ['v' => $data['taskStats']['completion_rate'], 't' => 'n', 's' => 9], ['v' => $data['taskStats']['done'] . ' / ' . $data['taskStats']['total'] . ' tasks completed', 't' => 's', 's' => 7]]],
            ['height' => 14, 'cells' => []],
            ['height' => 22, 'cells' => [['v' => 'Employee Performance & Done Hours Breakdown', 't' => 's', 's' => 3]]],
            ['height' => 24, 'cells' => [
                ['v' => 'Employee Name', 't' => 's', 's' => 4],
                ['v' => 'Employment', 't' => 's', 's' => 5],
                ['v' => 'Shifts', 't' => 's', 's' => 6],
                ['v' => 'Done Time (Readable)', 't' => 's', 's' => 6],
                ['v' => 'Total Hours (Dec)', 't' => 's', 's' => 6],
                ['v' => 'Avg Hrs/Shift', 't' => 's', 's' => 6],
                ['v' => 'Punctuality %', 't' => 's', 's' => 6],
                ['v' => 'Task Comp %', 't' => 's', 's' => 6],
                ['v' => 'Performance %', 't' => 's', 's' => 6],
                ['v' => 'Rating', 't' => 's', 's' => 5],
            ]],
        ];

        $perfStartRow = count($perfRows) + 1; // 1-based Excel row for first employee
        foreach ($data['employeePerformance'] as $i => $ep) {
            $odd = $i % 2 === 1;
            $sL = $odd ? 10 : 7;
            $sC = $odd ? 11 : 8;
            $sN = $odd ? 12 : 9;
            $sI = $odd ? 20 : 19;
            $sRate = $ep['performance_score'] >= 85 ? 16 : ($ep['performance_score'] >= 65 ? 17 : 18);

            $perfRows[] = ['cells' => [
                ['v' => $ep['name'], 't' => 's', 's' => $sL],
                ['v' => ucfirst($ep['employment_type']), 't' => 's', 's' => $sC],
                ['v' => $ep['days_attended'], 't' => 'n', 's' => $sI],
                ['v' => $ep['total_worked_human'], 't' => 's', 's' => $sN],
                ['v' => $ep['total_decimal_hours'], 't' => 'n', 's' => $sN],
                ['v' => $ep['avg_decimal_hours'], 't' => 'n', 's' => $sN],
                ['v' => $ep['punctuality_rate'], 't' => 'n', 's' => $sN],
                ['v' => $ep['task_rate'], 't' => 'n', 's' => $sN],
                ['v' => $ep['performance_score'], 't' => 'n', 's' => $sN],
                ['v' => $ep['rating'], 't' => 's', 's' => $sRate],
            ]];
        }
        $perfEndRow = count($perfRows);

        if ($perfEndRow >= $perfStartRow) {
            $perfRows[] = ['height' => 22, 'cells' => [
                ['v' => 'TOTAL / TEAM AVERAGE', 't' => 's', 's' => 13],
                ['v' => '-', 't' => 's', 's' => 14],
                ['v' => "SUM(C{$perfStartRow}:C{$perfEndRow})", 't' => 'f', 's' => 21],
                ['v' => $data['summary']['total_hours_human'], 't' => 's', 's' => 15],
                ['v' => "SUM(E{$perfStartRow}:E{$perfEndRow})", 't' => 'f', 's' => 15],
                ['v' => "AVERAGE(F{$perfStartRow}:F{$perfEndRow})", 't' => 'f', 's' => 15],
                ['v' => "AVERAGE(G{$perfStartRow}:G{$perfEndRow})", 't' => 'f', 's' => 15],
                ['v' => "AVERAGE(H{$perfStartRow}:H{$perfEndRow})", 't' => 'f', 's' => 15],
                ['v' => "AVERAGE(I{$perfStartRow}:I{$perfEndRow})", 't' => 'f', 's' => 15],
                ['v' => count($data['employeePerformance']) . ' Staff', 't' => 's', 's' => 14],
            ]];
        }

        $chartSpec = null;
        if ($perfEndRow >= $perfStartRow) {
            $chartEnd = min($perfEndRow, $perfStartRow + 11);
            $chartSpec = [
                'title' => 'Total Hours Worked by Employee',
                'seriesName' => 'Total Hours',
                'categories' => "A{$perfStartRow}:A{$chartEnd}",
                'values' => "E{$perfStartRow}:E{$chartEnd}",
                'fromCol' => 0,
                'fromRow' => $perfEndRow + 3,
                'toCol' => 9,
                'toRow' => $perfEndRow + 20,
            ];
        }

        $xlsx->addSheet(
            'Executive Summary',
            $perfRows,
            [1 => 26, 2 => 16, 3 => 14, 4 => 20, 5 => 17, 6 => 14, 7 => 14, 8 => 14, 9 => 15, 10 => 18],
            ['A1:J1', 'A2:J2', 'A13:J13'],
            $chartSpec
        );

        // SHEET 2: Attendance & Working Hours
        if ($reportType === 'comprehensive' || $reportType === 'attendance') {
            $attRows = [
                ['height' => 26, 'cells' => [['v' => "Attendance & Working Hours Log ({$from} to {$to})", 't' => 's', 's' => 1]]],
                ['height' => 20, 'cells' => [['v' => 'Exact worked hours computed from Clock-In, Clock-Out & Break minutes (no IP exposed)', 't' => 's', 's' => 2]]],
                ['height' => 10, 'cells' => []],
                ['height' => 24, 'cells' => [
                    ['v' => 'Employee', 't' => 's', 's' => 4],
                    ['v' => 'Position', 't' => 's', 's' => 4],
                    ['v' => 'Date', 't' => 's', 's' => 5],
                    ['v' => 'Clock In', 't' => 's', 's' => 5],
                    ['v' => 'Clock Out', 't' => 's', 's' => 5],
                    ['v' => 'Break Time', 't' => 's', 's' => 6],
                    ['v' => 'Worked Time', 't' => 's', 's' => 6],
                    ['v' => 'Hours (Dec)', 't' => 's', 's' => 6],
                    ['v' => 'Punctuality', 't' => 's', 's' => 5],
                    ['v' => 'Shift State', 't' => 's', 's' => 5],
                ]],
            ];
            $aStart = count($attRows) + 1;
            foreach ($data['attendanceRecords'] as $i => $ar) {
                $odd = $i % 2 === 1;
                $sL = $odd ? 10 : 7;
                $sC = $odd ? 11 : 8;
                $sN = $odd ? 12 : 9;
                $attStat = ucwords(str_replace('_', ' ', $ar['attendance_status'] ?: 'on_time'));
                $sBadge = $ar['attendance_status'] === 'late' ? 18 : ($ar['attendance_status'] === 'early_leave' ? 17 : 16);

                $attRows[] = ['cells' => [
                    ['v' => $ar['employee_name'], 't' => 's', 's' => $sL],
                    ['v' => $ar['position'] ?: 'Staff', 't' => 's', 's' => $sL],
                    ['v' => $ar['work_date'], 't' => 's', 's' => $sC],
                    ['v' => $ar['clock_in_short'], 't' => 's', 's' => $sC],
                    ['v' => $ar['clock_out_short'], 't' => 's', 's' => $sC],
                    ['v' => $ar['break_human'], 't' => 's', 's' => $sN],
                    ['v' => $ar['worked_human'], 't' => 's', 's' => $sN],
                    ['v' => $ar['worked_decimal'], 't' => 'n', 's' => $sN],
                    ['v' => $attStat, 't' => 's', 's' => $sBadge],
                    ['v' => ucwords(str_replace('_', ' ', $ar['status'])), 't' => 's', 's' => $sC],
                ]];
            }
            $aEnd = count($attRows);
            if ($aEnd >= $aStart) {
                $attRows[] = ['height' => 22, 'cells' => [
                    ['v' => 'TOTAL WORKED HOURS', 't' => 's', 's' => 13],
                    ['v' => count($data['attendanceRecords']) . ' Shifts', 't' => 's', 's' => 14],
                    ['v' => '', 't' => 's', 's' => 14],
                    ['v' => '', 't' => 's', 's' => 14],
                    ['v' => '', 't' => 's', 's' => 14],
                    ['v' => '', 't' => 's', 's' => 15],
                    ['v' => $data['summary']['total_hours_human'], 't' => 's', 's' => 15],
                    ['v' => "SUM(H{$aStart}:H{$aEnd})", 't' => 'f', 's' => 15],
                    ['v' => $data['summary']['punctuality_rate'] . '% On Time', 't' => 's', 's' => 14],
                    ['v' => '', 't' => 's', 's' => 14],
                ]];
            }

            $xlsx->addSheet(
                'Attendance & Hours',
                $attRows,
                [1 => 24, 2 => 18, 3 => 14, 4 => 14, 5 => 14, 6 => 14, 7 => 16, 8 => 14, 9 => 16, 10 => 16],
                ['A1:J1', 'A2:J2']
            );
        }

        // SHEET 3 & 4: Leave Applications & Balances
        if ($reportType === 'comprehensive' || $reportType === 'leave') {
            $lvRows = [
                ['height' => 26, 'cells' => [['v' => "Leave Applications & Per-Date Review ({$from} to {$to})", 't' => 's', 's' => 1]]],
                ['height' => 20, 'cells' => [['v' => 'Includes Medical, Casual, Annual, Special & Unpaid leaves with status breakdown', 't' => 's', 's' => 2]]],
                ['height' => 10, 'cells' => []],
                ['height' => 24, 'cells' => [
                    ['v' => 'Employee', 't' => 's', 's' => 4],
                    ['v' => 'Employment', 't' => 's', 's' => 5],
                    ['v' => 'Leave Category', 't' => 's', 's' => 5],
                    ['v' => 'Requested Dates', 't' => 's', 's' => 4],
                    ['v' => 'Days', 't' => 's', 's' => 6],
                    ['v' => 'Status', 't' => 's', 's' => 5],
                    ['v' => 'Reason', 't' => 's', 's' => 4],
                    ['v' => 'HR Review Notes', 't' => 's', 's' => 4],
                ]],
            ];
            $lStart = count($lvRows) + 1;
            foreach ($data['leaveRequests'] as $i => $lr) {
                $odd = $i % 2 === 1;
                $sL = $odd ? 10 : 7;
                $sC = $odd ? 11 : 8;
                $sN = $odd ? 12 : 9;
                $sStat = $lr['status'] === 'approved' ? 16 : ($lr['status'] === 'pending' ? 17 : 18);

                $lvRows[] = ['cells' => [
                    ['v' => $lr['employee_name'], 't' => 's', 's' => $sL],
                    ['v' => ucfirst($lr['employment_type']), 't' => 's', 's' => $sC],
                    ['v' => leaveTypeLabel($lr['leave_type']), 't' => 's', 's' => $sC],
                    ['v' => $lr['dates_summary'], 't' => 's', 's' => $sL],
                    ['v' => (float) $lr['total_days'], 't' => 'n', 's' => $sN],
                    ['v' => ucfirst($lr['status']), 't' => 's', 's' => $sStat],
                    ['v' => $lr['reason'] ?: '-', 't' => 's', 's' => $sL],
                    ['v' => $lr['review_notes'] ?: ($lr['reviewer_name'] ? 'Reviewed by ' . $lr['reviewer_name'] : '-'), 't' => 's', 's' => $sL],
                ]];
            }
            $lEnd = count($lvRows);
            if ($lEnd >= $lStart) {
                $lvRows[] = ['height' => 22, 'cells' => [
                    ['v' => 'TOTAL LEAVE DAYS', 't' => 's', 's' => 13],
                    ['v' => '', 't' => 's', 's' => 14],
                    ['v' => '', 't' => 's', 's' => 14],
                    ['v' => count($data['leaveRequests']) . ' Applications', 't' => 's', 's' => 14],
                    ['v' => "SUM(E{$lStart}:E{$lEnd})", 't' => 'f', 's' => 15],
                    ['v' => $data['leaveStats']['approved'] . ' Approved', 't' => 's', 's' => 16],
                    ['v' => '', 't' => 's', 's' => 13],
                    ['v' => '', 't' => 's', 's' => 13],
                ]];
            }

            $xlsx->addSheet(
                'Leave Applications',
                $lvRows,
                [1 => 24, 2 => 14, 3 => 16, 4 => 30, 5 => 10, 6 => 14, 7 => 28, 8 => 30],
                ['A1:H1', 'A2:H2']
            );

            // Employee Leave Balances sheet
            $balRows = [
                ['height' => 26, 'cells' => [['v' => 'Employee Leave Quotas & Remaining Balances (' . date('Y') . ')', 't' => 's', 's' => 1]]],
                ['height' => 20, 'cells' => [['v' => 'Reflects General Permanent/Temporary quotas and Specific Period Overrides', 't' => 's', 's' => 2]]],
                ['height' => 10, 'cells' => []],
                ['height' => 24, 'cells' => [
                    ['v' => 'Employee', 't' => 's', 's' => 4],
                    ['v' => 'Employment', 't' => 's', 's' => 5],
                    ['v' => 'Category', 't' => 's', 's' => 5],
                    ['v' => 'Allocation Type', 't' => 's', 's' => 5],
                    ['v' => 'Allocated Days', 't' => 's', 's' => 6],
                    ['v' => 'Used Days', 't' => 's', 's' => 6],
                    ['v' => 'Remaining Days', 't' => 's', 's' => 6],
                ]],
            ];
            $bStart = count($balRows) + 1;
            foreach ($data['leaveBalances'] as $i => $b) {
                $odd = $i % 2 === 1;
                $sL = $odd ? 10 : 7;
                $sC = $odd ? 11 : 8;
                $sN = $odd ? 12 : 9;
                $allocType = !empty($b['is_custom_override'])
                    ? ('Specific Period' . (!empty($b['period_start']) ? " ({$b['period_start']}..{$b['period_end']})" : ''))
                    : 'General Quota';
                $remStyle = ((float) $b['remaining_days'] > 0) ? 16 : 18;

                $balRows[] = ['cells' => [
                    ['v' => $b['employee_name'], 't' => 's', 's' => $sL],
                    ['v' => ucfirst($b['employment_type']), 't' => 's', 's' => $sC],
                    ['v' => leaveTypeLabel($b['leave_type']), 't' => 's', 's' => $sC],
                    ['v' => $allocType, 't' => 's', 's' => $sC],
                    ['v' => (float) $b['total_days'], 't' => 'n', 's' => $sN],
                    ['v' => (float) $b['used_days'], 't' => 'n', 's' => $sN],
                    ['v' => (float) $b['remaining_days'], 't' => 'n', 's' => $remStyle],
                ]];
            }
            $bEnd = count($balRows);
            if ($bEnd >= $bStart) {
                $balRows[] = ['height' => 22, 'cells' => [
                    ['v' => 'TOTAL BALANCES', 't' => 's', 's' => 13],
                    ['v' => '', 't' => 's', 's' => 14],
                    ['v' => '', 't' => 's', 's' => 14],
                    ['v' => count($data['leaveBalances']) . ' Quotas', 't' => 's', 's' => 14],
                    ['v' => "SUM(E{$bStart}:E{$bEnd})", 't' => 'f', 's' => 15],
                    ['v' => "SUM(F{$bStart}:F{$bEnd})", 't' => 'f', 's' => 15],
                    ['v' => "SUM(G{$bStart}:G{$bEnd})", 't' => 'f', 's' => 15],
                ]];
            }

            $xlsx->addSheet(
                'Leave Balances',
                $balRows,
                [1 => 24, 2 => 14, 3 => 16, 4 => 30, 5 => 15, 6 => 14, 7 => 16],
                ['A1:G1', 'A2:G2']
            );
        }

        $xlsx->download("ufose_hrm_{$reportType}_report_{$from}_to_{$to}.xlsx");
    }

    /**
     * Export clean structured CSV (with UTF-8 BOM, exact working hours & leave report, no IPs)
     */
    public function exportCSV(): void
    {
        $from = $this->sanitizeDate((string) $this->input('from', date('Y-m-01')), date('Y-m-01'));
        $to   = $this->sanitizeDate((string) $this->input('to', date('Y-m-d')), date('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $reportType = in_array($this->input('report_type'), ['comprehensive', 'attendance', 'leave'], true)
            ? $this->input('report_type')
            : 'comprehensive';

        $data = $this->buildReportDataset($from, $to);
        $filename = "ufose_{$reportType}_report_{$from}_to_{$to}.csv";

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ["UFOSE HRM Report ({$reportType})", "Period: {$from} to {$to}", 'Generated: ' . date('Y-m-d H:i')]);
        fputcsv($out, []);

        if ($reportType === 'comprehensive' || $reportType === 'attendance') {
            fputcsv($out, ['=== ATTENDANCE & WORKING HOURS ===']);
            fputcsv($out, ['Employee Name', 'Position', 'Employment', 'Date', 'Clock In', 'Clock Out', 'Break Duration', 'Done Time', 'Done Hours (Decimal)', 'Punctuality', 'Shift Status']);
            foreach ($data['attendanceRecords'] as $ar) {
                fputcsv($out, [
                    $ar['employee_name'],
                    $ar['position'] ?: 'Staff',
                    ucfirst($ar['employment_type']),
                    $ar['work_date'],
                    $ar['clock_in_short'],
                    $ar['clock_out_short'],
                    $ar['break_human'],
                    $ar['worked_human'],
                    number_format($ar['worked_decimal'], 2),
                    ucwords(str_replace('_', ' ', $ar['attendance_status'] ?: 'on_time')),
                    ucwords(str_replace('_', ' ', $ar['status'])),
                ]);
            }
            fputcsv($out, ['TOTAL', '', '', count($data['attendanceRecords']) . ' shifts', '', '', '', $data['summary']['total_hours_human'], number_format($data['summary']['total_hours_decimal'], 2), $data['summary']['punctuality_rate'] . '% On Time', '']);
            fputcsv($out, []);

            fputcsv($out, ['=== EMPLOYEE PERFORMANCE SUMMARY ===']);
            fputcsv($out, ['Employee', 'Employment', 'Shifts Worked', 'Total Done Time', 'Total Hours (Dec)', 'Avg Shift Hours', 'Punctuality %', 'Task Completion %', 'Performance Score %', 'Rating']);
            foreach ($data['employeePerformance'] as $ep) {
                fputcsv($out, [
                    $ep['name'], ucfirst($ep['employment_type']), $ep['days_attended'],
                    $ep['total_worked_human'], number_format($ep['total_decimal_hours'], 2),
                    number_format($ep['avg_decimal_hours'], 2), $ep['punctuality_rate'] . '%',
                    $ep['task_rate'] . '%', $ep['performance_score'] . '%', $ep['rating']
                ]);
            }
            fputcsv($out, []);
        }

        if ($reportType === 'comprehensive' || $reportType === 'leave') {
            fputcsv($out, ['=== LEAVE APPLICATIONS ===']);
            fputcsv($out, ['Employee', 'Employment', 'Leave Type', 'Selected Dates', 'Days', 'Status', 'Reason', 'Review Notes']);
            foreach ($data['leaveRequests'] as $lr) {
                fputcsv($out, [
                    $lr['employee_name'], ucfirst($lr['employment_type']), leaveTypeLabel($lr['leave_type']),
                    $lr['dates_summary'], $lr['total_days'], ucfirst($lr['status']),
                    $lr['reason'] ?: '-', $lr['review_notes'] ?: '-'
                ]);
            }
            fputcsv($out, []);

            fputcsv($out, ['=== LEAVE BALANCES (' . date('Y') . ') ===']);
            fputcsv($out, ['Employee', 'Employment', 'Category', 'Allocation Mode', 'Allocated', 'Used', 'Remaining']);
            foreach ($data['leaveBalances'] as $b) {
                fputcsv($out, [
                    $b['employee_name'], ucfirst($b['employment_type']), leaveTypeLabel($b['leave_type']),
                    !empty($b['is_custom_override']) ? 'Specific Period' : 'General Quota',
                    $b['total_days'], $b['used_days'], $b['remaining_days']
                ]);
            }
        }

        fclose($out);
        exit;
    }

    /**
     * Export executive graphical PDF report with KPI cards, vector charts & aligned tables
     */
    public function exportPDF(): void
    {
        $from = $this->sanitizeDate((string) $this->input('from', date('Y-m-01')), date('Y-m-01'));
        $to   = $this->sanitizeDate((string) $this->input('to', date('Y-m-d')), date('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $reportType = in_array($this->input('report_type'), ['comprehensive', 'attendance', 'leave'], true)
            ? $this->input('report_type')
            : 'comprehensive';

        $data = $this->buildReportDataset($from, $to);

        $pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('UFOSE HRM');
        $pdf->SetAuthor('UFOSE HRM Analytics');
        $pdf->SetTitle("UFOSE HRM Executive Report ({$from} to {$to})");
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();

        // Top Branded Emerald Banner
        $pdf->SetFillColor(6, 78, 59);
        $pdf->RoundedRect(12, 12, 186, 26, 4, '1111', 'F');
        $pdf->SetXY(18, 15);
        $pdf->SetFont('helvetica', 'B', 17);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->Cell(120, 9, 'UFOSE HRM — Executive Workforce Report', 0, 1, 'L');
        $pdf->SetX(18);
        $pdf->SetFont('helvetica', '', 9.5);
        $pdf->SetTextColor(209, 250, 229);
        $pdf->Cell(120, 6, 'Scope: ' . ucfirst($reportType) . "  |  Period: {$from} to {$to}  |  Generated: " . date('M d, Y h:i A'), 0, 1, 'L');

        // KPI Cards Row (4 colored cards)
        $yCards = 43;
        $cards = [
            ['TOTAL HOURS DONE', $data['summary']['total_hours_human'], $data['summary']['total_shifts'] . ' clocked shifts', [16, 185, 129]],
            ['PUNCTUALITY RATE', $data['summary']['punctuality_rate'] . '%', $data['summary']['late_count'] . ' late arrivals', [14, 165, 233]],
            ['LEAVE APPROVED', $data['leaveStats']['approved_days'] . ' Days', $data['leaveStats']['pending'] . ' pending / ' . $data['leaveStats']['rejected'] . ' rejected', [139, 92, 246]],
            ['AVG PERFORMANCE', $data['summary']['avg_performance'] . '%', 'Tasks: ' . $data['taskStats']['completion_rate'] . '% done', [245, 158, 11]],
        ];

        $cardW = 44.2;
        $gap = 3;
        foreach ($cards as $i => $c) {
            $cx = 12 + ($i * ($cardW + $gap));
            $pdf->SetFillColor(248, 250, 252);
            $pdf->SetDrawColor($c[3][0], $c[3][1], $c[3][2]);
            $pdf->SetLineWidth(0.5);
            $pdf->RoundedRect($cx, $yCards, $cardW, 21, 3, '1111', 'DF');
            // Colored top accent bar
            $pdf->SetFillColor($c[3][0], $c[3][1], $c[3][2]);
            $pdf->Rect($cx + 2, $yCards + 1.5, $cardW - 4, 1.5, 'F');

            $pdf->SetXY($cx + 3, $yCards + 4.5);
            $pdf->SetFont('helvetica', 'B', 7);
            $pdf->SetTextColor(100, 116, 139);
            $pdf->Cell($cardW - 6, 4, $c[0], 0, 1, 'L');

            $pdf->SetX($cx + 3);
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->Cell($cardW - 6, 6, $c[1], 0, 1, 'L');

            $pdf->SetX($cx + 3);
            $pdf->SetFont('helvetica', '', 7);
            $pdf->SetTextColor(71, 85, 105);
            $pdf->Cell($cardW - 6, 4, $c[2], 0, 1, 'L');
        }

        // Vector Chart Section (Side-by-Side Visual Graphs)
        $yChart = 69;
        $this->drawPdfBarChart($pdf, 12, $yChart, 114, 52, $data['attendanceTrend']);
        $this->drawPdfDistributionChart($pdf, 130, $yChart, 68, 52, $data);

        $pdf->SetY($yChart + 57);

        // Employee Performance Summary Table
        if ($reportType === 'comprehensive' || $reportType === 'attendance') {
            $this->pdfSectionTitle($pdf, 'Employee Performance & Total Worked Hours');
            $this->drawPdfTable(
                $pdf,
                [
                    ['label' => 'Employee', 'w' => 46, 'align' => 'L'],
                    ['label' => 'Type', 'w' => 22, 'align' => 'C'],
                    ['label' => 'Shifts', 'w' => 14, 'align' => 'C'],
                    ['label' => 'Done Time', 'w' => 28, 'align' => 'R'],
                    ['label' => 'Avg/Shift', 'w' => 22, 'align' => 'R'],
                    ['label' => 'On-Time', 'w' => 18, 'align' => 'R'],
                    ['label' => 'Perf %', 'w' => 18, 'align' => 'R'],
                    ['label' => 'Rating', 'w' => 18, 'align' => 'C'],
                ],
                array_map(function ($ep) {
                    return [
                        $this->clip($ep['name'], 24),
                        ucfirst($ep['employment_type']),
                        (string) $ep['days_attended'],
                        $ep['total_worked_human'],
                        $ep['avg_worked_human'],
                        $ep['punctuality_rate'] . '%',
                        $ep['performance_score'] . '%',
                        $ep['rating'],
                    ];
                }, $data['employeePerformance']),
                [
                    'TOTAL / AVG',
                    '-',
                    (string) $data['summary']['total_shifts'],
                    $data['summary']['total_hours_human'],
                    $data['summary']['avg_hours_human'],
                    $data['summary']['punctuality_rate'] . '%',
                    $data['summary']['avg_performance'] . '%',
                    count($data['employeePerformance']) . ' Staff',
                ]
            );

            $pdf->Ln(4);
            $this->pdfSectionTitle($pdf, 'Detailed Attendance & Working Hours Log');
            $attSlice = array_slice($data['attendanceRecords'], 0, 45);
            $this->drawPdfTable(
                $pdf,
                [
                    ['label' => 'Employee', 'w' => 40, 'align' => 'L'],
                    ['label' => 'Date', 'w' => 24, 'align' => 'C'],
                    ['label' => 'Clock In', 'w' => 22, 'align' => 'C'],
                    ['label' => 'Clock Out', 'w' => 22, 'align' => 'C'],
                    ['label' => 'Break', 'w' => 20, 'align' => 'R'],
                    ['label' => 'Done Time', 'w' => 30, 'align' => 'R'],
                    ['label' => 'Status', 'w' => 28, 'align' => 'C'],
                ],
                array_map(function ($ar) {
                    return [
                        $this->clip($ar['employee_name'], 22),
                        $ar['work_date'],
                        $ar['clock_in_short'],
                        $ar['clock_out_short'],
                        $ar['break_human'],
                        $ar['worked_human'],
                        ucwords(str_replace('_', ' ', $ar['attendance_status'] ?: 'on_time')),
                    ];
                }, $attSlice),
                [
                    'TOTAL SHIFTS: ' . count($data['attendanceRecords']),
                    '', '', '', '',
                    $data['summary']['total_hours_human'],
                    $data['summary']['punctuality_rate'] . '% On Time',
                ]
            );
        }

        // Leave Applications & Balances Tables
        if ($reportType === 'comprehensive' || $reportType === 'leave') {
            $pdf->Ln(5);
            $this->pdfSectionTitle($pdf, 'Leave Requests & Category Report');
            $lvSlice = array_slice($data['leaveRequests'], 0, 40);
            $this->drawPdfTable(
                $pdf,
                [
                    ['label' => 'Employee', 'w' => 36, 'align' => 'L'],
                    ['label' => 'Type', 'w' => 22, 'align' => 'C'],
                    ['label' => 'Selected Dates', 'w' => 52, 'align' => 'L'],
                    ['label' => 'Days', 'w' => 14, 'align' => 'R'],
                    ['label' => 'Status', 'w' => 22, 'align' => 'C'],
                    ['label' => 'Remarks', 'w' => 40, 'align' => 'L'],
                ],
                array_map(function ($lr) {
                    return [
                        $this->clip($lr['employee_name'], 20),
                        leaveTypeLabel($lr['leave_type']),
                        $this->clip($lr['dates_summary'], 30),
                        (string) $lr['total_days'],
                        ucfirst($lr['status']),
                        $this->clip($lr['review_notes'] ?: ($lr['reason'] ?: '-'), 24),
                    ];
                }, $lvSlice),
                [
                    'TOTAL: ' . count($data['leaveRequests']),
                    '',
                    'Approved: ' . $data['leaveStats']['approved'],
                    (string) $data['leaveStats']['approved_days'],
                    $data['leaveStats']['pending'] . ' Pend.',
                    '',
                ]
            );

            $pdf->Ln(5);
            $this->pdfSectionTitle($pdf, 'Employee Leave Balances (' . date('Y') . ')');
            $balSlice = array_slice($data['leaveBalances'], 0, 45);
            $this->drawPdfTable(
                $pdf,
                [
                    ['label' => 'Employee', 'w' => 44, 'align' => 'L'],
                    ['label' => 'Emp Type', 'w' => 24, 'align' => 'C'],
                    ['label' => 'Leave Type', 'w' => 28, 'align' => 'C'],
                    ['label' => 'Quota Mode', 'w' => 36, 'align' => 'C'],
                    ['label' => 'Total', 'w' => 18, 'align' => 'R'],
                    ['label' => 'Used', 'w' => 18, 'align' => 'R'],
                    ['label' => 'Left', 'w' => 18, 'align' => 'R'],
                ],
                array_map(function ($b) {
                    return [
                        $this->clip($b['employee_name'], 24),
                        ucfirst($b['employment_type']),
                        leaveTypeLabel($b['leave_type']),
                        !empty($b['is_custom_override']) ? 'Specific Period' : 'General Quota',
                        (string) $b['total_days'],
                        (string) $b['used_days'],
                        (string) $b['remaining_days'],
                    ];
                }, $balSlice)
            );
        }

        $pdf->Output("ufose_{$reportType}_report_{$from}_to_{$to}.pdf", 'D');
        exit;
    }

    // =========================================================
    // UNIFIED REPORT DATASET & EXACT HOURS CALCULATION
    // =========================================================

    private function buildReportDataset(string $from, string $to): array
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $nowTs = time();

        $hasEmpType = !empty($db->fetchAll("SHOW COLUMNS FROM `users` LIKE 'employment_type'"));
        $hasLrd     = !empty($db->fetchAll("SHOW TABLES LIKE 'leave_request_dates'"));
        $empTypeCol = $hasEmpType ? "COALESCE(u.employment_type, 'permanent')" : "'permanent'";

        $activeEmployees = (int) $db->fetchColumn("SELECT COUNT(*) FROM users WHERE status = 'active'");

        // 1. Detailed Attendance Records with EXACT worked seconds calculation
        $rawAtt = $db->fetchAll(
            "SELECT a.*, u.name AS employee_name, u.email AS employee_email, u.position, u.avatar_path,
                    {$empTypeCol} AS employment_type
             FROM attendance a
             INNER JOIN users u ON a.user_id = u.id
             WHERE DATE(a.clock_in_at) BETWEEN ? AND ?
             ORDER BY a.clock_in_at DESC",
            [$from, $to]
        );

        $totalWorkedSec = 0;
        $lateCount = 0;
        $onTimeCount = 0;
        $earlyLeaveCount = 0;

        $empStats = [];
        $dailyTrendMap = [];

        foreach ($rawAtt as &$row) {
            $workedSec = calculateWorkedSeconds($row, $nowTs);
            $breakSec  = calculateBreakSeconds($row, $nowTs);
            $decHrs    = round($workedSec / 3600, 2);

            $row['worked_seconds'] = $workedSec;
            $row['break_seconds']  = $breakSec;
            $row['worked_human']   = formatDurationHuman($workedSec, true);
            $row['worked_decimal'] = $decHrs;
            $row['break_human']    = $breakSec > 0 ? formatDurationHuman($breakSec) : '0m';
            $row['work_date']      = date('Y-m-d', strtotime($row['clock_in_at']));
            $row['clock_in_short'] = date('h:i A', strtotime($row['clock_in_at']));
            $row['clock_out_short'] = !empty($row['clock_out_at']) ? date('h:i A', strtotime($row['clock_out_at'])) : 'Active';

            $totalWorkedSec += $workedSec;
            if ($row['attendance_status'] === 'late') {
                $lateCount++;
            } elseif ($row['attendance_status'] === 'early_leave') {
                $earlyLeaveCount++;
            } else {
                $onTimeCount++;
            }

            $uid = (int) $row['user_id'];
            if (!isset($empStats[$uid])) {
                $empStats[$uid] = [
                    'user_id' => $uid,
                    'name' => $row['employee_name'],
                    'avatar_path' => $row['avatar_path'],
                    'employment_type' => $row['employment_type'],
                    'days_attended' => 0,
                    'total_worked_seconds' => 0,
                    'on_time' => 0,
                    'late' => 0,
                ];
            }
            $empStats[$uid]['days_attended']++;
            $empStats[$uid]['total_worked_seconds'] += $workedSec;
            if ($row['attendance_status'] === 'late') {
                $empStats[$uid]['late']++;
            } else {
                $empStats[$uid]['on_time']++;
            }

            $dKey = $row['work_date'];
            if (!isset($dailyTrendMap[$dKey])) {
                $dailyTrendMap[$dKey] = ['date' => $dKey, 'count' => 0, 'hours' => 0.0, 'late' => 0];
            }
            $dailyTrendMap[$dKey]['count']++;
            $dailyTrendMap[$dKey]['hours'] = round($dailyTrendMap[$dKey]['hours'] + ($workedSec / 3600), 2);
            if ($row['attendance_status'] === 'late') {
                $dailyTrendMap[$dKey]['late']++;
            }
        }
        unset($row);

        ksort($dailyTrendMap);
        $attendanceTrend = array_values($dailyTrendMap);

        // 2. Tasks stats (global + per employee)
        $taskStats = [
            'total' => (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks"),
            'done' => (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE status = 'done'"),
            'in_progress' => (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE status = 'in_progress'"),
            'overdue' => (int) $db->fetchColumn("SELECT COUNT(*) FROM tasks WHERE status = 'overdue'"),
        ];
        $taskStats['completion_rate'] = $taskStats['total'] > 0
            ? round(($taskStats['done'] / $taskStats['total']) * 100, 1)
            : 0.0;

        $empTasksMap = [];
        foreach ($db->fetchAll(
            "SELECT assigned_to_user_id AS uid, COUNT(*) AS tot, SUM(status = 'done') AS done_cnt
             FROM tasks WHERE assigned_to_user_id IS NOT NULL GROUP BY assigned_to_user_id"
        ) as $tr) {
            $empTasksMap[(int) $tr['uid']] = ['total' => (int) $tr['tot'], 'done' => (int) $tr['done_cnt']];
        }

        // Build Employee Performance array
        $employeePerformance = [];
        $perfSum = 0;
        foreach ($empStats as $uid => $es) {
            $shifts = max(1, $es['days_attended']);
            $avgSec = (int) round($es['total_worked_seconds'] / $shifts);
            $punctRate = round(($es['on_time'] / $shifts) * 100, 1);

            $tInfo = $empTasksMap[$uid] ?? ['total' => 0, 'done' => 0];
            $taskRate = $tInfo['total'] > 0 ? round(($tInfo['done'] / $tInfo['total']) * 100, 1) : 100.0;

            // Weighted score: Punctuality 55% + Task completion 45% (if tasks assigned, else 70% punctuality + 30% shift hours)
            $hoursRatio = min(100, round(($avgSec / (8 * 3600)) * 100, 1));
            $perfScore = $tInfo['total'] > 0
                ? round(($punctRate * 0.50) + ($taskRate * 0.35) + ($hoursRatio * 0.15), 1)
                : round(($punctRate * 0.70) + ($hoursRatio * 0.30), 1);

            $rating = $perfScore >= 85 ? 'Excellent' : ($perfScore >= 65 ? 'Good' : 'Needs Review');
            $perfSum += $perfScore;

            $employeePerformance[] = [
                'user_id' => $uid,
                'name' => $es['name'],
                'avatar_path' => $es['avatar_path'],
                'employment_type' => $es['employment_type'],
                'days_attended' => $es['days_attended'],
                'total_worked_human' => formatDurationHuman($es['total_worked_seconds'], false),
                'total_decimal_hours' => round($es['total_worked_seconds'] / 3600, 2),
                'avg_worked_human' => formatDurationHuman($avgSec, false),
                'avg_decimal_hours' => round($avgSec / 3600, 2),
                'punctuality_rate' => $punctRate,
                'task_rate' => $taskRate,
                'performance_score' => $perfScore,
                'rating' => $rating,
            ];
        }
        usort($employeePerformance, fn($a, $b) => $b['total_decimal_hours'] <=> $a['total_decimal_hours']);

        $totalShifts = count($rawAtt);
        $avgSecOverall = $totalShifts > 0 ? (int) round($totalWorkedSec / $totalShifts) : 0;
        $punctualityOverall = $totalShifts > 0 ? round(($onTimeCount / $totalShifts) * 100, 1) : 100.0;
        $avgPerfOverall = !empty($employeePerformance) ? round($perfSum / count($employeePerformance), 1) : 0.0;

        // 3. Leave Analytics & Requests in Range
        $leaveRequests = $db->fetchAll(
            "SELECT lr.*, u.name AS employee_name, u.email AS employee_email, {$empTypeCol} AS employment_type,
                    r.name AS reviewer_name
             FROM leave_requests lr
             INNER JOIN users u ON lr.user_id = u.id
             LEFT JOIN users r ON lr.reviewed_by = r.id
             WHERE (lr.start_date <= ? AND lr.end_date >= ?)
                OR (DATE(lr.created_at) BETWEEN ? AND ?)
             ORDER BY lr.created_at DESC",
            [$to, $from, $from, $to]
        );

        $lrdByReq = [];
        if ($hasLrd && !empty($leaveRequests)) {
            $reqIds = implode(',', array_map('intval', array_column($leaveRequests, 'id')));
            foreach ($db->fetchAll("SELECT * FROM leave_request_dates WHERE leave_request_id IN ({$reqIds}) ORDER BY leave_date ASC") as $dr) {
                $lrdByReq[(int) $dr['leave_request_id']][] = $dr;
            }
        }

        $leaveStats = ['total' => count($leaveRequests), 'approved' => 0, 'pending' => 0, 'rejected' => 0, 'approved_days' => 0.0];
        $leaveByCat = ['Medical' => 0.0, 'Casual' => 0.0, 'Annual' => 0.0, 'Special / Training' => 0.0, 'Unpaid' => 0.0];

        foreach ($leaveRequests as &$lr) {
            if ($lr['status'] === 'approved') {
                $leaveStats['approved']++;
                $leaveStats['approved_days'] += (float) $lr['total_days'];
            } elseif ($lr['status'] === 'pending') {
                $leaveStats['pending']++;
            } elseif ($lr['status'] === 'rejected') {
                $leaveStats['rejected']++;
            }

            $catLbl = leaveTypeLabel($lr['leave_type']);
            if (!isset($leaveByCat[$catLbl])) {
                $leaveByCat[$catLbl] = 0.0;
            }
            if ($lr['status'] !== 'rejected' && $lr['status'] !== 'cancelled') {
                $leaveByCat[$catLbl] += (float) $lr['total_days'];
            }

            $rid = (int) $lr['id'];
            if (!empty($lrdByReq[$rid])) {
                $lr['dates_summary'] = implode(', ', array_map(function ($d) {
                    $tag = $d['status'] === 'rejected' ? ' [Rej]' : '';
                    return date('M d', strtotime($d['leave_date'])) . $tag;
                }, $lrdByReq[$rid]));
            } else {
                $lr['dates_summary'] = $lr['start_date'] === $lr['end_date']
                    ? date('M d, Y', strtotime($lr['start_date']))
                    : date('M d', strtotime($lr['start_date'])) . ' – ' . date('M d, Y', strtotime($lr['end_date']));
            }
        }
        unset($lr);

        $leaveBalances = $db->fetchAll(
            "SELECT lb.*, u.name AS employee_name, {$empTypeCol} AS employment_type
             FROM leave_balances lb
             INNER JOIN users u ON lb.user_id = u.id
             WHERE lb.year = ?
             ORDER BY u.name ASC, lb.leave_type ASC",
            [date('Y')]
        );

        return [
            'summary' => [
                'active_employees' => $activeEmployees,
                'total_shifts' => $totalShifts,
                'total_hours_seconds' => $totalWorkedSec,
                'total_hours_human' => formatDurationHuman($totalWorkedSec, false),
                'total_hours_decimal' => round($totalWorkedSec / 3600, 2),
                'avg_hours_human' => formatDurationHuman($avgSecOverall, false),
                'avg_hours_decimal' => round($avgSecOverall / 3600, 2),
                'on_time_count' => $onTimeCount,
                'late_count' => $lateCount,
                'early_leave_count' => $earlyLeaveCount,
                'punctuality_rate' => $punctualityOverall,
                'avg_performance' => $avgPerfOverall,
            ],
            'attendanceRecords' => $rawAtt,
            'attendanceTrend' => $attendanceTrend,
            'employeePerformance' => $employeePerformance,
            'taskStats' => $taskStats,
            'leaveStats' => $leaveStats,
            'leaveByCategory' => $leaveByCat,
            'leaveRequests' => $leaveRequests,
            'leaveBalances' => $leaveBalances,
        ];
    }

    // =========================================================
    // TCPDF VECTOR CHARTS & TABLE DRAWING HELPERS
    // =========================================================

    private function drawPdfBarChart(\TCPDF $pdf, float $x, float $y, float $w, float $h, array $trend): void
    {
        $pdf->SetFillColor(248, 250, 252);
        $pdf->SetDrawColor(203, 213, 225);
        $pdf->SetLineWidth(0.3);
        $pdf->RoundedRect($x, $y, $w, $h, 3, '1111', 'DF');

        $pdf->SetXY($x + 4, $y + 2.5);
        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->SetTextColor(6, 78, 59);
        $pdf->Cell($w - 8, 5, 'Daily Working Hours Trend', 0, 1, 'L');

        $slice = array_slice($trend, -12);
        if (empty($slice)) {
            $pdf->SetXY($x, $y + ($h / 2) - 3);
            $pdf->SetFont('helvetica', 'I', 8);
            $pdf->SetTextColor(148, 163, 184);
            $pdf->Cell($w, 6, 'No attendance trend data in selected range', 0, 0, 'C');
            return;
        }

        $plotX = $x + 12;
        $plotY = $y + 10;
        $plotW = $w - 17;
        $plotH = $h - 20;

        $maxVal = 1.0;
        foreach ($slice as $pt) {
            if ((float) $pt['hours'] > $maxVal) {
                $maxVal = (float) $pt['hours'];
            }
        }
        $maxVal = ceil($maxVal);

        // Horizontal gridlines
        $pdf->SetDrawColor(226, 232, 240);
        $pdf->SetFont('helvetica', '', 6.5);
        $pdf->SetTextColor(100, 116, 139);
        for ($g = 0; $g <= 3; $g++) {
            $gy = $plotY + $plotH - ($plotH * ($g / 3));
            $pdf->Line($plotX, $gy, $plotX + $plotW, $gy);
            $lbl = (string) round($maxVal * ($g / 3), 1);
            $pdf->SetXY($x + 1, $gy - 2);
            $pdf->Cell(10, 4, $lbl . 'h', 0, 0, 'R');
        }

        $n = count($slice);
        $slotW = $plotW / max(1, $n);
        $barW = min(9, $slotW * 0.62);

        foreach ($slice as $idx => $pt) {
            $val = (float) $pt['hours'];
            $barH = ($val / $maxVal) * $plotH;
            $bx = $plotX + ($idx * $slotW) + (($slotW - $barW) / 2);
            $by = $plotY + $plotH - $barH;

            $pdf->SetFillColor(16, 185, 129);
            if ($barH > 0.5) {
                $pdf->Rect($bx, $by, $barW, $barH, 'F');
            }
            // Value label on top
            $pdf->SetXY($bx - 2, max($plotY - 3, $by - 3.8));
            $pdf->SetFont('helvetica', 'B', 5.8);
            $pdf->SetTextColor(6, 78, 59);
            $pdf->Cell($barW + 4, 3.5, (string) round($val, 1), 0, 0, 'C');

            // Date label below
            $pdf->SetXY($bx - 2, $plotY + $plotH + 1);
            $pdf->SetFont('helvetica', '', 5.8);
            $pdf->SetTextColor(71, 85, 105);
            $pdf->Cell($barW + 4, 4, date('m/d', strtotime($pt['date'])), 0, 0, 'C');
        }
    }

    private function drawPdfDistributionChart(\TCPDF $pdf, float $x, float $y, float $w, float $h, array $data): void
    {
        $pdf->SetFillColor(248, 250, 252);
        $pdf->SetDrawColor(203, 213, 225);
        $pdf->SetLineWidth(0.3);
        $pdf->RoundedRect($x, $y, $w, $h, 3, '1111', 'DF');

        $pdf->SetXY($x + 4, $y + 2.5);
        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->SetTextColor(6, 78, 59);
        $pdf->Cell($w - 8, 5, 'Punctuality & Leave Mix', 0, 1, 'L');

        $items = [
            ['On Time', $data['summary']['on_time_count'], [16, 185, 129]],
            ['Late', $data['summary']['late_count'], [239, 68, 68]],
            ['Early Leave', $data['summary']['early_leave_count'], [245, 158, 11]],
            ['Medical Leave', (int) ($data['leaveByCategory']['Medical'] ?? 0), [14, 165, 233]],
            ['Casual / Annual', (int) (($data['leaveByCategory']['Casual'] ?? 0) + ($data['leaveByCategory']['Annual'] ?? 0)), [139, 92, 246]],
        ];

        $maxItem = 1;
        foreach ($items as $it) {
            if ($it[1] > $maxItem) {
                $maxItem = $it[1];
            }
        }

        $barMaxW = $w - 30;
        $curY = $y + 10;
        foreach ($items as $it) {
            $pdf->SetXY($x + 4, $curY);
            $pdf->SetFont('helvetica', '', 6.8);
            $pdf->SetTextColor(51, 65, 85);
            $pdf->Cell(22, 5, $it[0], 0, 0, 'L');

            // Track
            $pdf->SetFillColor(226, 232, 240);
            $pdf->Rect($x + 26, $curY + 1.2, $barMaxW - 8, 3, 'F');

            // Colored fill
            $fw = ($it[1] / $maxItem) * ($barMaxW - 8);
            if ($fw > 0.4) {
                $pdf->SetFillColor($it[2][0], $it[2][1], $it[2][2]);
                $pdf->Rect($x + 26, $curY + 1.2, $fw, 3, 'F');
            }

            $pdf->SetXY($x + $w - 11, $curY);
            $pdf->SetFont('helvetica', 'B', 7);
            $pdf->SetTextColor(15, 23, 42);
            $pdf->Cell(8, 5, (string) $it[1], 0, 1, 'R');
            $curY += 7.8;
        }
    }

    private function pdfSectionTitle(\TCPDF $pdf, string $title): void
    {
        if ($pdf->GetY() > 255) {
            $pdf->AddPage();
        }
        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->SetTextColor(6, 78, 59);
        $pdf->Cell(0, 7, $title, 0, 1, 'L');
        $pdf->SetDrawColor(16, 185, 129);
        $pdf->SetLineWidth(0.4);
        $pdf->Line(12, $pdf->GetY(), 198, $pdf->GetY());
        $pdf->Ln(2);
    }

    private function drawPdfTable(\TCPDF $pdf, array $columns, array $rows, ?array $totalsRow = null): void
    {
        $renderHead = function () use ($pdf, $columns) {
            $pdf->SetFillColor(5, 150, 105);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetDrawColor(5, 150, 105);
            $pdf->SetLineWidth(0.2);
            $pdf->SetFont('helvetica', 'B', 8);
            foreach ($columns as $c) {
                $pdf->Cell($c['w'], 7, $c['label'], 1, 0, $c['align'], true);
            }
            $pdf->Ln();
        };

        $renderHead();
        $pdf->SetFont('helvetica', '', 7.8);
        $pdf->SetDrawColor(203, 213, 225);

        if (empty($rows)) {
            $totalW = array_sum(array_column($columns, 'w'));
            $pdf->SetTextColor(100, 116, 139);
            $pdf->Cell($totalW, 8, 'No records found for this date range.', 1, 1, 'C');
            return;
        }

        foreach ($rows as $idx => $r) {
            if ($pdf->GetY() > 270) {
                $pdf->AddPage();
                $renderHead();
                $pdf->SetFont('helvetica', '', 7.8);
                $pdf->SetDrawColor(203, 213, 225);
            }
            $fill = $idx % 2 === 1;
            $pdf->SetFillColor(248, 250, 252);
            $pdf->SetTextColor(30, 41, 59);
            foreach ($columns as $ci => $c) {
                $pdf->Cell($c['w'], 6.2, (string) ($r[$ci] ?? ''), 1, 0, $c['align'], $fill);
            }
            $pdf->Ln();
        }

        if ($totalsRow !== null) {
            $pdf->SetFillColor(226, 232, 240);
            $pdf->SetTextColor(6, 78, 59);
            $pdf->SetFont('helvetica', 'B', 8);
            foreach ($columns as $ci => $c) {
                $pdf->Cell($c['w'], 6.8, (string) ($totalsRow[$ci] ?? ''), 1, 0, $c['align'], true);
            }
            $pdf->Ln();
        }
    }

    private function clip(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return mb_substr($text, 0, max(1, $max - 1)) . '…';
    }

    private function sanitizeDate(string $val, string $fallback): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($val)) && strtotime($val) !== false
            ? trim($val)
            : $fallback;
    }
}
