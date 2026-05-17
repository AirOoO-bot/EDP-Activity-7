<?php
require_once 'includes/json_store.php';

$store = new JsonStore();
$subjects = $store->getSubjects();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Data Setup</title>
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="login-page">
<div class="login-container setup-container">
    <h2>Tutoroo Data Setup</h2>
    <p>JSON data files are ready in the <code>data/</code> folder.</p>
    <p><strong><?php echo count($subjects); ?></strong> subjects loaded:</p>
    <ul>
        <?php foreach ($subjects as $sub): ?>
            <li><?php echo htmlspecialchars($sub['subject_code'] . ' — ' . $sub['subject_name']); ?></li>
        <?php endforeach; ?>
    </ul>
    <p class="login-footer"><a href="Login.php">Go to login</a></p>
</div>
</body>
</html>
