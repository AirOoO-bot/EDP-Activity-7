<?php
require_once 'db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $database = new Database();
    $db = $database->getConnection();

    $email = $db->real_escape_string($_POST['email']);


    $sql = "SELECT user_id FROM users WHERE email = '$email'";
    $result = $db->query($sql);

    if ($result && $result->num_rows == 1) {
        // Generate a random 32-character token
        $token = bin2hex(random_bytes(16));
        
        // Save the token to the database for this user cuh
        $update_sql = "UPDATE users SET recovery_token = '$token' WHERE email = '$email'";
        if($db->query($update_sql)) {
            // SIMULATING AN EMAIL: Display the link right on the screen
            $reset_link = "reset_password.php?token=" . $token;
            $message = "<div class='status-success'>
                            Recovery email sent! <br><br>
                            <strong><a href='$reset_link' style='color:#2e7d32; text-decoration:underline;'>[Click here to simulate opening the email link]</a></strong>
                        </div>";
        }
    } else {
        // Standard security: Don't tell the user if the email doesn't exist, just show a generic message. :)
        $message = "<div class='status-success'>
                        If that email exists in our system, a recovery link has been sent.
                    </div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Recovery</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #e8f5e9; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .recovery-container { background-color: #ffffff; width: 100%; max-width: 400px; padding: 40px; border-radius: 10px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1); border-top: 5px solid #2e7d32; }
        .recovery-header { text-align: center; margin-bottom: 30px; }
        .recovery-header h2 { color: #2e7d32; font-size: 24px; margin-bottom: 10px; }
        .recovery-header p { color: #666; font-size: 14px; line-height: 1.5; }
        .status-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin-bottom: 20px; font-size: 14px; text-align: center; }
        .input-group { margin-bottom: 25px; }
        .input-group label { display: block; margin-bottom: 8px; color: #333; font-size: 14px; font-weight: 500; }
        .input-group input { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; }
        .input-group input:focus { outline: none; border-color: #4caf50; }
        .btn-reset { width: 100%; padding: 12px; background-color: #4caf50; color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: bold; cursor: pointer; margin-bottom: 20px; }
        .btn-reset:hover { background-color: #388e3c; }
        .back-to-login { text-align: center; font-size: 14px; }
        .back-to-login a { color: #2e7d32; text-decoration: none; font-weight: 500; }
    </style>
</head>
<body>
    <div class="recovery-container">
        <div class="recovery-header">
            <h2>Password Recovery</h2>
            <p>Enter your account email address, and we will send you a reset link.</p>
        </div>

        <?php echo $message; ?>

        <form action="password_recovery.php" method="POST">
            <div class="input-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
            </div>
            <button type="submit" class="btn-reset">Send Reset Link</button>
        </form>

        <div class="back-to-login">
            <p><a href="login.php">&larr; Back to Login</a></p>
        </div>
    </div>
</body>
</html>