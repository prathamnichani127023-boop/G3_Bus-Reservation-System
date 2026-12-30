<?php
require __DIR__ . '/../config/config.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (isset($_POST['delete'])) {
            $pdo->prepare('DELETE FROM routes WHERE id=?')->execute([(int)$_POST['delete']]);
            flash('success', 'Route deleted.');
        } else {
            $src = trim($_POST['source'] ?? ''); $dst = trim($_POST['destination'] ?? ''); $km = (int)($_POST['distance_km'] ?? 0);
            if ($src === '' || $dst === '' || strcasecmp($src, $dst) === 0 || $km < 1) throw new InvalidArgumentException('Enter different source and destination and a distance above 0.');
            if (!empty($_POST['id'])) {
                $pdo->prepare('UPDATE routes SET source=?, destination=?, distance_km=? WHERE id=?')->execute([$src, $dst, $km, (int)$_POST['id']]);
                flash('success', 'Route updated.');
            } else {
                $pdo->prepare('INSERT INTO routes (source,destination,distance_km) VALUES (?,?,?)')->execute([$src, $dst, $km]);
                flash('success', 'Route added.');
            }
        }
    } catch (InvalidArgumentException $ex) { flash('error', $ex->getMessage());
    } catch (PDOException $ex) { flash('error', $ex->getCode() == 23000 ? 'Cannot save: duplicate route, or the route is used in schedules.' : 'Database error.'); }
    redirect('routes.php');
}
$edit = null;
if (isset($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM routes WHERE id=?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch(); }
$rows = $pdo->query('SELECT * FROM routes ORDER BY source, destination')->fetchAll();
$pageTitle = 'Routes';
include __DIR__ . '/../includes/layouts/admin_header.php';
?>
<h2>Route management</h2>
<form method="post" class="card"><?= csrf_field() ?>
  <h3><?= $edit ? 'Edit route' : 'Add route' ?></h3>
  <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
  <div class="grid cols-4">
    <div><label>Source</label><input name="source" value="<?= e($edit['source'] ?? '') ?>" required></div>
    <div><label>Destination</label><input name="destination" value="<?= e($edit['destination'] ?? '') ?>" required></div>
    <div><label>Distance (km)</label><input type="number" name="distance_km" min="1" value="<?= e($edit['distance_km'] ?? '') ?>" required></div>
    <div style="align-self:end"><button class="btn"><?= $edit ? 'Update' : 'Add' ?></button> <?php if ($edit) echo '<a class="btn gray" href="routes.php">Cancel</a>'; ?></div>
  </div>
</form>
<div class="table-wrap"><table>
  <tr><th>#</th><th>Source</th><th>Destination</th><th>Distance</th><th>Actions</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= (int)$r['id'] ?></td><td><?= e($r['source']) ?></td><td><?= e($r['destination']) ?></td><td><?= (int)$r['distance_km'] ?> km</td>
      <td class="actions"><a class="btn sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
        <form class="inline" method="post" onsubmit="return confirm('Delete this route?')"><?= csrf_field() ?><button class="btn sm danger" name="delete" value="<?= (int)$r['id'] ?>">Delete</button></form></td></tr>
  <?php endforeach; ?>
</table></div>
<?php include __DIR__ . '/../includes/layouts/admin_footer.php'; ?>
