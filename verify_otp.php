<?php
require __DIR__ . '/config/config.php';
$o = $_SESSION['otp'] ?? null;
if (!$o) { flash('error', 'Your verification session has expired. Please start again.'); redirect('login.php'); }
$purpose = $o['purpose'];
$backUrl = $purpose === 'register' ? 'register.php' : 'login.php';
$error = '';

function otp_abort(string $msg, string $to): void {
    if (($_SESSION['otp']['purpose'] ?? '') === 'register') delete_photo($_SESSION['otp']['data']['user']['photo'] ?? null);
    unset($_SESSION['otp']);
    flash('error', $msg); redirect($to);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['cancel'])) otp_abort('Verification cancelled.', $backUrl);

    if (isset($_POST['resend'])) {
        if (time() - $o['sent'] < OTP_RESEND_WAIT) {
            $error = 'Please wait a few seconds before requesting a new OTP.';
        } else {
            $_SESSION['otp']['code'] = sprintf('%06d', random_int(0, 999999));
            $_SESSION['otp']['exp'] = time() + OTP_TTL; $_SESSION['otp']['sent'] = time(); $_SESSION['otp']['tries'] = 0;
            flash('success', 'A new OTP has been sent.');
            redirect('verify_otp.php');
        }
    } else {
        $code = preg_replace('/\D/', '', implode('', (array)($_POST['otp'] ?? [])));
        if (time() > $o['exp']) {
            $error = 'This OTP has expired. Please request a new one.';
        } elseif (!hash_equals($o['code'], $code)) {
            $_SESSION['otp']['tries']++;
            $left = OTP_MAX_TRIES - $_SESSION['otp']['tries'];
            if ($left <= 0) otp_abort('Too many wrong OTP attempts. Please start again.', $backUrl);
            $error = "Incorrect OTP. $left attempt(s) left.";
        } else {
            $d = $o['data'];
            if ($purpose === 'register') {
                $u = $d['user'];
                try {
                    $pdo->prepare('INSERT INTO users (name,username,email,phone,password,gender,dob,address,photo,email_verified,mobile_verified) VALUES (?,?,?,?,?,?,?,?,?,1,1)')
                        ->execute([$u['name'], $u['username'], $u['email'], $u['mobile'], $u['password_hash'], $u['gender'], $u['dob'], $u['address'], $u['photo']]);
                } catch (PDOException $ex) {
                    otp_abort('That email, username or mobile was just registered by someone else.', 'register.php');
                }
                unset($_SESSION['otp']);
                flash('success', 'Registration complete! Email and mobile verified — please log in.');
                redirect('login.php');
            }
            $st = $pdo->prepare('SELECT * FROM ' . acct_table($d['role']) . ' WHERE id = ?'); $st->execute([$d['id']]);
            $a = $st->fetch();
            if (!$a || lock_minutes_left($a) > 0) otp_abort('This account is not available right now.', 'login.php');
            if ($purpose === 'login2fa') {
                finalize_login($pdo, $d['role'], $a, !empty($d['remember']));
                redirect($d['role'] === 'admin' ? 'admin/dashboard.php' : 'user/' . ($d['next'] ?: 'dashboard.php'));
            }
            if ($purpose === 'reset') {
                unset($_SESSION['otp']);
                $_SESSION['reset_ok'] = ['role' => $d['role'], 'id' => (int)$d['id'], 'exp' => time() + 600];
                redirect('reset_password.php');
            }
        }
    }
}

$o = $_SESSION['otp'];
$titles = ['register' => 'Verify your account', 'login2fa' => 'Two-factor verification', 'reset' => 'Verify it\'s you'];
$pageTitle = $titles[$purpose] ?? 'Verify OTP';
$wait = max(0, OTP_RESEND_WAIT - (time() - $o['sent']));
include __DIR__ . '/includes/layouts/auth_header.php';
?>
<div class="center">
  <div class="otp-icon"><?= icon('shield', 30) ?></div>
  <h2><?= e($pageTitle) ?></h2>
  <p class="sub">Enter the 6-digit code sent to<br><strong><?= e(mask_email($o['email'])) ?></strong> and <strong><?= e(mask_mobile($o['mobile'])) ?></strong></p>
</div>
<?php if (OTP_DEMO): ?>
  <div class="demo-otp"><span>🧪 <strong>Demo mode</strong> — no SMS/email gateway is connected, so your OTP is shown here:</span><b><?= e($o['code']) ?></b></div>
<?php endif; ?>
<?php if ($error) echo '<div class="alert error" role="alert">' . e($error) . '</div>'; ?>

<form method="post" data-autosubmit="1">
  <?= csrf_field() ?>
  <div class="otp" role="group" aria-label="One-time password">
    <?php for ($i = 0; $i < 6; $i++): ?>
      <input name="otp[]" maxlength="1" inputmode="numeric" pattern="[0-9]" placeholder=" " autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>" aria-label="Digit <?= $i + 1 ?>" required>
    <?php endfor; ?>
  </div>
  <p class="hint center">Code is valid for <?= (int)(OTP_TTL / 60) ?> minutes.</p>
  <br><button class="btn-main">Verify OTP</button>
</form>
<br>
<div class="row-between" style="justify-content:center">
  <form method="post"><?= csrf_field() ?><button class="btn-ghost" name="resend" value="1" data-resend="<?= $wait ?>">Resend OTP</button></form>
  <form method="post"><?= csrf_field() ?><button class="btn-ghost" name="cancel" value="1">Cancel</button></form>
</div>
<?php include __DIR__ . '/includes/layouts/auth_footer.php'; ?>
