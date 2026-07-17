<?php
require_once 'config.php';
requireRole('student');

$db = Database::getInstance()->getConnection();
$bookingId = (int) ($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);

// Verify this booking belongs to the logged-in student and isn't already paid
$stmt = $db->prepare(
    "SELECT b.booking_id, b.status, u.full_name AS instructor_name, i.instrument_name,
            b.session_date, ins.hourly_rate,
            (SELECT payment_id FROM payments WHERE booking_id = b.booking_id) AS existing_payment
     FROM bookings b
     JOIN students s ON b.student_id = s.student_id
     JOIN instructors ins ON b.instructor_id = ins.instructor_id
     JOIN users u ON ins.user_id = u.user_id
     JOIN instruments i ON b.instrument_id = i.instrument_id
     WHERE b.booking_id = :bid AND s.user_id = :uid"
);
$stmt->execute(['bid' => $bookingId, 'uid' => $_SESSION['user_id']]);
$booking = $stmt->fetch();

$message = '';
$done = false;

if ($booking && $booking['existing_payment']) {
    $message = 'This session has already been paid for.';
    $done = true;
}

if ($booking && !$booking['existing_payment'] && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['payment_method'] ?? 'mobile_money';

    // Polymorphic dispatch: each payment method implements processPayment() differently
    $methodObj = match ($method) {
        'card' => new CardPayment(),
        'cash' => new CashPayment(),
        default => new MobileMoneyPayment(),
    };

    $payment = new Payment();
    $success = $payment->recordPayment($bookingId, (float) $booking['hourly_rate'], $method, $methodObj);

    $message = $success
        ? 'Payment recorded successfully. Thank you!'
        : 'Payment could not be processed. Please try again.';
    $done = $success;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay for Session — Muziki Connect</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .role-toggle label { flex: 1; }
        .summary-row { display: flex; justify-content: space-between; font-size: 0.9rem; padding: 8px 0; border-bottom: 1px solid var(--border); }
        .summary-row.total { font-weight: 600; color: var(--brass-soft); font-size: 1.05rem; border-bottom: none; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="auth-card">
        <p class="brand">Muziki Connect</p>
        <div class="soundwave"><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div>

        <?php if (!$booking): ?>
            <h1>Booking not found</h1>
            <p class="subtitle">This session doesn't exist or doesn't belong to your account.</p>
            <p class="switch-link"><a href="student_dashboard.php">Back to dashboard</a></p>

        <?php elseif ($done): ?>
            <h1>Payment complete</h1>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <p class="switch-link"><a href="student_dashboard.php">Back to dashboard</a></p>

        <?php else: ?>
            <h1>Pay for your session</h1>
            <p class="subtitle">Review the details below and choose how you'd like to pay.</p>

            <div style="margin: 16px 0;">
                <div class="summary-row"><span>Instructor</span><span><?= htmlspecialchars($booking['instructor_name']) ?></span></div>
                <div class="summary-row"><span>Instrument</span><span><?= htmlspecialchars($booking['instrument_name']) ?></span></div>
                <div class="summary-row"><span>Date</span><span><?= htmlspecialchars($booking['session_date']) ?></span></div>
                <div class="summary-row total"><span>Amount due</span><span>TZS <?= number_format((float) $booking['hourly_rate']) ?></span></div>
            </div>

            <?php if ($message): ?><div class="alert alert-error"><?= htmlspecialchars($message) ?></div><?php endif; ?>

            <form method="POST">
                <input type="hidden" name="booking_id" value="<?= $booking['booking_id'] ?>">
                <label>Payment method</label>
                <div class="role-toggle">
                    <input type="radio" name="payment_method" id="pm_mm" value="mobile_money" checked>
                    <label for="pm_mm">Mobile Money</label>
                    <input type="radio" name="payment_method" id="pm_card" value="card">
                    <label for="pm_card">Card</label>
                    <input type="radio" name="payment_method" id="pm_cash" value="cash">
                    <label for="pm_cash">Cash</label>
                </div>
                <button type="submit">Pay now</button>
            </form>
            <p class="switch-link"><a href="student_dashboard.php">Cancel</a></p>
        <?php endif; ?>
    </div>
</body>
</html>
