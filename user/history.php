<?php
require __DIR__ . '/../config/config.php';
require_user();
$st = $pdo->prepare("SELECT k.*, s.travel_date, s.departure_time, r.source, r.destination,
      (TIMESTAMP(s.travel_date, s.departure_time) > NOW()) AS upcoming,
      (k.status = 'Pending' AND k.booked_at > NOW() - INTERVAL " . HOLD_MINUTES . " MINUTE) AS payable
    FROM bookings k JOIN schedules s ON s.id = k.schedule_id JOIN routes r ON r.id = s.route_id
    WHERE k.user_id = ? ORDER BY k.id DESC");
$st->execute([$_SESSION['user_id']]);
$rows = $st->fetchAll();
$pageTitle = 'My Bookings';
include __DIR__ . '/../includes/layouts/header.php';
?>
<h2>My bookings</h2>
<div class="table-wrap"><table>
  <tr><th>PNR</th><th>Route</th><th>Travel</th><th>Seats</th><th>Amount</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($rows as $k):
    $label = ($k['status'] === 'Pending' && !$k['payable']) ? 'Expired' : $k['status']; ?>
    <tr>
      <td><?= e($k['pnr']) ?></td>
      <td><?= e($k['source']) ?> → <?= e($k['destination']) ?></td>
      <td><?= e(fmt_date($k['travel_date'])) ?>, <?= e(fmt_time($k['departure_time'])) ?></td>
      <td><?= (int)$k['total_seats'] ?></td>
      <td><?= money($k['total_amount']) ?></td>
      <td><span class="badge <?= $label === 'Expired' ? 'Cancelled' : e($label) ?>"><?= e($label) ?></span></td>
      <td class="actions">
        <?php if ($k['status'] === 'Confirmed' || $k['status'] === 'Cancelled'): ?><a class="btn sm" href="ticket.php?id=<?= (int)$k['id'] ?>">Ticket</a><?php endif; ?>
        <?php if ($k['payable']): ?><a class="btn sm ok" href="payment.php?booking_id=<?= (int)$k['id'] ?>">Pay now</a><?php endif; ?>
        <?php if ($k['status'] === 'Confirmed' && $k['upcoming']): ?>
          <form class="inline" method="post" action="cancel.php" onsubmit="return confirm('Cancel this booking? The amount will be refunded.')">
            <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$k['id'] ?>">
            <button class="btn sm danger">Cancel</button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7">No bookings yet. <a href="search.php">Search buses</a></td></tr><?php endif; ?>
</table></div>
<?php include __DIR__ . '/../includes/layouts/footer.php'; ?>
