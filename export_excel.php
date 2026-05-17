<?php
require_once 'includes/auth.php';
require_once 'db.php';
require_once 'includes/json_store.php';
require_once 'includes/excel_report.php';

$database = new Database();
$db = $database->getConnection();
$store = new JsonStore();

$type = $_GET['type'] ?? 'sessions';
$signatory = trim($_GET['signatory'] ?? '');
if ($signatory === '') {
    $signatory = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
}
if ($signatory === '') {
    $signatory = $_SESSION['username'] ?? 'System User';
}

$config = null;

switch ($type) {
    case 'enrollment':
        $rows = [];
        $chartData = [];
        foreach ($store->reportEnrollments($db) as $r) {
            $rows[] = [$r['enrollment_id'], $r['student'], $r['subject_name'], $r['package_hours'], $r['tuition_fee'], $r['enrollment_date'], $r['status']];
            $chartData[$r['subject_name']] = ($chartData[$r['subject_name']] ?? 0) + (float)$r['tuition_fee'];
        }
        if (empty($chartData)) {
            $chartData = ['No Data' => 0];
        }
        $config = [
            'title' => 'Student Enrollment Report',
            'headers' => ['ID', 'Student', 'Subject', 'Hours', 'Tuition (PHP)', 'Date', 'Status'],
            'rows' => $rows,
            'chart' => [
                'title' => 'Tuition Revenue by Subject',
                'label_header' => 'Subject',
                'value_header' => 'Total Tuition (PHP)',
                'data' => $chartData,
            ],
            'signatory' => $signatory,
            'filename' => 'Tutoroo_Enrollment_Report_' . date('Ymd') . '.xlsx',
        ];
        break;

    case 'progress':
        $rows = [];
        $chartData = ['Excellent' => 0, 'Good' => 0, 'Needs Improvement' => 0];
        foreach ($store->reportProgress($db) as $r) {
            $rows[] = [$r['progress_id'], $r['student'], $r['subject_name'], $r['session_date'], $r['assessment_score'], $r['performance_level'], $r['notes']];
            if (isset($chartData[$r['performance_level']])) {
                $chartData[$r['performance_level']]++;
            }
        }
        if (array_sum($chartData) === 0) {
            $chartData = ['No Data' => 0];
        }
        $config = [
            'title' => 'Student Progress Report',
            'headers' => ['ID', 'Student', 'Subject', 'Date', 'Score', 'Performance', 'Notes'],
            'rows' => $rows,
            'chart' => [
                'title' => 'Performance Level Summary',
                'label_header' => 'Performance',
                'value_header' => 'Count',
                'data' => $chartData,
            ],
            'signatory' => $signatory,
            'filename' => 'Tutoroo_Progress_Report_' . date('Ymd') . '.xlsx',
        ];
        break;

    default:
        $rows = [];
        $chartData = ['Scheduled' => 0, 'Completed' => 0, 'Cancelled' => 0, 'No-Show' => 0];
        foreach ($store->reportSessions($db) as $r) {
            $rows[] = [
                $r['session_id'],
                $r['subject_name'],
                $r['tutor'],
                $r['student'],
                $r['session_date'],
                substr($r['session_time'], 0, 5),
                $r['duration_minutes'],
                $r['status'],
            ];
            if (isset($chartData[$r['status']])) {
                $chartData[$r['status']]++;
            }
        }
        if (array_sum($chartData) === 0) {
            $chartData = ['No Data' => 0];
        }
        $config = [
            'title' => 'Tutoring Session Report',
            'headers' => ['ID', 'Subject', 'Tutor', 'Student', 'Date', 'Time', 'Minutes', 'Status'],
            'rows' => $rows,
            'chart' => [
                'title' => 'Session Status Summary',
                'label_header' => 'Status',
                'value_header' => 'Count',
                'data' => $chartData,
            ],
            'signatory' => $signatory,
            'filename' => 'Tutoroo_Sessions_Report_' . date('Ymd') . '.xlsx',
        ];
        break;
}

export_excel_report($config);
