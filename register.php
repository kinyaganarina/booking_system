<?php

declare(strict_types=1);

require __DIR__ . '/db.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $email === '' || $password === '') {
        $message = 'All fields are required.';
        $messageType = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'error';
    } elseif (strlen($password) < 8) {
        $message = 'Password must be at least 8 characters.';
        $messageType = 'error';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($check->fetch()) {
            $message = 'An account with this email already exists.';
            $messageType = 'error';
        } else {
            try {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$username, $email, $hashed_password, 'user']);

                $message = 'Registration successful! You can now <a href="login.php">log in</a>.';
                $messageType = 'success';
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1062) {
                    $message = 'An account with this email already exists.';
                } else {
                    error_log('Registration failed: ' . $e->getMessage());
                    $message = 'Something went wrong. Please try again.';
                }
                $messageType = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Booking System</title>
    <link rel="stylesheet" href="register.css">
</head>
<body>
    <header class="site-header">
        <div class="container nav-wrapper">
            <a href="index.php" class="brand">Booking<span>System</span></a>
            <nav class="nav-links">
                <a href="login.php">Login</a>
                <a href="register.php" class="btn btn-primary active">Register</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="auth-wrapper">
            <h1>Create account</h1>
            <p class="subtitle">Sign up to book events.</p>

            <?php if ($message !== ''): ?>
                <div class="alert <?= $messageType === 'error' ? 'error' : 'success' ?>">
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="jane_doe" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" required autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="At least 8 characters" required autocomplete="new-password" minlength="8">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Create account</button>
            </form>

            <p class="auth-footer">Already have an account? <a href="login.php">Log in</a></p>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            &copy; <?= date('Y') ?> Booking System
        </div>
    </footer>
</body>
</html>