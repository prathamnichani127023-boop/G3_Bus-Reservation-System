<?php
require __DIR__ . '/../config/config.php';
require_user();
$from = trim($_GET['from'] ?? ''); $to = trim($_GET['to'] ?? ''); $date = $_GET['date'] ?? '';
$searched = $from !== '' && $to !== '' && strtotime($date);
$results = [];
if ($searched) {
    $sql = "SELECT s.*, b.bus_number, b.bus_type, b.total_seats, r.source, r.destination, r.distance_km,
              b.total_seats - (SELECT COUNT(*) FROM passengers p JOIN bookings k ON k.id = p.booking_id
                               WHERE k.schedule_id = s.id AND " . active_booking_sql('k') . ") AS available
            FROM schedules s JOIN buses b ON b.id = s.bus_id JOIN routes r ON r.id = s.route_id
            WHERE r.source = ? AND r.destination = ? AND s.travel_date = ?
              AND TIMESTAMP(s.travel_date, s.departure_time) > NOW()
            ORDER BY s.departure_time";
    $st = $pdo->prepare($sql); $st->execute([$from, $to, $date]);
    $results = $st->fetchAll();
}
$cities = $pdo->query("SELECT source AS c FROM routes UNION SELECT destination FROM routes ORDER BY c")->fetchAll(PDO::FETCH_COLUMN);
$pageTitle = 'Search Buses';
include __DIR__ . '/../includes/layouts/header.php';
?>
<div class="page-head"><div><h2>Search buses</h2><p>Find a route, pick a date and choose your seats.</p></div></div>
<form class="card" action="search.php" method="get">
  <div class="grid cols-4">
    <div><label>From</label><input name="from" list="cities" required placeholder="e.g. Rajkot" value="<?= e($from) ?>"></div>
    <div><label>To</label><input name="to" list="cities" required placeholder="e.g. Ahmedabad" value="<?= e($to) ?>"></div>
    <div><label>Date</label><input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($date ?: date('Y-m-d', strtotime('+1 day'))) ?>" required></div>
    <div style="align-self:end"><button class="btn block"><?= icon('search', 18) ?> Search</button></div>
  </div>
  <datalist id="cities"><?php foreach ($cities as $c) echo '<option value="' . e($c) . '">'; ?></datalist>
</form>

<?php if ($searched): ?>
  <h3><?= e($from) ?> → <?= e($to) ?> <small class="muted-t">· <?= e(fmt_date($date)) ?></small></h3>
  <?php if (!$results): ?><div class="card">No buses found for this search. Try another date or route.</div><?php endif; ?>
  <?php foreach ($results as $r): ?>
    <div class="card trip">
      <div>
        <div class="big"><?= e(fmt_time($r['departure_time'])) ?> → <?= e(fmt_time($r['arrival_time'])) ?></div>
        <div class="muted-t"><?= e($r['bus_number']) ?> · <span class="badge <?= $r['bus_type'] === 'AC' ? 'ac' : 'nonac' ?>"><?= e($r['bus_type']) ?></span> · <?= (int)$r['distance_km'] ?> km</div>
      </div>
      <div class="muted-t"><?= (int)$r['available'] ?> of <?= (int)$r['total_seats'] ?> seats available</div>
      <div style="text-align:right">
        <div class="big"><?= money($r['fare']) ?></div>
        <?php if ($r['available'] > 0): ?><a class="btn sm" href="seats.php?schedule_id=<?= (int)$r['id'] ?>">Select Seats</a>
        <?php else: ?><span class="badge Cancelled">Sold out</span><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/layouts/footer.php'; ?>
