<?php
require __DIR__ . '/../config/config.php'; require_admin();
$q = fn($sql) => $pdo->query($sql)->fetchColumn();
$stats = [
  'Total buses'    => $q('SELECT COUNT(*) FROM buses'),
  'Total bookings' => $q("SELECT COUNT(*) FROM bookings WHERE status='Confirmed'"),
  'Revenue'        => money($q("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Paid'")),
  'Registered users' => $q('SELECT COUNT(*) FROM users'),
  'Routes'         => $q('SELECT COUNT(*) FROM routes'),
  'Upcoming trips' => $q('SELECT COUNT(*) FROM schedules WHERE TIMESTAMP(travel_date, departure_time) > NOW()'),
  'Cancelled bookings' => $q("SELECT COUNT(*) FROM bookings WHERE status='Cancelled'"),
  "Today's revenue" => money($q("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Paid' AND DATE(paid_at)=CURDATE()")),
];
$recent = $pdo->query("SELECT k.pnr, k.total_amount, k.status, k.booked_at, u.name, r.source, r.destination
  FROM bookings k JOIN users u ON u.id=k.user_id JOIN schedules s ON s.id=k.schedule_id JOIN routes r ON r.id=s.route_id
  ORDER BY k.id DESC LIMIT 8")->fetchAll();
$pageTitle = 'Dashboard';
include __DIR__ . '/../includes/layouts/admin_header.php';
?>
<div class="page-head"><div><h2>Dashboard</h2><p>Overview of buses, bookings and revenue.</p></div></div>
<div class="grid cols-4" style="margin-bottom:20px">
  <?php $ic = ['bus','ticket','wallet','users','route','calendar','refresh','wallet']; $i = 0;
  foreach ($stats as $l => $n): ?><div class="card stat" style="margin:0"><span class="si"><?= icon($ic[$i++ % 8]) ?></span><div><div class="n"><?= e($n) ?></div><div class="l"><?= e($l) ?></div></div></div><?php endforeach; ?>
</div>
<h3>Recent bookings</h3>
<div class="table-wrap"><table>
  <tr><th>PNR</th><th>Passenger (user)</th><th>Route</th><th>Amount</th><th>Status</th><th>Booked at</th></tr>
  <?php foreach ($recent as $r): ?>
    <tr><td><?= e($r['pnr']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['source']) ?> → <?= e($r['destination']) ?></td>
        <td><?= money($r['total_amount']) ?></td><td><span class="badge <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td><td><?= e($r['booked_at']) ?></td></tr>
  <?php endforeach; if (!$recent) echo '<tr><td colspan="6">No bookings yet.</td></tr>'; ?>
</table></div>
<?php include __DIR__ . '/../includes/layouts/admin_footer.php'; ?>
