<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/partials/ticket_view.php';
require_user();
$id = (int)($_GET['id'] ?? 0);
$t = load_ticket($pdo, $id, (int)$_SESSION['user_id']);
if (!$t) { flash('error', 'Ticket not found.'); redirect('history.php'); }
if ($t['k']['status'] === 'Pending') redirect("payment.php?booking_id=$id");
$pageTitle = 'Ticket ' . $t['k']['pnr'];
include __DIR__ . '/../includes/layouts/header.php';
render_ticket($t);
?>
<p class="no-print" style="text-align:center;margin-top:18px">
  <button class="btn" onclick="window.print()"><?= icon('ticket', 18) ?> Print Ticket</button>
  <a class="btn gray" href="history.php">Back</a>
</p>
<?php include __DIR__ . '/../includes/layouts/footer.php'; ?>
