<?php
require_once 'config.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = 'Please enter both email and password.';
    } else {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT user_id, full_name, password_hash, role FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $userRow = $stmt->fetch();

        if ($userRow && password_verify($password, $userRow['password_hash'])) {
            // Regenerate session ID on login to prevent session fixation
            session_regenerate_id(true);

            $_SESSION['user_id'] = $userRow['user_id'];
            $_SESSION['full_name'] = $userRow['full_name'];
            $_SESSION['role'] = $userRow['role'];

            // Redirect based on role
            $redirect = match ($userRow['role']) {
                'admin' => 'admin_dashboard.php',
                'instructor' => 'instructor_dashboard.php',
                'student' => 'student_dashboard.php',
                default => 'login.php',
            };
            header("Location: $redirect");
            exit;
        } else {
            $errors[] = 'Incorrect email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In — Muziki Connect</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-card">
        <p class="brand">Muziki Connect</p>
        <div class="soundwave">
            <span></span><span></span><span></span><span></span>
            <span></span><span></span><span></span><span></span>
        </div>
        <h1>Welcome back</h1>
        <p class="subtitle">Log in to book a session or manage your lessons.</p>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endforeach; ?>

        <form method="POST" action="login.php">
            <label for="email">Email address</label>
            <input type="email" name="email" id="email" placeholder="you@example.com" required>

            <label for="password">Password</label>
            <input type="password" name="password" id="password" placeholder="Your password" required>

            <button type="submit">Log in</button>
        </form>

        <p class="switch-link">Don't have an account? <a href="register.php">Create one</a></p>
    </div>
</body>
</html>
