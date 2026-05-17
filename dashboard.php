<?php
session_start();
require_once 'db.php';
require_once 'includes/json_store.php';
require_once 'includes/layout.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: Login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$store = new JsonStore();

$total_users = $db->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$scheduled_sessions = $store->countWhere('tutoring_sessions', fn($r) => ($r['status'] ?? '') === 'Scheduled');
$active_enrollments = $store->countWhere('student_enrollments', fn($r) => ($r['status'] ?? '') === 'Active');
$progress_records = $store->countWhere('progress_records', fn() => true);

render_head('Tutoroo Dashboard');
render_sidebar('dashboard');
echo '<main class="main-content">';
render_top_header('Tutoring Dashboard', 'Overview of sessions, enrollments, and student progress');
?>
<div class="stats-grid">
    <div class="stat-card"><h3>Registered Users</h3><div class="value"><?php echo $total_users; ?></div></div>
    <div class="stat-card"><h3>Scheduled Sessions</h3><div class="value"><?php echo $scheduled_sessions; ?></div></div>
    <div class="stat-card"><h3>Active Enrollments</h3><div class="value"><?php echo $active_enrollments; ?></div></div>
    <div class="stat-card"><h3>Progress Records</h3><div class="value"><?php echo $progress_records; ?></div></div>
</div>
<?php render_panel_open('Tutoring Operations', 'Manage daily tutoring activities. Export summaries from Reports.'); ?>
<div class="quick-links">
    <a href="session_scheduling.php" class="btn btn-green">Session Scheduling</a>
    <a href="student_enrollment.php" class="btn btn-green">Student Enrollment</a>
    <a href="progress_records.php" class="btn btn-green">Progress Records</a>
    <a href="reports.php" class="btn btn-blue">Generate Reports</a>
</div>
<?php render_panel_close(); ?>

<?php render_panel_open('Getting Started', 'First-time setup for the tutoring platform database.'); ?>
<p class="panel-desc">
    Tutoring data (subjects, sessions, enrollments, progress) is stored in the <code>data/</code> JSON files.
    User accounts remain in MySQL. Ensure Apache is running, then log in and schedule your first session.
</p>
<?php render_panel_close(); ?>
<?php
echo '</main>';
render_footer();
