<?php
require __DIR__ . '/config/config.php';
$r = $_SESSION['reset_ok'] ?? null;
if (!$r || $r['exp'] < time()) { unset($_SESSION['reset_ok']); flash('error', 'Reset session expired. Please try again.'); redirect('forgot_password.php'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $p = $_POST['password'] ?? '';
    if ($m = password_error($p)) $errors['password'] = $m;
    if ($p !== ($_POST['confirm'] ?? '')) $errors['confirm'] = 'Passwords do not match.';
    if (!$errors) {
        $pdo->prepare('UPDATE ' . acct_table($r['role']) . ' SET password = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?')
            ->execute([password_hash($p, PASSWORD_DEFAULT), $r['id']]);
        remember_revoke_all($pdo, $r['role'], $r['id']);
        unset($_SESSION['reset_ok']);
        flash('success', 'Password updated. You can log in with your new password now.');
        redirect('login.php');
    }
}
$pageTitle = 'Reset password';
include __DIR__ . '/includes/layouts/auth_header.php';
?>
<h2>Set a new password</h2>
<p class="sub">Choose a strong password you haven't used before.</p>
<form method="post" data-validate novalidate>
  <?= csrf_field() ?>
  <div class="stack">
    <?= fl_input(['id' => 'password', 'name' => 'password', 'type' => 'password', 'label' => 'New Password', 'icon' => 'lock', 'v' => 'password', 'strength' => true, 'err' => $errors['password'] ?? '', 'auto' => 'new-password']) ?>
    <?= fl_input(['id' => 'confirm', 'name' => 'confirm', 'type' => 'password', 'label' => 'Confirm Password', 'icon' => 'lock', 'match' => '#password', 'err' => $errors['confirm'] ?? '', 'auto' => 'new-password']) ?>
    <button class="btn-main">Update password</button>
  </div>
</form>
<?php include __DIR__ . '/includes/layouts/auth_footer.php'; ?>
