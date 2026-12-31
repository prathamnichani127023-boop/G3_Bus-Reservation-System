<?php
require __DIR__ . '/../config/config.php';
require_user();
$me = current_user($pdo);
$uid = (int)$me['id'];

$q = $pdo->prepare("SELECT
    COALESCE(SUM(k.status='Confirmed'),0) AS confirmed,
    COALESCE(SUM(k.status='Cancelled'),0) AS cancelled,
    COALESCE(SUM(k.status='Confirmed' AND TIMESTAMP(s.travel_date, s.departure_time) > NOW()),0) AS upcoming
  FROM bookings k JOIN schedules s ON s.id = k.schedule_id WHERE k.user_id = ?");
$q->execute([$uid]); $s = $q->fetch();
$sp = $pdo->prepare("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings k ON k.id = p.booking_id WHERE k.user_id = ? AND p.status = 'Paid'");
$sp->execute([$uid]); $spent = $sp->fetchColumn();

$up = $pdo->prepare("SELECT k.id, k.pnr, k.total_seats, s.travel_date, s.departure_time, r.source, r.destination
  FROM bookings k JOIN schedules s ON s.id = k.schedule_id JOIN routes r ON r.id = s.route_id
  WHERE k.user_id = ? AND k.status = 'Confirmed' AND TIMESTAMP(s.travel_date, s.departure_time) > NOW()
  ORDER BY s.travel_date, s.departure_time LIMIT 5");
$up->execute([$uid]); $upcoming = $up->fetchAll();

$cities = $pdo->query("SELECT source AS c FROM routes UNION SELECT destination FROM routes ORDER BY c")->fetchAll(PDO::FETCH_COLUMN);
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/layouts/header.php';
$h = (int)date('G'); $greet = $h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening');
?>
<section class="hero">
  <h1><?= $greet ?>, <?= e(explode(' ', $me['name'])[0]) ?> 👋</h1>
  <p>Where would you like to go today?</p>
  <form class="card" action="search.php" method="get">
    <div class="grid cols-4">
      <div><label>From</label><input name="from" list="cities" required placeholder="e.g. Rajkot"></div>
      <div><label>To</label><input name="to" list="cities" required placeholder="e.g. Ahmedabad"></div>
      <div><label>Date</label><input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></div>
      <div style="align-self:end"><button class="btn block"><?= icon('search', 18) ?> Search Buses</button></div>
    </div>
    <datalist id="cities"><?php foreach ($cities as $c) echo '<option value="' . e($c) . '">'; ?></datalist>
  </form>
</section>

<div class="grid cols-4" style="margin-bottom:22px">
  <div class="card stat" style="margin:0"><span class="si"><?= icon('ticket') ?></span><div><div class="n"><?= (int)$s['confirmed'] ?></div><div class="l">Confirmed bookings</div></div></div>
  <div class="card stat" style="margin:0"><span class="si"><?= icon('calendar') ?></span><div><div class="n"><?= (int)$s['upcoming'] ?></div><div class="l">Upcoming trips</div></div></div>
  <div class="card stat" style="margin:0"><span class="si"><?= icon('wallet') ?></span><div><div class="n"><?= money($spent) ?></div><div class="l">Total spent</div></div></div>
  <div class="card stat" style="margin:0"><span class="si"><?= icon('refresh') ?></span><div><div class="n"><?= (int)$s['cancelled'] ?></div><div class="l">Cancelled</div></div></div>
</div>

<h3>Your upcoming trips</h3>
<?php foreach ($upcoming as $t): ?>
  <div class="card trip">
    <div><div class="big"><?= e($t['source']) ?> → <?= e($t['destination']) ?></div>
      <div class="muted-t"><?= e(fmt_date($t['travel_date'])) ?>, <?= e(fmt_time($t['departure_time'])) ?> · <?= (int)$t['total_seats'] ?> seat(s) · PNR <?= e($t['pnr']) ?></div></div>
    <a class="btn sm" href="ticket.php?id=<?= (int)$t['id'] ?>">View ticket</a>
  </div>
<?php endforeach; ?>
<?php if (!$upcoming): ?><div class="card muted-t">No upcoming trips yet. Use the search above to book your first one!</div><?php endif; ?>
<?php include __DIR__ . '/../includes/layouts/footer.php'; ?>
