<?php
require __DIR__ . '/../config/config.php';
require __DIR__ . '/../includes/partials/schedule_lookup.php';
require_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('search.php');
csrf_check();

$sid = (int)($_POST['schedule_id'] ?? 0);
$s = load_schedule($pdo, $sid);
$seats = array_values(array_unique(array_map('intval', $_POST['seats'] ?? [])));
sort($seats);
if (!$seats || count($seats) > MAX_SEATS_PER_BOOKING || min($seats) < 1 || max($seats) > (int)$s['total_seats']) {
    flash('error', 'Invalid seat selection.'); redirect("seats.php?schedule_id=$sid");
}

$errors = [];
// Step 2: passenger details submitted -> create booking
if (isset($_POST['create'])) {
    $names = $_POST['pname'] ?? []; $ages = $_POST['page'] ?? []; $genders = $_POST['pgender'] ?? [];
    foreach ($seats as $i => $seat) {
        if (trim($names[$i] ?? '') === '') $errors[] = "Name missing for seat $seat.";
        if (!ctype_digit((string)($ages[$i] ?? '')) || $ages[$i] < 1 || $ages[$i] > 120) $errors[] = "Valid age needed for seat $seat.";
        if (!in_array($genders[$i] ?? '', ['Male', 'Female', 'Other'], true)) $errors[] = "Gender missing for seat $seat.";
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM schedules WHERE id = ? FOR UPDATE')->execute([$sid]); // serialise bookings per trip
            if (array_intersect($seats, get_booked_seats($pdo, $sid))) {
                $pdo->rollBack();
                flash('error', 'Sorry, one or more seats were just taken. Please choose again.');
                redirect("seats.php?schedule_id=$sid");
            }
            $amount = $s['fare'] * count($seats);
            $pdo->prepare('INSERT INTO bookings (pnr,user_id,schedule_id,total_seats,total_amount) VALUES (?,?,?,?,?)')
                ->execute([generate_pnr(), $_SESSION['user_id'], $sid, count($seats), $amount]);
            $bid = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO passengers (booking_id,name,age,gender,seat_no) VALUES (?,?,?,?,?)');
            foreach ($seats as $i => $seat) $ins->execute([$bid, trim($names[$i]), (int)$ages[$i], $genders[$i], $seat]);
            $pdo->commit();
            redirect("payment.php?booking_id=$bid");
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Could not create booking. Please try again.';
        }
    }
}

$pageTitle = 'Passenger Details';
include __DIR__ . '/../includes/layouts/header.php';
?>
<div class="card">
  <h2>Passenger details</h2>
  <p class="muted-t"><?= e($s['source']) ?> → <?= e($s['destination']) ?> &middot; <?= e(fmt_date($s['travel_date'])) ?>, <?= e(fmt_time($s['departure_time'])) ?>
     &middot; Seats: <?= e(implode(', ', $seats)) ?> &middot; Total: <strong><?= money($s['fare'] * count($seats)) ?></strong></p>
  <?php foreach ($errors as $er) echo '<div class="alert error">' . e($er) . '</div>'; ?>
  <form method="post"><?= csrf_field() ?>
    <input type="hidden" name="schedule_id" value="<?= $sid ?>">
    <input type="hidden" name="create" value="1">
    <?php foreach ($seats as $i => $seat): ?>
      <input type="hidden" name="seats[]" value="<?= $seat ?>">
      <div class="pax">
        <strong>Seat <?= $seat ?></strong>
        <div class="grid cols-4" style="margin-top:8px">
          <div><label>Name</label><input name="pname[]" value="<?= e($_POST['pname'][$i] ?? '') ?>" required></div>
          <div><label>Age</label><input type="number" name="page[]" min="1" max="120" value="<?= e($_POST['page'][$i] ?? '') ?>" required></div>
          <div><label>Gender</label>
            <select name="pgender[]" required>
              <?php foreach (['Male', 'Female', 'Other'] as $g) echo '<option' . (($_POST['pgender'][$i] ?? '') === $g ? ' selected' : '') . '>' . $g . '</option>'; ?>
            </select></div>
        </div>
      </div>
    <?php endforeach; ?>
    <p class="muted-t">Seats are held for <?= HOLD_MINUTES ?> minutes after you proceed to payment.</p>
    <button class="btn">Proceed to Payment</button>
    <a class="btn gray" href="seats.php?schedule_id=<?= $sid ?>">Back</a>
  </form>
</div>
<?php include __DIR__ . '/../includes/layouts/footer.php'; ?>
