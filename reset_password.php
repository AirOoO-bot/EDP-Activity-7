<?php
require_once 'db.php';

$message = "";
$valid_token = false;
$token = "";

// 1. Verify the token from the URL
if (isset($_GET['token'])) {
    $database = new Database();
    $db = $database->getConnection();
    $token = $db->real_escape_string($_GET['token']);

    $sql = "SELECT user_id FROM users WHERE recovery_token = '$token'";
    $result = $db->query($sql);

    if ($result && $result->num_rows == 1) {
        $valid_token = true; // Token is good, show the form
    } else {
        $message = "<div class='status-error'>Invalid or expired recovery token.</div>";
    }
}

// 2. Handle the new password submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['new_password'])) {
    $database = new Database();
    $db = $database->getConnection();
    
    $token = $db->real_escape_string($_POST['token']);
    $new_password = $db->real_escape_string($_POST['new_password']); // PLAIN TEXT for testing

    // Update the password and wipe out the token
    $update_sql = "UPDATE users SET password = '$new_password', recovery_token = NULL WHERE recovery_token = '$token'";
    
    if($db->query($update_sql)) {
        $message = "<div class='status-success'>
                        Password updated successfully! <br><br> 
                        <a href='login.php' style='color:#2e7d32; font-weight:bold;'>Click here to Login</a>
                    </div>";
        $valid_token = false; // Hide the form after success
    } else {
        $message = "<div class='status-error'>Error updating password.</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Password</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #e8f5e9; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .recovery-container { background-color: #ffffff; width: 100%; max-width: 400px; padding: 40px; border-radius: 10px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1); border-top: 5px solid #2e7d32; }
        .recovery-header { text-align: center; margin-bottom: 30px; }
        .recovery-header h2 { color: #2e7d32; font-size: 24px; margin-bottom: 10px; }
        .status-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin-bottom: 20px; font-size: 14px; text-align: center; }
        .status-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px; margin-bottom: 20px; font-size: 14px; text-align: center; }
        .input-group { margin-bottom: 25px; }
        .input-group label { display: block; margin-bottom: 8px; color: #333; font-size: 14px; font-weight: 500; }
        .input-group input { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; }
        .input-group input:focus { outline: none; border-color: #4caf50; }
        .btn-reset { width: 100%; padding: 12px; background-color: #4caf50; color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: bold; cursor: pointer; }
        .btn-reset:hover { background-color: #388e3c; }
    </style>
</head>
<body>
    <div class="recovery-container">
        <div class="recovery-header">
            <h2>Create New Password</h2>
        </div>

        <?php echo $message; ?>

        <?php if($valid_token): ?>
        <form action="reset_password.php" method="POST">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            
            <div class="input-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
            </div>
            <button type="submit" class="btn-reset">Update Password</button>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>