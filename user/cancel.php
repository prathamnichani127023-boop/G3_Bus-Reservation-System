<?php
require __DIR__ . '/../config/config.php';
require_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('history.php');
csrf_check();
$bid = (int)($_POST['booking_id'] ?? 0);
$st = $pdo->prepare("SELECT k.id FROM bookings k JOIN schedules s ON s.id = k.schedule_id
    WHERE k.id = ? AND k.user_id = ? AND k.status IN ('Confirmed','Pending')
      AND TIMESTAMP(s.travel_date, s.departure_time) > NOW()");
$st->execute([$bid, $_SESSION['user_id']]);
if ($st->fetch()) {
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE bookings SET status = 'Cancelled', cancelled_at = NOW() WHERE id = ?")->execute([$bid]);
    $pdo->prepare("UPDATE payments SET status = 'Refunded' WHERE booking_id = ?")->execute([$bid]);
    $pdo->commit();
    flash('success', 'Booking cancelled. Your seats are released and the amount will be refunded (simulated).');
} else {
    flash('error', 'This booking cannot be cancelled.');
}
redirect('history.php');
