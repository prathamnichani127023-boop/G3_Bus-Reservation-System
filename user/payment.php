<?php
require __DIR__ . '/../config/config.php';
require_user();
$bid = (int)($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);
$st = $pdo->prepare("SELECT k.*, s.travel_date, s.departure_time, r.source, r.destination,
        TIMESTAMPDIFF(SECOND, NOW(), k.booked_at + INTERVAL " . HOLD_MINUTES . " MINUTE) AS secs_left
    FROM bookings k JOIN schedules s ON s.id = k.schedule_id JOIN routes r ON r.id = s.route_id
    WHERE k.id = ? AND k.user_id = ?");
$st->execute([$bid, $_SESSION['user_id']]);
$b = $st->fetch();
if (!$b) { flash('error', 'Booking not found.'); redirect('history.php'); }
if ($b['status'] === 'Confirmed') redirect("ticket.php?id=$bid");
if ($b['status'] === 'Cancelled' || $b['secs_left'] <= 0) {
    flash('error', 'This booking has expired. Please book again.'); redirect('search.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $method = $_POST['method'] ?? '';
    if (!in_array($method, ['Card', 'UPI', 'NetBanking'], true)) {
        flash('error', 'Choose a payment method.');
    } else {
        // DEMO payment: always succeeds. No card/UPI details are stored or sent anywhere.
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO payments (booking_id,amount,method,transaction_id) VALUES (?,?,?,?)')
            ->execute([$bid, $b['total_amount'], $method, 'TXN' . strtoupper(bin2hex(random_bytes(6)))]);
        $pdo->prepare("UPDATE bookings SET status = 'Confirmed' WHERE id = ?")->execute([$bid]);
        $pdo->commit();
        flash('success', 'Payment successful! Your ticket is confirmed.');
        redirect("ticket.php?id=$bid");
    }
}
$pageTitle = 'Payment';
include __DIR__ . '/../includes/layouts/header.php';
?>
<div class="card login-box" style="max-width:520px">
  <h2>Payment <span class="badge ac">DEMO</span></h2>
  <p><?= e($b['source']) ?> → <?= e($b['destination']) ?> &middot; <?= e(fmt_date($b['travel_date'])) ?><br>
     PNR <strong><?= e($b['pnr']) ?></strong> &middot; <?= (int)$b['total_seats'] ?> seat(s)</p>
  <p style="font-size:1.4rem"><strong><?= money($b['total_amount']) ?></strong></p>
  <p class="muted-t">Seats held for <span id="t"></span>. This is a simulated payment &mdash; no real money is charged.</p>
  <form method="post"><?= csrf_field() ?>
    <input type="hidden" name="booking_id" value="<?= $bid ?>">
    <div class="field"><label>Method</label>
      <select name="method" id="m" required>
        <option value="Card">Credit / Debit Card</option><option value="UPI">UPI</option><option value="NetBanking">Net Banking</option>
      </select></div>
    <div class="field" id="cardbox"><label>Card number (any 16 digits, not stored)</label><input placeholder="4111 1111 1111 1111" maxlength="19"></div>
    <button class="btn ok">Pay <?= money($b['total_amount']) ?></button>
    <a class="btn gray" href="history.php">Pay later</a>
  </form>
</div>
<script>
let left = <?= (int)$b['secs_left'] ?>;
const t = document.getElementById('t');
(function tick(){ if (left <= 0) { location.reload(); return; }
  t.textContent = Math.floor(left/60) + ':' + String(left%60).padStart(2,'0'); left--; setTimeout(tick, 1000); })();
document.getElementById('m').onchange = e => document.getElementById('cardbox').style.display = e.target.value === 'Card' ? '' : 'none';
</script>
<?php include __DIR__ . '/../includes/layouts/footer.php'; ?>
