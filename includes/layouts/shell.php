<?php
/**
 * Sidebar application shell shared by the user area and the admin area.
 * $c = ['base','title','role','acct','nav'=>[file=>[icon,label,[extra active files]]],'cur', 'profile_links'=>[file=>[icon,label]], 'sub'=>'Admin Panel']
 */
function shell_start(array $c): void {
    $b = $c['base']; $a = $c['acct'];
    $mobile = $a['phone'] ?? $a['mobile'] ?? '';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($c['title']) ?> · BusBook</title>
<link rel="stylesheet" href="<?= $b ?>assets/style.css">
</head>
<body>
<input type="checkbox" id="nav-toggle" class="sr-only" aria-label="Toggle menu">
<div class="app">
  <aside class="sidebar" aria-label="Sidebar">
    <a class="brand" href="<?= $c['home'] ?>"><span class="logo"><?= icon('bus', 22) ?></span><span>BusBook<small><?= e($c['sub']) ?></small></span></a>

    <div class="side-profile">
      <?= avatar($a['name'], $a['photo'] ?? null, 'md', $b) ?>
      <div class="nm"><?= e($a['name']) ?></div>
      <div class="meta"><?= icon('mail', 14) ?> <?= e($a['email']) ?></div>
      <?php if ($mobile): ?><div class="meta"><?= icon('phone', 14) ?> +91 <?= e($mobile) ?></div><?php endif; ?>
      <div class="pbtns">
        <?php foreach ($c['profile_links'] as $f => [$ic, $lb]): ?>
          <a href="<?= $c['dir'] . $f ?>" class="<?= $c['cur'] === $f ? 'active' : '' ?>"><?= icon($ic, 14) ?> <?= e($lb) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="nav-label">Menu</div>
    <nav class="nav">
      <?php foreach ($c['nav'] as $f => [$ic, $lb, $also]):
        $on = $c['cur'] === $f || in_array($c['cur'], $also, true); ?>
        <a href="<?= $c['dir'] . $f ?>" class="<?= $on ? 'active' : '' ?>" <?= $on ? 'aria-current="page"' : '' ?>><?= icon($ic, 19) ?> <?= e($lb) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="side-foot">
      <form method="post" action="<?= $b ?>logout.php"><?= csrf_field() ?>
        <button class="logout-btn"><?= icon('logout', 18) ?> Logout</button>
      </form>
    </div>
  </aside>
  <label for="nav-toggle" class="scrim" aria-label="Close menu"></label>

  <div class="content">
    <div class="mobbar"><label for="nav-toggle" aria-label="Open menu"><?= icon('menu', 22) ?></label><span>BusBook</span></div>
    <main class="page">
      <?php show_flash(); ?>
<?php
}

function shell_end(string $base): void { ?>
    </main>
  </div>
</div>
<script src="<?= $base ?>assets/app.js"></script>
</body>
</html>
<?php }
