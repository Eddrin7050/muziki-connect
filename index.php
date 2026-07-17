<?php
require_once 'config.php';

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    $redirect = match ($_SESSION['role']) {
        'admin' => 'admin_dashboard.php',
        'instructor' => 'instructor_dashboard.php',
        'student' => 'student_dashboard.php',
        default => 'login.php',
    };
} else {
    $redirect = 'login.php';
}

header("Location: $redirect");
exit;
