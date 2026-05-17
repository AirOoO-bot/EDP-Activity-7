<?php
require_once 'includes/auth.php';
require_once 'db.php';
require_once 'includes/json_store.php';
require_once 'includes/layout.php';

$database = new Database();
$db = $database->getConnection();
$store = new JsonStore();
$message = '';
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_student'])) {
    $studentId = (int)$_POST['student_user_id'];
    $subjectId = (int)$_POST['subject_id'];
    $packageHours = (int)$_POST['package_hours'];
    $enrollmentDate = $_POST['enrollment_date'];

    $subject = $store->getSubjectById($subjectId);
    if (!$subject || $packageHours < 1) {
        $message = "<div class='status-error'>Invalid package hours or subject.</div>";
    } else {
        $hourlyRate = (float)$subject['hourly_rate'];
        $tuitionFee = $hourlyRate * $packageHours;
        $ok = $store->addEnrollment([
            'student_user_id' => $studentId,
            'subject_id' => $subjectId,
            'package_hours' => $packageHours,
            'tuition_fee' => $tuitionFee,
            'enrollment_date' => $enrollmentDate,
            'status' => 'Active',
            'processed_by' => $userId,
        ]);
        if ($ok) {
            $message = "<div class='status-success'>Enrollment saved. Tuition: PHP " . number_format($tuitionFee, 2) . "</div>";
        } else {
            $message = "<div class='status-error'>Could not save enrollment.</div>";
        }
    }
}

$subjects = $store->getSubjects();
$students = $store->getActiveUsersByRole($db, 'Student');
$list = $store->listEnrollments($db);

render_head('Student Enrollment - Tutoroo');
render_sidebar('enrollment');
echo '<main class="main-content">';
render_top_header('Student Enrollment', 'Register students for subject packages and tuition plans');

if ($message !== '') {
    echo '<div class="page-alerts">' . $message . '</div>';
}

render_panel_open('New Enrollment', 'Select student, subject, and package hours. Tuition is calculated automatically.');
?>
<form method="POST" id="enrollForm">
    <div class="form-grid form-grid-3">
        <div class="field">
            <label for="student_user_id">Student</label>
            <select id="student_user_id" name="student_user_id" required>
                <option value="">Select student</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?php echo (int)$s['user_id']; ?>"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="subject_id">Subject</label>
            <select id="subject_id" name="subject_id" required>
                <option value="">Select subject</option>
                <?php foreach ($subjects as $sub): ?>
                    <option value="<?php echo (int)$sub['subject_id']; ?>" data-rate="<?php echo $sub['hourly_rate']; ?>">
                        <?php echo htmlspecialchars($sub['subject_code'] . ' — ' . $sub['subject_name']); ?> (PHP <?php echo number_format($sub['hourly_rate'], 2); ?>/hr)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="package_hours">Package hours</label>
            <input type="number" id="package_hours" name="package_hours" min="1" value="10" required>
        </div>
    </div>
    <div class="form-grid form-grid-2">
        <div class="field">
            <label for="enrollment_date">Enrollment date</label>
            <input type="date" id="enrollment_date" name="enrollment_date" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
    </div>
    <p id="tuitionPreview" class="form-preview">Estimated tuition: PHP 0.00</p>
    <div class="form-actions">
        <button type="submit" name="enroll_student" class="btn btn-green">Enroll student</button>
    </div>
</form>
<script>
(function () {
    const subject = document.getElementById('subject_id');
    const hours = document.getElementById('package_hours');
    const preview = document.getElementById('tuitionPreview');
    function update() {
        const rate = parseFloat(subject.options[subject.selectedIndex].dataset.rate || 0);
        const total = rate * (parseInt(hours.value, 10) || 0);
        preview.textContent = 'Estimated tuition: PHP ' + total.toLocaleString('en-PH', {minimumFractionDigits: 2});
    }
    subject.addEventListener('change', update);
    hours.addEventListener('input', update);
})();
</script>
<?php
render_panel_close();
render_panel_open('Enrollment Records', 'View all student subject enrollments and payment totals.');
?>
<div class="data-grid-toolbar">
    <input type="text" data-grid-filter="enrollGrid" placeholder="Filter records…">
    <div class="toolbar-actions">
        <a href="reports.php?type=enrollment" class="btn btn-blue">Export via Reports</a>
    </div>
</div>
<div class="data-grid-wrap">
    <table class="data-grid" id="enrollGrid">
        <thead>
            <tr><th>ID</th><th>Student</th><th>Subject</th><th>Hours</th><th>Tuition (PHP)</th><th>Date</th><th>Status</th><th>Processed By</th></tr>
        </thead>
        <tbody>
        <?php if (count($list) > 0): foreach ($list as $r): ?>
            <tr>
                <td><?php echo $r['enrollment_id']; ?></td>
                <td><?php echo htmlspecialchars($r['student_name']); ?></td>
                <td><?php echo htmlspecialchars($r['subject_name']); ?></td>
                <td><?php echo $r['package_hours']; ?></td>
                <td><?php echo number_format($r['tuition_fee'], 2); ?></td>
                <td><?php echo $r['enrollment_date']; ?></td>
                <td><span class="badge-<?php echo strtolower($r['status']); ?>"><?php echo $r['status']; ?></span></td>
                <td><?php echo htmlspecialchars($r['processed_by_name']); ?></td>
            </tr>
        <?php endforeach; else: ?>
            <tr class="empty-row"><td colspan="8">No enrollments yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
render_panel_close();
echo '</main>';
render_footer();
