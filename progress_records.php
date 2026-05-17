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

function performance_from_score($score)
{
    if ($score >= 90) {
        return 'Excellent';
    }
    if ($score >= 75) {
        return 'Good';
    }
    return 'Needs Improvement';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_progress'])) {
    $studentId = (int)$_POST['student_user_id'];
    $subjectId = (int)$_POST['subject_id'];
    $sessionDate = $_POST['session_date'];
    $score = (int)$_POST['assessment_score'];
    $notes = $_POST['notes'] ?? '';

    if ($score < 0 || $score > 100) {
        $message = "<div class='status-error'>Assessment score must be between 0 and 100.</div>";
    } elseif (!$store->getSubjectById($subjectId)) {
        $message = "<div class='status-error'>Invalid subject selected.</div>";
    } else {
        $level = performance_from_score($score);
        $ok = $store->addProgress([
            'student_user_id' => $studentId,
            'subject_id' => $subjectId,
            'session_date' => $sessionDate,
            'assessment_score' => $score,
            'performance_level' => $level,
            'notes' => $notes,
            'recorded_by' => $userId,
        ]);
        if ($ok) {
            $message = "<div class='status-success'>Progress record saved. Performance: $level</div>";
        } else {
            $message = "<div class='status-error'>Could not save progress record.</div>";
        }
    }
}

$subjects = $store->getSubjects();
$students = $store->getActiveUsersByRole($db, 'Student');
$list = $store->listProgress($db);

function progress_badge_class($level)
{
    $map = [
        'Excellent' => 'badge-excellent',
        'Good' => 'badge-good',
        'Needs Improvement' => 'badge-needs-improvement',
    ];
    return $map[$level] ?? 'badge-active';
}

render_head('Progress Records - Tutoroo');
render_sidebar('progress');
echo '<main class="main-content">';
render_top_header('Student Progress Records', 'Track assessment scores and learning performance after sessions');

if ($message !== '') {
    echo '<div class="page-alerts">' . $message . '</div>';
}

render_panel_open('Record Progress', 'Log assessment results for a student after a tutoring session.');
?>
<form method="POST">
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
                    <option value="<?php echo (int)$sub['subject_id']; ?>">
                        <?php echo htmlspecialchars($sub['subject_code'] . ' — ' . $sub['subject_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="session_date">Session date</label>
            <input type="date" id="session_date" name="session_date" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
    </div>
    <div class="form-grid form-grid-2">
        <div class="field">
            <label for="assessment_score">Assessment score (0–100)</label>
            <input type="number" id="assessment_score" name="assessment_score" min="0" max="100" value="85" required>
        </div>
        <div class="field">
            <label for="notes">Notes</label>
            <input type="text" id="notes" name="notes" placeholder="Session summary or recommendations">
        </div>
    </div>
    <p id="performancePreview" class="form-preview">Performance level: Good</p>
    <div class="form-actions">
        <button type="submit" name="save_progress" class="btn btn-green">Save progress record</button>
    </div>
</form>
<script>
(function () {
    const score = document.getElementById('assessment_score');
    const preview = document.getElementById('performancePreview');
    function levelFor(val) {
        if (val >= 90) return 'Excellent';
        if (val >= 75) return 'Good';
        return 'Needs Improvement';
    }
    function update() {
        const val = parseInt(score.value || 0, 10);
        preview.textContent = 'Performance level: ' + levelFor(val);
    }
    score.addEventListener('input', update);
    update();
})();
</script>
<?php
render_panel_close();
render_panel_open('Progress History', 'Review past assessments and performance ratings.');
?>
<div class="data-grid-toolbar">
    <input type="text" data-grid-filter="progressGrid" placeholder="Filter records…">
    <div class="toolbar-actions">
        <a href="reports.php?type=progress" class="btn btn-blue">Export via Reports</a>
    </div>
</div>
<div class="data-grid-wrap">
    <table class="data-grid" id="progressGrid">
        <thead>
            <tr><th>ID</th><th>Student</th><th>Subject</th><th>Date</th><th>Score</th><th>Performance</th><th>Notes</th><th>Recorded By</th></tr>
        </thead>
        <tbody>
        <?php if (count($list) > 0): foreach ($list as $r): ?>
            <tr>
                <td><?php echo $r['progress_id']; ?></td>
                <td><?php echo htmlspecialchars($r['student_name']); ?></td>
                <td><?php echo htmlspecialchars($r['subject_name']); ?></td>
                <td><?php echo $r['session_date']; ?></td>
                <td><?php echo $r['assessment_score']; ?></td>
                <td><span class="<?php echo progress_badge_class($r['performance_level']); ?>"><?php echo htmlspecialchars($r['performance_level']); ?></span></td>
                <td><?php echo htmlspecialchars($r['notes']); ?></td>
                <td><?php echo htmlspecialchars($r['recorded_by_name']); ?></td>
            </tr>
        <?php endforeach; else: ?>
            <tr class="empty-row"><td colspan="8">No progress records yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
render_panel_close();
echo '</main>';
render_footer();

