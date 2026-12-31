<?php
require __DIR__ . '/../config/config.php';
require_user();
$me = current_user($pdo);
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $errors = change_password($pdo, 'user', $me, ['current' => $_POST['current'] ?? '', 'new' => $_POST['new'] ?? '', 'confirm' => $_POST['confirm'] ?? '']);
    if (!$errors) { flash('success', 'Password changed. Other devices have been signed out.'); redirect('change_password.php'); }
}
$pageTitle = 'Change Password';
include __DIR__ . '/../includes/layouts/header.php';
?>
<div class="page-head"><div><h2>Change password</h2><p>Use a strong password you don't use anywhere else.</p></div></div>
<form method="post" class="card login-box" style="margin-left:0" data-validate novalidate>
  <?= csrf_field() ?>
  <?= app_input(['id' => 'current', 'name' => 'current', 'type' => 'password', 'label' => 'Current Password', 'v' => 'current', 'err' => $errors['current'] ?? '', 'auto' => 'current-password']) ?>
  <?= app_input(['id' => 'new', 'name' => 'new', 'type' => 'password', 'label' => 'New Password', 'v' => 'password', 'strength' => true, 'err' => $errors['new'] ?? '', 'auto' => 'new-password']) ?>
  <?= app_input(['id' => 'confirm', 'name' => 'confirm', 'type' => 'password', 'label' => 'Confirm New Password', 'match' => '#new', 'err' => $errors['confirm'] ?? '', 'auto' => 'new-password']) ?>
  <button class="btn"><?= icon('key', 18) ?> Update password</button>
</form>
<?php include __DIR__ . '/../includes/layouts/footer.php'; ?>
