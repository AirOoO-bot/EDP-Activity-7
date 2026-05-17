<?php
require_once 'includes/auth.php';
require_once 'db.php';
require_once 'includes/layout.php';
// this is my test clonerss
$database = new Database();
$db = $database->getConnection();
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_user'])) {
        $username = $db->real_escape_string($_POST['username']);
        $email = $db->real_escape_string($_POST['email']);
        $fname = $db->real_escape_string($_POST['first_name']);
        $lname = $db->real_escape_string($_POST['last_name']);
        $role = $db->real_escape_string($_POST['role']);
        $password = $db->real_escape_string($_POST['password']);

        $sql = "INSERT INTO users (username, password, email, first_name, last_name, role, account_status)
                VALUES ('$username', '$password', '$email', '$fname', '$lname', '$role', 'Active')";
        if ($db->query($sql)) {
            $message = "<div class='status-success'>Account created successfully.</div>";
        } else {
            $message = "<div class='status-error'>Error creating account: " . htmlspecialchars($db->error) . "</div>";
        }
    } elseif (isset($_POST['update_user'])) {
        $id = (int)$_POST['user_id'];
        $fname = $db->real_escape_string($_POST['first_name']);
        $lname = $db->real_escape_string($_POST['last_name']);
        $role = $db->real_escape_string($_POST['role']);

        $sql = "UPDATE users SET first_name='$fname', last_name='$lname', role='$role' WHERE user_id=$id";
        if ($db->query($sql)) {
            $message = "<div class='status-success'>Account updated successfully.</div>";
        } else {
            $message = "<div class='status-error'>Error updating account.</div>";
        }
    }
}

if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $sql = "UPDATE users SET account_status = IF(account_status='Active', 'Inactive', 'Active') WHERE user_id=$id";
    $db->query($sql);
    header("Location: user_management.php");
    exit();
}

$search = "";
$search_query = "";
if (isset($_GET['search'])) {
    $search = $db->real_escape_string($_GET['search']);
    $search_query = "WHERE username LIKE '%$search%' OR email LIKE '%$search%' OR first_name LIKE '%$search%' OR last_name LIKE '%$search%'";
}
$users_result = $db->query("SELECT * FROM users $search_query ORDER BY user_id DESC");

$edit_user = null;
if (isset($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $edit_result = $db->query("SELECT * FROM users WHERE user_id = $edit_id");
    if ($edit_result && $edit_result->num_rows > 0) {
        $edit_user = $edit_result->fetch_assoc();
    }
}

render_head('User Management - Tutoroo');
render_sidebar('users');
echo '<main class="main-content">';
render_top_header('User Management', 'Create accounts, edit profiles, and control access status');

if ($message !== '') {
    echo '<div class="page-alerts">' . $message . '</div>';
}
?>
<?php render_panel_open($edit_user ? 'Update Account Profile' : 'Add New Account', $edit_user ? 'Edit name and role for this user.' : 'Fill in the details to register a new account.'); ?>
<form action="user_management.php" method="POST">
    <?php if ($edit_user): ?>
        <input type="hidden" name="user_id" value="<?php echo $edit_user['user_id']; ?>">
    <?php endif; ?>

    <div class="form-grid form-grid-2">
        <div class="field">
            <label for="first_name">First name</label>
            <input type="text" id="first_name" name="first_name" value="<?php echo $edit_user ? htmlspecialchars($edit_user['first_name']) : ''; ?>" required>
        </div>
        <div class="field">
            <label for="last_name">Last name</label>
            <input type="text" id="last_name" name="last_name" value="<?php echo $edit_user ? htmlspecialchars($edit_user['last_name']) : ''; ?>" required>
        </div>
    </div>

    <div class="form-grid form-grid-<?php echo $edit_user ? '2' : '3'; ?>">
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : ''; ?>" <?php echo $edit_user ? 'readonly' : 'required'; ?>>
        </div>
        <?php if (!$edit_user): ?>
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
        <?php endif; ?>
    </div>

    <div class="form-grid form-grid-2">
        <div class="field">
            <label for="role">Role</label>
            <select id="role" name="role" required>
                <option value="Student" <?php echo ($edit_user && $edit_user['role'] == 'Student') ? 'selected' : ''; ?>>Student</option>
                <option value="Tutor" <?php echo ($edit_user && $edit_user['role'] == 'Tutor') ? 'selected' : ''; ?>>Tutor</option>
                <option value="Admin" <?php echo ($edit_user && $edit_user['role'] == 'Admin') ? 'selected' : ''; ?>>Admin</option>
            </select>
        </div>
    </div>

    <div class="form-actions">
        <?php if ($edit_user): ?>
            <button type="submit" name="update_user" class="btn btn-green">Save changes</button>
            <a href="user_management.php" class="btn btn-gray">Cancel</a>
        <?php else: ?>
            <button type="submit" name="add_user" class="btn btn-green">Create account</button>
        <?php endif; ?>
    </div>
</form>
<?php render_panel_close(); ?>

<?php render_panel_open('Account List', 'Search and manage all registered users.'); ?>
<form action="user_management.php" method="GET" class="search-bar">
    <input type="text" name="search" placeholder="Search by name, username, or email…" value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit" class="btn btn-gray">Search</button>
    <?php if ($search !== ""): ?>
        <a href="user_management.php" class="btn btn-gray">Clear</a>
    <?php endif; ?>
</form>

<div class="data-grid-wrap">
    <table class="simple-table">
        <thead>
            <tr>
                <th>ID</th><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($users_result && $users_result->num_rows > 0): ?>
                <?php while ($row = $users_result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['user_id']; ?></td>
                    <td><?php echo htmlspecialchars($row['first_name'] . " " . $row['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                    <td><?php echo htmlspecialchars($row['role']); ?></td>
                    <td>
                        <span class="<?php echo $row['account_status'] == 'Active' ? 'badge-active' : 'badge-inactive'; ?>">
                            <?php echo $row['account_status']; ?>
                        </span>
                    </td>
                    <td>
                        <a href="user_management.php?edit_id=<?php echo $row['user_id']; ?>" class="action-link">Edit</a>
                        <?php if ($row['username'] != 'admin'): ?>
                            <a href="user_management.php?toggle_status=<?php echo $row['user_id']; ?>"
                               class="action-link <?php echo $row['account_status'] == 'Active' ? 'action-danger' : ''; ?>">
                                Set <?php echo $row['account_status'] == 'Active' ? 'Inactive' : 'Active'; ?>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr class="empty-row"><td colspan="6">No accounts found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php
render_panel_close();
echo '</main>';
render_footer();
