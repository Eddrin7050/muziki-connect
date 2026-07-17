<?php
require_once 'config.php';
requireRole('instructor');

$db = Database::getInstance()->getConnection();

// Handle status updates (confirm / decline / mark completed).
// Ownership is verified via the instructors -> users join so an
// instructor can only ever change their own bookings.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['new_status'])) {
    $allowed = ['confirmed', 'cancelled', 'completed'];
    $newStatus = $_POST['new_status'];
    $bookingId = (int) $_POST['booking_id'];

    if (in_array($newStatus, $allowed, true)) {
        $ownerCheck = $db->prepare(
            "SELECT b.booking_id FROM bookings b
             JOIN instructors ins ON b.instructor_id = ins.instructor_id
             WHERE b.booking_id = :bid AND ins.user_id = :uid"
        );
        $ownerCheck->execute(['bid' => $bookingId, 'uid' => $_SESSION['user_id']]);

        if ($ownerCheck->fetch()) {
            $update = $db->prepare("UPDATE bookings SET status = :status WHERE booking_id = :bid");
            $update->execute(['status' => $newStatus, 'bid' => $bookingId]);
        }
    }
    header('Location: instructor_dashboard.php');
    exit;
}

$stmt = $db->prepare(
    "SELECT b.booking_id, u.full_name AS student_name, i.instrument_name, b.session_date, b.status
     FROM bookings b
     JOIN instructors ins ON b.instructor_id = ins.instructor_id
     JOIN students s ON b.student_id = s.student_id
     JOIN users u ON s.user_id = u.user_id
     JOIN instruments i ON b.instrument_id = i.instrument_id
     WHERE ins.user_id = :uid
     ORDER BY b.session_date DESC"
);
$stmt->execute(['uid' => $_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

$totalStmt = $db->prepare(
    "SELECT COALESCE(SUM(p.amount), 0) AS total
     FROM payments p
     JOIN bookings b ON p.booking_id = b.booking_id
     JOIN instructors ins ON b.instructor_id = ins.instructor_id
     WHERE ins.user_id = :uid AND b.status = 'completed'"
);
$totalStmt->execute(['uid' => $_SESSION['user_id']]);
$totalEarnings = $totalStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instructor Dashboard — Muziki Connect</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { align-items: flex-start; }
        .auth-card { max-width: 700px; margin-top: 40px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid var(--border); font-size: 0.88rem; }
        th { color: var(--brass-soft); font-weight: 500; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; }
        .logout { color: rgba(245,241,232,0.5); font-size: 0.85rem; text-decoration: none; }
        .earnings { background: rgba(201,162,39,0.1); border: 1px solid rgba(201,162,39,0.3); border-radius: 3px; padding: 14px 16px; margin-top: 16px; }
        .earnings .amount { font-family: 'Fraunces', serif; font-size: 1.6rem; color: var(--brass-soft); }
        .status-pill { padding: 3px 10px; border-radius: 12px; font-size: 0.75rem; display: inline-block; }
        .status-confirmed { background: rgba(62,98,89,0.25); color: #A9CBC1; }
        .status-pending { background: rgba(201,162,39,0.2); color: var(--brass-soft); }
        .status-completed { background: rgba(62,98,89,0.4); color: #cfe6de; }
        .status-cancelled { background: rgba(196,72,60,0.2); color: #E8A79E; }
        .action-btn { display: inline-block; padding: 5px 10px; border-radius: 3px; font-size: 0.75rem; border: 1px solid var(--border); background: transparent; color: var(--parchment); cursor: pointer; margin-right: 4px; font-family: 'Inter', sans-serif; }
        .action-btn.confirm { border-color: rgba(62,98,89,0.6); color: #A9CBC1; }
        .action-btn.decline { border-color: rgba(196,72,60,0.5); color: #E8A79E; }
        .action-btn.complete { border-color: rgba(201,162,39,0.5); color: var(--brass-soft); }
        .action-form { display: inline; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="top-bar">
            <p class="brand">Muziki Connect</p>
            <a href="logout.php" class="logout">Log out</a>
        </div>
        <h1>Hi, <?= htmlspecialchars($_SESSION['full_name']) ?></h1>
        <p class="subtitle">Your teaching sessions</p>

        <div class="earnings">
            <div style="font-size:0.82rem; color: rgba(245,241,232,0.6);">Total earnings (completed sessions)</div>
            <div class="amount">TZS <?= number_format((float) $totalEarnings, 0) ?></div>
        </div>

        <?php if (empty($bookings)): ?>
            <p style="color: rgba(245,241,232,0.6); margin-top:16px;">No bookings yet.</p>
        <?php else: ?>
            <table>
                <tr><th>Student</th><th>Instrument</th><th>Date</th><th>Status</th><th>Actions</th></tr>
                <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['student_name']) ?></td>
                    <td><?= htmlspecialchars($b['instrument_name']) ?></td>
                    <td><?= htmlspecialchars($b['session_date']) ?></td>
                    <td><span class="status-pill status-<?= htmlspecialchars($b['status']) ?>"><?= htmlspecialchars($b['status']) ?></span></td>
                    <td>
                        <?php if ($b['status'] === 'pending'): ?>
                            <form class="action-form" method="POST">
                                <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                                <input type="hidden" name="new_status" value="confirmed">
                                <button type="submit" class="action-btn confirm">Confirm</button>
                            </form>
                            <form class="action-form" method="POST">
                                <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                                <input type="hidden" name="new_status" value="cancelled">
                                <button type="submit" class="action-btn decline">Decline</button>
                            </form>
                        <?php elseif ($b['status'] === 'confirmed'): ?>
                            <form class="action-form" method="POST">
                                <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                                <input type="hidden" name="new_status" value="completed">
                                <button type="submit" class="action-btn complete">Mark completed</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>
