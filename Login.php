<?php
session_start();
require_once 'db.php';

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $database = new Database();
    $db = $database->getConnection();

    $username = $db->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT user_id, username, password, first_name, last_name, account_status FROM users WHERE username = '$username'";
    $result = $db->query($sql);

    if ($result && $result->num_rows == 1) {
        $row = $result->fetch_assoc();

        if ($row['account_status'] === 'Inactive') {
            $error_message = "Your account is deactivated. Please contact support.";
        } elseif ($password === $row['password']) {
            $_SESSION['user_id'] = $row['user_id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['first_name'] = $row['first_name'];
            $_SESSION['last_name'] = $row['last_name'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error_message = "Invalid password.";
        }
    } else {
        $error_message = "Invalid username.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutoroo Login</title>
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="login-page">

    <div class="login-container">
        <div class="login-header">
            <h2>Tutoroo</h2>
            <p>Sign in to manage tutoring sessions and student progress</p>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="status-error page-alerts"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <form action="Login.php" method="POST">
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username" required>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>

            <div class="login-form-actions">
                <label class="remember-me">
                    <input type="checkbox" name="remember"> Remember me
                </label>
                <a href="password_recovery.php" class="forgot-password">Forgot password?</a>
            </div>

            <button type="submit" class="login-btn">Log In</button>
        </form>

        <div class="login-footer">
            <p><a href="about.html">About this program</a></p>
        </div>
    </div>

</body>
</html>
