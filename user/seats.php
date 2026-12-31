<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/partials/schedule_lookup.php';
require_user();
$s = load_schedule($pdo, (int)($_GET['schedule_id'] ?? 0));
$booked = get_booked_seats($pdo, (int)$s['id']);
$total = (int)$s['total_seats'];
$pageTitle = 'Select Seats';
include __DIR__ . '/../includes/layouts/header.php';
?>
<div class="card">
  <h2><?= e($s['source']) ?> → <?= e($s['destination']) ?></h2>
  <p class="muted-t"><?= e(fmt_date($s['travel_date'])) ?>, <?= e(fmt_time($s['departure_time'])) ?> &middot; <?= e($s['bus_number']) ?> (<?= e($s['bus_type']) ?>) &middot; <?= money($s['fare']) ?> per seat</p>
</div>
<form method="post" action="book.php" id="seatForm" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="schedule_id" value="<?= (int)$s['id'] ?>">
  <div class="legend">
    <span><i style="background:#f0fdf4;border:2px solid #86efac"></i>Available</span>
    <span><i style="background:#2563eb"></i>Selected</span>
    <span><i style="background:#e5e7eb"></i>Booked</span>
  </div>
  <div class="bus">
    <?php for ($i = 1; $i <= $total; $i += 4): ?>
      <div class="seat-row">
        <?php for ($n = $i; $n < $i + 4 && $n <= $total; $n++): ?>
          <?php if ($n === $i + 2): ?><div class="aisle"></div><?php endif; ?>
          <?php $isBooked = in_array($n, $booked, true); ?>
          <label class="seat <?= $isBooked ? 'booked' : '' ?>">
            <input type="checkbox" name="seats[]" value="<?= $n ?>" <?= $isBooked ? 'disabled' : '' ?>>
            <span><?= $n ?></span>
          </label>
        <?php endfor; ?>
      </div>
    <?php endfor; ?>
  </div>
  <p style="text-align:center;margin-top:18px">
    Selected: <strong id="count">0</strong> seat(s) &middot; Total: <strong id="amt">₹0.00</strong><br><br>
    <button class="btn" id="go" disabled>Continue</button>
  </p>
</form>
<script>
const fare = <?= (float)$s['fare'] ?>, max = <?= MAX_SEATS_PER_BOOKING ?>;
const boxes = document.querySelectorAll('input[name="seats[]"]');
function update() {
  const n = document.querySelectorAll('input[name="seats[]"]:checked').length;
  document.getElementById('count').textContent = n;
  document.getElementById('amt').textContent = '₹' + (n * fare).toFixed(2);
  document.getElementById('go').disabled = n === 0;
}
boxes.forEach(b => b.addEventListener('change', () => {
  if (document.querySelectorAll('input[name="seats[]"]:checked').length > max) { b.checked = false; alert('You can book at most ' + max + ' seats at a time.'); }
  update();
}));
</script>
<?php include __DIR__ . '/../includes/layouts/footer.php'; ?>
