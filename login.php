<?php
require __DIR__ . '/config/config.php';
if (!empty($_SESSION['admin_id'])) redirect('admin/dashboard.php');
if (!empty($_SESSION['user_id']))  redirect('user/dashboard.php');

$next = basename($_GET['next'] ?? '');
if (!preg_match('/^[a-z_]+\.php(\?[\w=&%-]*)?$/i', $next)) $next = '';
$errors = []; $formError = ''; $ident = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ident = trim($_POST['ident'] ?? ''); $pass = $_POST['password'] ?? ''; $remember = !empty($_POST['remember']);

    if ($ident === '') $errors['ident'] = 'Enter your email or username.';
    elseif (strpos($ident, '@') !== false ? !valid_email($ident) : !preg_match('/^[A-Za-z][A-Za-z0-9_]{2,49}$/', $ident))
        $errors['ident'] = 'Enter a valid username or email address.';
    if ($pass === '') $errors['password'] = 'Enter your password.';
    if (!captcha_verify($_POST['captcha'] ?? '')) $errors['captcha'] = 'Wrong answer — please solve the new question.';

    if (!$errors) {
        // One form for everyone: look the identifier up in both account tables (admin first).
        $cands = [];
        foreach (['admin', 'user'] as $r) {
            $a = find_account($pdo, $r, strtolower($ident));
            if ($a) $cands[] = [$r, release_expired_lock($pdo, $r, $a)];
        }
        $matched = null; $lockMins = 0;
        foreach ($cands as [$r, $a]) {
            if (($m = lock_minutes_left($a)) > 0) { $lockMins = max($lockMins, $m); continue; }
            if (password_verify($pass, $a['password'])) { $matched = [$r, $a]; break; }
        }

        if ($matched) {
            [$role, $acct] = $matched;
            if (!empty($acct['two_factor'])) {            // optional OTP / two-factor step
                otp_start('login2fa', ['role' => $role, 'id' => (int)$acct['id'], 'remember' => $remember, 'next' => $next],
                          $acct['email'], $acct['phone'] ?? $acct['mobile']);
                redirect('verify_otp.php');
            }
            finalize_login($pdo, $role, $acct, $remember);
            redirect($role === 'admin' ? 'admin/dashboard.php' : 'user/' . ($next ?: 'dashboard.php'));
        } elseif ($lockMins > 0) {
            $formError = "This account is locked after too many failed attempts. Try again in $lockMins minute(s) or reset your password.";
        } else {
            $left = null;
            foreach ($cands as [$r, $a]) { $l = register_failed_login($pdo, $r, $a); $left = $left === null ? $l : min($left, $l); }
            if ($left === 0) $formError = 'Too many failed attempts. This account is now locked for ' . LOCK_MINUTES . ' minutes.';
            else $formError = 'Invalid email/username or password.' . ($left !== null ? " $left attempt(s) left before the account is locked." : '');
        }
    }
}

$pageTitle = 'Login';
include __DIR__ . '/includes/layouts/auth_header.php';
?>
<h2>Welcome back 👋</h2>
<p class="sub">One login for everyone — admins and users sign in here.</p>
<?php if ($formError) echo '<div class="alert error" role="alert">' . e($formError) . '</div>'; ?>

<form method="post" action="login.php<?= $next ? '?next=' . urlencode($next) : '' ?>" data-validate novalidate>
  <?= csrf_field() ?>
  <div class="stack">
    <?= fl_input(['id' => 'ident', 'name' => 'ident', 'label' => 'Email / Username', 'icon' => 'mail', 'v' => 'ident', 'value' => $ident, 'err' => $errors['ident'] ?? '', 'auto' => 'username']) ?>
    <?= fl_input(['id' => 'password', 'name' => 'password', 'type' => 'password', 'label' => 'Password', 'icon' => 'lock', 'v' => 'required', 'err' => $errors['password'] ?? '', 'auto' => 'current-password']) ?>
    <?= captcha_widget($errors['captcha'] ?? '') ?>
    <div class="row-between">
      <label class="chk"><input type="checkbox" name="remember" value="1" <?= !empty($_POST['remember']) ? 'checked' : '' ?>><span>Remember me</span></label>
      <a href="forgot_password.php">Forgot password?</a>
    </div>
    <button class="btn-main">Login</button>
  </div>
</form>
<p class="switch-link">New user? <a href="register.php">Create an account</a></p>
<?php include __DIR__ . '/includes/layouts/auth_footer.php'; ?>
