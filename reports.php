<?php
require_once 'includes/auth.php';
require_once 'db.php';
require_once 'includes/json_store.php';
require_once 'includes/layout.php';

$database = new Database();
$db = $database->getConnection();
$store = new JsonStore();
$type = $_GET['type'] ?? 'sessions';
$allowed = ['sessions', 'enrollment', 'progress'];
if (!in_array($type, $allowed, true)) {
    $type = 'sessions';
}

$signatory = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));
if ($signatory === '') {
    $signatory = $_SESSION['username'] ?? 'System User';
}

$title = '';
$exportType = $type;

switch ($type) {
    case 'enrollment':
        $title = 'Student Enrollment Report';
        $result = $store->reportEnrollments($db);
        break;
    case 'progress':
        $title = 'Student Progress Report';
        $result = $store->reportProgress($db);
        break;
    default:
        $title = 'Tutoring Session Report';
        $exportType = 'sessions';
        $result = $store->reportSessions($db);
        break;
}

function report_badge_class($label)
{
    $map = [
        'Scheduled' => 'badge-scheduled',
        'Completed' => 'badge-completed',
        'Cancelled' => 'badge-cancelled',
        'No-Show' => 'badge-noshow',
        'Active' => 'badge-active',
        'Withdrawn' => 'badge-withdrawn',
        'Excellent' => 'badge-excellent',
        'Good' => 'badge-good',
        'Needs Improvement' => 'badge-needs-improvement',
    ];
    return $map[$label] ?? 'badge-active';
}

render_head('Reports - Tutoroo');
render_sidebar('reports');
echo '<main class="main-content">';
render_top_header('Tutoring Reports', 'View records in the data grid and export to Excel');
?>
<div class="report-tabs">
    <a href="reports.php?type=sessions" class="<?php echo $type === 'sessions' ? 'active' : ''; ?>">Sessions</a>
    <a href="reports.php?type=enrollment" class="<?php echo $type === 'enrollment' ? 'active' : ''; ?>">Enrollment</a>
    <a href="reports.php?type=progress" class="<?php echo $type === 'progress' ? 'active' : ''; ?>">Progress</a>
</div>

<?php render_panel_open($title, 'Filter records below or export to Excel with a signatory name.'); ?>
    <div class="data-grid-toolbar">
        <input type="text" data-grid-filter="reportGrid" placeholder="Search report records…">
        <div class="toolbar-actions">
            <form method="GET" action="export_excel.php" class="export-inline-form">
                <input type="hidden" name="type" value="<?php echo htmlspecialchars($exportType); ?>">
                <input type="text" name="signatory" value="<?php echo htmlspecialchars($signatory); ?>" placeholder="Signatory name" required>
                <button type="submit" class="btn btn-orange">Export to Excel</button>
            </form>
        </div>
    </div>
    <div class="data-grid-wrap">
        <?php if ($type === 'enrollment'): ?>
        <table class="data-grid" id="reportGrid">
            <thead><tr><th>ID</th><th>Student</th><th>Subject</th><th>Hours</th><th>Tuition</th><th>Date</th><th>Status</th><th>Processed By</th></tr></thead>
            <tbody>
            <?php if (count($result) > 0): foreach ($result as $r): ?>
                <tr>
                    <td><?php echo $r['enrollment_id']; ?></td>
                    <td><?php echo htmlspecialchars($r['student']); ?></td>
                    <td><?php echo htmlspecialchars($r['subject_name']); ?></td>
                    <td><?php echo $r['package_hours']; ?></td>
                    <td><?php echo number_format($r['tuition_fee'], 2); ?></td>
                    <td><?php echo $r['enrollment_date']; ?></td>
                    <td><span class="<?php echo report_badge_class($r['status']); ?>"><?php echo $r['status']; ?></span></td>
                    <td><?php echo htmlspecialchars($r['processed_by']); ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr class="empty-row"><td colspan="8">No records.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <?php elseif ($type === 'progress'): ?>
        <table class="data-grid" id="reportGrid">
            <thead><tr><th>ID</th><th>Student</th><th>Subject</th><th>Date</th><th>Score</th><th>Performance</th><th>Notes</th><th>Recorded By</th></tr></thead>
            <tbody>
            <?php if (count($result) > 0): foreach ($result as $r): ?>
                <tr>
                    <td><?php echo $r['progress_id']; ?></td>
                    <td><?php echo htmlspecialchars($r['student']); ?></td>
                    <td><?php echo htmlspecialchars($r['subject_name']); ?></td>
                    <td><?php echo $r['session_date']; ?></td>
                    <td><?php echo $r['assessment_score']; ?></td>
                    <td><span class="<?php echo report_badge_class($r['performance_level']); ?>"><?php echo htmlspecialchars($r['performance_level']); ?></span></td>
                    <td><?php echo htmlspecialchars($r['notes']); ?></td>
                    <td><?php echo htmlspecialchars($r['recorded_by']); ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr class="empty-row"><td colspan="8">No records.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <?php else: ?>
        <table class="data-grid" id="reportGrid">
            <thead><tr><th>ID</th><th>Subject</th><th>Tutor</th><th>Student</th><th>Date</th><th>Time</th><th>Duration</th><th>Status</th><th>Processed By</th></tr></thead>
            <tbody>
            <?php if (count($result) > 0): foreach ($result as $r): ?>
                <tr>
                    <td><?php echo $r['session_id']; ?></td>
                    <td><?php echo htmlspecialchars($r['subject_name']); ?></td>
                    <td><?php echo htmlspecialchars($r['tutor']); ?></td>
                    <td><?php echo htmlspecialchars($r['student']); ?></td>
                    <td><?php echo $r['session_date']; ?></td>
                    <td><?php echo substr($r['session_time'], 0, 5); ?></td>
                    <td><?php echo (int)$r['duration_minutes']; ?> min</td>
                    <td><span class="<?php echo report_badge_class($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
                    <td><?php echo htmlspecialchars($r['processed_by']); ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr class="empty-row"><td colspan="9">No records.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    <p class="panel-footnote">
        Excel templates include company header with logo, data sheet, signature placeholders, and Sheet 2 with a chart.
    </p>
<?php render_panel_close(); ?>
<?php
echo '</main>';
render_footer();
