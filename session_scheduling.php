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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_session'])) {
    $subjectId = (int)$_POST['subject_id'];
    $tutorId = (int)$_POST['tutor_user_id'];
    $studentId = (int)$_POST['student_user_id'];
    $sessionDate = $_POST['session_date'];
    $sessionTime = $_POST['session_time'];
    $duration = (int)$_POST['duration_minutes'];

    if ($tutorId === $studentId) {
        $message = "<div class='status-error'>Tutor and student must be different users.</div>";
    } elseif ($duration < 30) {
        $message = "<div class='status-error'>Session must be at least 30 minutes.</div>";
    } elseif (!$store->getSubjectById($subjectId)) {
        $message = "<div class='status-error'>Invalid subject selected.</div>";
    } else {
        $ok = $store->addSession([
            'subject_id' => $subjectId,
            'tutor_user_id' => $tutorId,
            'student_user_id' => $studentId,
            'session_date' => $sessionDate,
            'session_time' => $sessionTime,
            'duration_minutes' => $duration,
            'status' => 'Scheduled',
            'processed_by' => $userId,
        ]);
        if ($ok) {
            $message = "<div class='status-success'>Tutoring session scheduled successfully.</div>";
        } else {
            $message = "<div class='status-error'>Could not save session. Check data folder permissions.</div>";
        }
    }
}

if (isset($_GET['complete_id'])) {
    $id = (int)$_GET['complete_id'];
    $row = $store->getSessionById($id);
    if ($row && $row['status'] === 'Scheduled') {
        $store->updateSessionStatus($id, 'Completed');
        header('Location: session_scheduling.php');
        exit();
    }
}

if (isset($_GET['cancel_id'])) {
    $id = (int)$_GET['cancel_id'];
    $row = $store->getSessionById($id);
    if ($row && $row['status'] === 'Scheduled') {
        $store->updateSessionStatus($id, 'Cancelled');
        header('Location: session_scheduling.php');
        exit();
    }
}

$subjects = $store->getSubjects();
$tutors = $store->getActiveUsersByRole($db, 'Tutor');
$students = $store->getActiveUsersByRole($db, 'Student');
$list = $store->listSessions($db);

function session_badge_class($status)
{
    $map = [
        'Scheduled' => 'badge-scheduled',
        'Completed' => 'badge-completed',
        'Cancelled' => 'badge-cancelled',
        'No-Show' => 'badge-noshow',
    ];
    return $map[$status] ?? 'badge-active';
}

render_head('Session Scheduling - Tutoroo');
render_sidebar('sessions');
echo '<main class="main-content">';
render_top_header('Session Scheduling', 'Schedule and manage one-on-one tutoring sessions');

if ($message !== '') {
    echo '<div class="page-alerts">' . $message . '</div>';
}

render_panel_open('Schedule New Session', 'Assign a tutor and student to a subject with date and time.');
?>
<form method="POST">
    <div class="form-grid form-grid-3">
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
            <label for="tutor_user_id">Tutor</label>
            <select id="tutor_user_id" name="tutor_user_id" required>
                <option value="">Select tutor</option>
                <?php foreach ($tutors as $t): ?>
                    <option value="<?php echo (int)$t['user_id']; ?>"><?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="student_user_id">Student</label>
            <select id="student_user_id" name="student_user_id" required>
                <option value="">Select student</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?php echo (int)$s['user_id']; ?>"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-grid form-grid-3">
        <div class="field">
            <label for="session_date">Session date</label>
            <input type="date" id="session_date" name="session_date" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
        <div class="field">
            <label for="session_time">Start time</label>
            <input type="time" id="session_time" name="session_time" value="09:00" required>
        </div>
        <div class="field">
            <label for="duration_minutes">Duration (minutes)</label>
            <input type="number" id="duration_minutes" name="duration_minutes" min="30" step="15" value="60" required>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" name="schedule_session" class="btn btn-green">Schedule session</button>
    </div>
</form>
<?php
render_panel_close();
render_panel_open('Scheduled Sessions', 'Mark sessions as completed or cancelled when needed.');
?>
<div class="data-grid-toolbar">
    <input type="text" data-grid-filter="sessionGrid" placeholder="Filter records…">
    <div class="toolbar-actions">
        <a href="reports.php?type=sessions" class="btn btn-blue">Export via Reports</a>
    </div>
</div>
<div class="data-grid-wrap">
    <table class="data-grid" id="sessionGrid">
        <thead>
            <tr>
                <th>ID</th><th>Subject</th><th>Tutor</th><th>Student</th><th>Date</th><th>Time</th><th>Duration</th><th>Status</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (count($list) > 0): foreach ($list as $r): ?>
            <tr>
                <td><?php echo $r['session_id']; ?></td>
                <td><?php echo htmlspecialchars($r['subject_name']); ?></td>
                <td><?php echo htmlspecialchars($r['tutor_name']); ?></td>
                <td><?php echo htmlspecialchars($r['student_name']); ?></td>
                <td><?php echo $r['session_date']; ?></td>
                <td><?php echo substr($r['session_time'], 0, 5); ?></td>
                <td><?php echo (int)$r['duration_minutes']; ?> min</td>
                <td><span class="<?php echo session_badge_class($r['status']); ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
                <td>
                    <?php if ($r['status'] === 'Scheduled'): ?>
                        <a class="action-link" href="session_scheduling.php?complete_id=<?php echo $r['session_id']; ?>">Complete</a>
                        <a class="action-link action-danger" href="session_scheduling.php?cancel_id=<?php echo $r['session_id']; ?>">Cancel</a>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; else: ?>
            <tr class="empty-row"><td colspan="9">No sessions scheduled yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
render_panel_close();
echo '</main>';
render_footer();
