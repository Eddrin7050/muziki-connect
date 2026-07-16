<?php
require_once 'config.php';
requireRole('student');

$db = Database::getInstance()->getConnection();

// Fetch this student's bookings
$stmt = $db->prepare(
    "SELECT b.booking_id, u.full_name AS instructor_name, i.instrument_name, b.session_date, b.status
     FROM bookings b
     JOIN students s ON b.student_id = s.student_id
     JOIN instructors ins ON b.instructor_id = ins.instructor_id
     JOIN users u ON ins.user_id = u.user_id
     JOIN instruments i ON b.instrument_id = i.instrument_id
     WHERE s.user_id = :uid
     ORDER BY b.session_date DESC"
);
$stmt->execute(['uid' => $_SESSION['user_id']]);
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard — Muziki Connect</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { align-items: flex-start; }
        .auth-card { max-width: 700px; margin-top: 40px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid var(--border); font-size: 0.88rem; }
        th { color: var(--brass-soft); font-weight: 500; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; }
        .logout { color: rgba(245,241,232,0.5); font-size: 0.85rem; text-decoration: none; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="top-bar">
            <p class="brand">Muziki Connect</p>
            <div><a href="browse_instructors.php" class="logout" style="margin-right:12px;">Find an instructor</a><a href="logout.php" class="logout">Log out</a></div>
        </div>
        <h1>Hi, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
        <p class="subtitle">Your booked lessons</p>

        <?php if (empty($bookings)): ?>
            <p style="color: rgba(245,241,232,0.6);">You have no bookings yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Instructor</th><th>Instrument</th><th>Date</th><th>Status</th></tr>
                <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['instructor_name']) ?></td>
                    <td><?= htmlspecialchars($b['instrument_name']) ?></td>
                    <td><?= htmlspecialchars($b['session_date']) ?></td>
                    <td><?= htmlspecialchars($b['status']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
