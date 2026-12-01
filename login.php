<?php

declare(strict_types=1);

session_start();
require __DIR__ . '/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: admin_dashboard.php');
            } else {
                header('Location: user_dashboard.php');
            }
            exit;
        }

        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in — Booking System</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <header class="site-header">
        <div class="container nav-wrapper">
            <a href="index.php" class="brand">Booking<span>System</span></a>
            <nav class="nav-links">
                <a href="login.php" class="btn btn-primary active">Login</a>
                <a href="register.php">Register</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="auth-wrapper">
            <h1>Welcome back</h1>
            <p class="subtitle">Log in to continue to your dashboard.</p>

            <?php if ($error !== ''): ?>
                <div class="alert error"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Your password" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Log in</button>
            </form>

            <p class="auth-footer">Don't have an account? <a href="register.php">Register</a></p>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            &copy; <?= date('Y') ?> Booking System
        </div>
    </footer>
</body>
</html>