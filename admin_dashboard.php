<?php
require_once 'config.php';
requireRole('admin');

$db = Database::getInstance()->getConnection();

$totalStudents = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$totalInstructors = $db->query("SELECT COUNT(*) FROM users WHERE role = 'instructor'")->fetchColumn();
$totalBookings = $db->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$totalRevenue = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();

$users = $db->query(
    "SELECT full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 20"
)->fetchAll();

$bookings = $db->query(
    "SELECT s_u.full_name AS student_name, i_u.full_name AS instructor_name,
            inst.instrument_name, b.session_date, b.status
     FROM bookings b
     JOIN students s ON b.student_id = s.student_id
     JOIN users s_u ON s.user_id = s_u.user_id
     JOIN instructors ins ON b.instructor_id = ins.instructor_id
     JOIN users i_u ON ins.user_id = i_u.user_id
     JOIN instruments inst ON b.instrument_id = inst.instrument_id
     ORDER BY b.created_at DESC LIMIT 20"
)->fetchAll();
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
        .auth-card { max-width: 760px; margin-top: 40px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; }
        .logout { color: rgba(245,241,232,0.5); font-size: 0.85rem; text-decoration: none; }
        .stats { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }
        .stat { background: rgba(245,241,232,0.04); border: 1px solid var(--border); border-radius: 3px; padding: 16px; }
        .stat .label { font-size: 0.78rem; color: rgba(245,241,232,0.55); }
        .stat .value { font-family: 'Fraunces', serif; font-size: 1.7rem; color: var(--brass-soft); margin-top: 4px; }
        h2.section { font-family: 'Fraunces', serif; font-size: 1.15rem; margin: 32px 0 4px; color: var(--parchment); }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { text-align: left; padding: 9px 8px; border-bottom: 1px solid var(--border); font-size: 0.82rem; }
        th { color: var(--brass-soft); font-weight: 500; }
        .role-tag { padding: 2px 8px; border-radius: 10px; font-size: 0.7rem; background: rgba(245,241,232,0.08); }
        .status-pill { padding: 3px 10px; border-radius: 12px; font-size: 0.72rem; display: inline-block; }
        .status-confirmed { background: rgba(62,98,89,0.25); color: #A9CBC1; }
        .status-pending { background: rgba(201,162,39,0.2); color: var(--brass-soft); }
        .status-completed { background: rgba(62,98,89,0.4); color: #cfe6de; }
        .status-cancelled { background: rgba(196,72,60,0.2); color: #E8A79E; }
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

        <h2 class="section">Recent users</h2>
        <?php if (empty($users)): ?>
            <p style="color: rgba(245,241,232,0.5); font-size:0.85rem;">No users registered yet.</p>
        <?php else: ?>
        <table>
            <tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?= htmlspecialchars($u['full_name']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="role-tag"><?= htmlspecialchars($u['role']) ?></span></td>
                <td><?= htmlspecialchars(date('d M Y', strtotime($u['created_at']))) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>

        <h2 class="section">Recent bookings</h2>
        <?php if (empty($bookings)): ?>
            <p style="color: rgba(245,241,232,0.5); font-size:0.85rem;">No bookings yet.</p>
        <?php else: ?>
        <table>
            <tr><th>Student</th><th>Instructor</th><th>Instrument</th><th>Date</th><th>Status</th></tr>
            <?php foreach ($bookings as $b): ?>
            <tr>
                <td><?= htmlspecialchars($b['student_name']) ?></td>
                <td><?= htmlspecialchars($b['instructor_name']) ?></td>
                <td><?= htmlspecialchars($b['instrument_name']) ?></td>
                <td><?= htmlspecialchars($b['session_date']) ?></td>
                <td><span class="status-pill status-<?= htmlspecialchars($b['status']) ?>"><?= htmlspecialchars($b['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>
</body>
</html>
