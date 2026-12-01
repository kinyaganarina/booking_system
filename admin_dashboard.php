<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container" style="width: 400px;">
        <h2>Admin Dashboard</h2>
        <p>Welcome back, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>!</p>
        <p>You have administrative access to manage system events.</p>
        <a href="logout.php" class="btn" style="text-align:center; display:block;">Logout</a>
    </div>
</body>
</html>