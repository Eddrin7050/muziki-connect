<?php
require_once 'config.php';

$errors = [];
$success = false;
$instrumentsList = Database::getInstance()->getConnection()
    ->query("SELECT instrument_id, instrument_name FROM instruments ORDER BY instrument_name")
    ->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'student';
    $bio = trim($_POST['bio'] ?? '');
    $experienceYears = (int) ($_POST['experience_years'] ?? 0);
    $hourlyRate = (float) ($_POST['hourly_rate'] ?? 0);
    $instrumentIds = $_POST['instruments'] ?? [];

    // --- Validation ---
    if ($fullName === '') $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (strlen($phone) < 9) $errors[] = 'A valid phone number is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if (!in_array($role, ['student', 'instructor'], true)) $errors[] = 'Invalid role selected.';
    if ($role === 'instructor' && empty($instrumentIds)) $errors[] = 'Select at least one instrument you teach.';

    if (empty($errors)) {
        try {
            $db = Database::getInstance()->getConnection();

            // Check for duplicate email
            $check = $db->prepare("SELECT user_id FROM users WHERE email = :email");
            $check->execute(['email' => $email]);
            if ($check->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                if ($role === 'instructor') {
                    $user = new Instructor($fullName, $email, $bio, $experienceYears, $hourlyRate);
                } else {
                    $user = new Student($fullName, $email);
                }

                $registered = ($role === 'instructor')
                    ? $user->register($phone, $password, $instrumentIds)
                    : $user->register($phone, $password);

                if ($registered) {
                    $success = true;
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        } catch (Exception $e) {
            $errors[] = 'A system error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — Muziki Connect</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-card">
        <p class="brand">Muziki Connect</p>
        <div class="soundwave">
            <span></span><span></span><span></span><span></span>
            <span></span><span></span><span></span><span></span>
        </div>
        <h1>Create your account</h1>
        <p class="subtitle">Join as a student to book lessons, or as an instructor to teach.</p>

        <?php if ($success): ?>
            <div class="alert alert-success">Account created successfully. <a href="login.php" style="color:#A9CBC1;">Log in now</a>.</div>
        <?php else: ?>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>

            <form method="POST" action="register.php" id="registerForm">
                <label>I am registering as</label>
                <div class="role-toggle">
                    <input type="radio" name="role" id="role_student" value="student" checked onclick="toggleInstructorFields()">
                    <label for="role_student" class="active" id="label_student">Student</label>
                    <input type="radio" name="role" id="role_instructor" value="instructor" onclick="toggleInstructorFields()">
                    <label for="role_instructor" id="label_instructor">Instructor</label>
                </div>

                <label for="full_name">Full name</label>
                <input type="text" name="full_name" id="full_name" placeholder="e.g. Amina Juma" required>

                <label for="email">Email address</label>
                <input type="email" name="email" id="email" placeholder="you@example.com" required>

                <label for="phone">Phone number</label>
                <input type="text" name="phone" id="phone" placeholder="e.g. 0712345678" required>

                <label for="password">Password</label>
                <input type="password" name="password" id="password" placeholder="At least 6 characters" required>

                <div id="instructorFields" style="display:none;">
                    <label for="bio">Short bio</label>
                    <input type="text" name="bio" id="bio" placeholder="Instruments you teach, style, background">

                    <label for="experience_years">Years of experience</label>
                    <input type="number" name="experience_years" id="experience_years" min="0" placeholder="e.g. 3">

                    <label for="hourly_rate">Hourly rate (TZS)</label>
                    <input type="number" name="hourly_rate" id="hourly_rate" min="0" placeholder="e.g. 15000">

                    <label>Instruments you teach</label>
                    <div style="display:flex; flex-wrap:wrap; gap:8px; margin-top:4px;">
                        <?php foreach ($instrumentsList as $instrument): ?>
                        <label style="display:flex; align-items:center; gap:6px; border:1px solid var(--border); border-radius:3px; padding:8px 12px; font-size:0.85rem; cursor:pointer; margin:0;">
                            <input type="checkbox" name="instruments[]" value="<?= $instrument['instrument_id'] ?>" style="width:auto;">
                            <?= htmlspecialchars($instrument['instrument_name']) ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button type="submit">Create account</button>
            </form>

            <p class="switch-link">Already have an account? <a href="login.php">Log in</a></p>
        <?php endif; ?>
    </div>

    <script>
        function toggleInstructorFields() {
            const isInstructor = document.getElementById('role_instructor').checked;
            document.getElementById('instructorFields').style.display = isInstructor ? 'block' : 'none';
            document.getElementById('label_student').classList.toggle('active', !isInstructor);
            document.getElementById('label_instructor').classList.toggle('active', isInstructor);
        }
    </script>
</body>
</html>
