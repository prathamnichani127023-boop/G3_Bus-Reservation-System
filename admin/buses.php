<?php
require __DIR__ . '/../config/config.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['delete'])) {
            $pdo->prepare('DELETE FROM buses WHERE id=?')->execute([(int)$_POST['delete']]);
            flash('success', 'Bus deleted.');
        } else {
            $num = strtoupper(trim($_POST['bus_number'] ?? '')); $type = $_POST['bus_type'] ?? ''; $seats = (int)($_POST['total_seats'] ?? 0);
            if ($num === '' || !in_array($type, ['AC', 'Non-AC'], true) || $seats < 1 || $seats > 60) throw new InvalidArgumentException('Enter a bus number, type and 1–60 seats.');
            if (!empty($_POST['id'])) {
                $pdo->prepare('UPDATE buses SET bus_number=?, bus_type=?, total_seats=? WHERE id=?')->execute([$num, $type, $seats, (int)$_POST['id']]);
                flash('success', 'Bus updated.');
            } else {
                $pdo->prepare('INSERT INTO buses (bus_number,bus_type,total_seats) VALUES (?,?,?)')->execute([$num, $type, $seats]);
                flash('success', 'Bus added.');
            }
        }
    } catch (InvalidArgumentException $ex) { flash('error', $ex->getMessage());
    } catch (PDOException $ex) { flash('error', $ex->getCode() == 23000 ? 'Cannot save: duplicate bus number, or the bus is used in schedules.' : 'Database error.'); }
    redirect('buses.php');
}
$edit = null;
if (isset($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM buses WHERE id=?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch(); }
$rows = $pdo->query('SELECT * FROM buses ORDER BY id DESC')->fetchAll();
$pageTitle = 'Buses';
include __DIR__ . '/../includes/layouts/admin_header.php';
?>
<h2>Bus management</h2>
<form method="post" class="card"><?= csrf_field() ?>
  <h3><?= $edit ? 'Edit bus' : 'Add bus' ?></h3>
  <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
  <div class="grid cols-4">
    <div><label>Bus number</label><input name="bus_number" value="<?= e($edit['bus_number'] ?? '') ?>" placeholder="GJ-03-XX-0000" required></div>
    <div><label>Type</label><select name="bus_type"><?php foreach (['AC', 'Non-AC'] as $t) echo '<option' . (($edit['bus_type'] ?? '') === $t ? ' selected' : '') . '>' . $t . '</option>'; ?></select></div>
    <div><label>Total seats</label><input type="number" name="total_seats" min="1" max="60" value="<?= e($edit['total_seats'] ?? 40) ?>" required></div>
    <div style="align-self:end"><button class="btn"><?= $edit ? 'Update' : 'Add' ?></button> <?php if ($edit) echo '<a class="btn gray" href="buses.php">Cancel</a>'; ?></div>
  </div>
</form>
<div class="table-wrap"><table>
  <tr><th>#</th><th>Bus number</th><th>Type</th><th>Seats</th><th>Actions</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= (int)$r['id'] ?></td><td><?= e($r['bus_number']) ?></td><td><span class="badge <?= $r['bus_type'] === 'AC' ? 'ac' : 'nonac' ?>"><?= e($r['bus_type']) ?></span></td><td><?= (int)$r['total_seats'] ?></td>
      <td class="actions"><a class="btn sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
        <form class="inline" method="post" onsubmit="return confirm('Delete this bus?')"><?= csrf_field() ?><button class="btn sm danger" name="delete" value="<?= (int)$r['id'] ?>">Delete</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/layouts/admin_footer.php'; ?>
