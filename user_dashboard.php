<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="form-container" style="width: 400px;">
        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
        <p>Role: <strong>User</strong></p>
        <p>This is your dashboard where upcoming bookings will appear.</p>
        <a href="logout.php" class="btn" style="text-align:center; display:block;">Logout</a>
    </div>
</body>
</html>