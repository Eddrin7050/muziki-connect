<?php
require_once 'config.php';
requireRole('admin');

$db = Database::getInstance()->getConnection();

$totalStudents = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalInstructors = $db->query("SELECT COUNT(*) FROM users WHERE role = 'instructor'")->fetchColumn();
$totalBookings = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$totalRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Muziki Connect</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { align-items: flex-start; }
        .auth-card { max-width: 700px; margin-top: 40px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; }
        .logout { color: rgba(245,241,232,0.5); font-size: 0.85rem; text-decoration: none; }
        .stats { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }
        .stat { background: rgba(245,241,232,0.04); border: 1px solid var(--border); border-radius: 3px; padding: 16px; }
        .stat .label { font-size: 0.78rem; color: rgba(245,241,232,0.55); }
        .stat .value { font-family: 'Fraunces', serif; font-size: 1.7rem; color: var(--brass-soft); margin-top: 4px; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="top-bar">
            <p class="brand">Muziki Connect</p>
            <a href="logout.php" class="logout">Log out</a>
        </div>
        <h1>Admin overview</h1>
        <p class="subtitle">Platform-wide summary</p>

        <div class="stats">
            <div class="stat"><div class="label">Students</div><div class="value"><?= (int)$totalStudents ?></div></div>
            <div class="stat"><div class="label">Instructors</div><div class="value"><?= (int)$totalInstructors ?></div></div>
            <div class="stat"><div class="label">Bookings</div><div class="value"><?= (int)$totalBookings ?></div></div>
            <div class="stat"><div class="label">Revenue (TZS)</div><div class="value"><?= number_format((float)$totalRevenue, 0) ?></div></div>
        </div>
    </div>
</body>
</html>
