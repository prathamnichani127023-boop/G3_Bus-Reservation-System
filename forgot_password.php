<?php
require __DIR__ . '/config/config.php';
if (!empty($_SESSION['admin_id']) || !empty($_SESSION['user_id'])) redirect('index.php');
$errors = []; $ident = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ident = trim($_POST['ident'] ?? '');
    if ($ident === '') $errors['ident'] = 'Enter your email or username.';
    elseif (strpos($ident, '@') !== false ? !valid_email($ident) : !preg_match('/^[A-Za-z][A-Za-z0-9_]{2,49}$/', $ident))
        $errors['ident'] = 'Enter a valid username or email address.';
    if (!captcha_verify($_POST['captcha'] ?? '')) $errors['captcha'] = 'Wrong answer — please solve the new question.';
    if (!$errors) {
        $role = 'admin';
        $a = find_account($pdo, 'admin', strtolower($ident));
        if (!$a) { $role = 'user'; $a = find_account($pdo, 'user', strtolower($ident)); }
        if (!$a) $errors['ident'] = 'No account found with these details.';
        else {
            otp_start('reset', ['role' => $role, 'id' => (int)$a['id']], $a['email'], $a['phone'] ?? $a['mobile']);
            redirect('verify_otp.php');
        }
    }
}
$pageTitle = 'Forgot password';
include __DIR__ . '/includes/layouts/auth_header.php';
?>
<h2>Forgot password?</h2>
<p class="sub">We'll send a one-time code to verify it's you, then you can set a new password.</p>
<form method="post" data-validate novalidate>
  <?= csrf_field() ?>
  <div class="stack">
    <?= fl_input(['id' => 'ident', 'name' => 'ident', 'label' => 'Email / Username', 'icon' => 'mail', 'v' => 'ident', 'value' => $ident, 'err' => $errors['ident'] ?? '']) ?>
    <?= captcha_widget($errors['captcha'] ?? '') ?>
    <button class="btn-main">Send OTP</button>
  </div>
</form>
<p class="switch-link"><a href="login.php">← Back to login</a></p>
<?php include __DIR__ . '/includes/layouts/auth_footer.php'; ?>
