<?php
require_once 'config.php';
requireRole('student');

$db = Database::getInstance()->getConnection();

$instruments = $db->query("SELECT instrument_id, instrument_name FROM instruments ORDER BY instrument_name")->fetchAll();

$filterInstrument = $_GET['instrument'] ?? '';

$sql = "SELECT ins.instructor_id, u.full_name, ins.bio, ins.experience_years, ins.hourly_rate,
               GROUP_CONCAT(i.instrument_name SEPARATOR ', ') AS instruments,
               GROUP_CONCAT(i.instrument_id) AS instrument_ids
        FROM instructors ins
        JOIN users u ON ins.user_id = u.user_id
        JOIN instructor_instruments ii ON ins.instructor_id = ii.instructor_id
        JOIN instruments i ON ii.instrument_id = i.instrument_id";

$params = [];
if ($filterInstrument !== '') {
    $sql .= " WHERE ins.instructor_id IN (
                SELECT instructor_id FROM instructor_instruments WHERE instrument_id = :fid
              )";
    $params['fid'] = $filterInstrument;
}
$sql .= " GROUP BY ins.instructor_id ORDER BY u.full_name";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$instructors = $stmt->fetchAll();

$bookingMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $instructorId = (int) $_POST['instructor_id'];
    $instrumentId = (int) $_POST['instrument_id'];
    $sessionDate = $_POST['session_date'] ?? '';

    if ($sessionDate === '') {
        $bookingMessage = 'Please choose a date and time for the session.';
    } else {
        $studentStmt = $db->prepare("SELECT student_id FROM students WHERE user_id = :uid");
        $studentStmt->execute(['uid' => $_SESSION['user_id']]);
        $studentId = $studentStmt->fetchColumn();

        if ($studentId) {
            $student = new Student($_SESSION['full_name'], '');
            $booking = $student->bookSession((int) $studentId, $instructorId, $instrumentId, $sessionDate);
            $bookingMessage = $booking->getBookingId()
                ? 'Session booked! Check your dashboard for the status.'
                : 'Booking failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find an Instructor — Muziki Connect</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { align-items: flex-start; }
        .auth-card { max-width: 700px; margin-top: 40px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; }
        .logout, .nav-link { color: rgba(245,241,232,0.5); font-size: 0.85rem; text-decoration: none; margin-left: 12px; }
        select { width: 100%; padding: 11px 13px; background: rgba(245,241,232,0.05); border: 1px solid var(--border); border-radius: 3px; color: var(--parchment); font-family: 'Inter', sans-serif; font-size: 0.95rem; margin-top: 6px; }
        .instructor-card { background: rgba(245,241,232,0.04); border: 1px solid var(--border); border-radius: 3px; padding: 16px; margin-top: 14px; }
        .instructor-card h3 { font-family: 'Fraunces', serif; margin: 0 0 4px; font-size: 1.15rem; color: var(--parchment); }
        .instructor-card .meta { font-size: 0.82rem; color: rgba(245,241,232,0.6); margin-bottom: 8px; }
        .instructor-card .rate { color: var(--brass-soft); font-weight: 600; }
        .book-form { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; align-items: center; }
        .book-form select, .book-form input { width: auto; flex: 1; min-width: 140px; margin-top: 0; }
        .book-form button { width: auto; margin-top: 0; padding: 10px 18px; font-size: 0.85rem; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="top-bar">
            <p class="brand">Muziki Connect</p>
            <div><a href="student_dashboard.php" class="nav-link">Dashboard</a><a href="logout.php" class="logout">Log out</a></div>
        </div>
        <h1>Find an instructor</h1>
        <p class="subtitle">Browse instructors and book a session directly.</p>

        <?php if ($bookingMessage): ?>
            <div class="alert alert-success"><?= htmlspecialchars($bookingMessage) ?></div>
        <?php endif; ?>

        <form method="GET">
            <label for="instrument">Filter by instrument</label>
            <select name="instrument" id="instrument" onchange="this.form.submit()">
                <option value="">All instruments</option>
                <?php foreach ($instruments as $i): ?>
                <option value="<?= $i['instrument_id'] ?>" <?= $filterInstrument == $i['instrument_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($i['instrument_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if (empty($instructors)): ?>
            <p style="color: rgba(245,241,232,0.6); margin-top:16px;">No instructors found for this instrument yet.</p>
        <?php else: ?>
            <?php foreach ($instructors as $inst): ?>
            <div class="instructor-card">
                <h3><?= htmlspecialchars($inst['full_name']) ?></h3>
                <div class="meta">
                    Teaches: <?= htmlspecialchars($inst['instruments']) ?> ·
                    <?= (int) $inst['experience_years'] ?> yrs experience ·
                    <span class="rate">TZS <?= number_format((float) $inst['hourly_rate']) ?>/hr</span>
                </div>
                <?php if ($inst['bio']): ?><p style="font-size:0.85rem; color: rgba(245,241,232,0.7);"><?= htmlspecialchars($inst['bio']) ?></p><?php endif; ?>

                <form method="POST" class="book-form">
                    <input type="hidden" name="instructor_id" value="<?= $inst['instructor_id'] ?>">
                    <select name="instrument_id" required>
                        <?php
                        $ids = explode(',', $inst['instrument_ids']);
                        $names = explode(', ', $inst['instruments']);
                        foreach ($ids as $idx => $iid): ?>
                            <option value="<?= $iid ?>"><?= htmlspecialchars($names[$idx] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="datetime-local" name="session_date" required>
                    <button type="submit">Book session</button>
                </form>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>
