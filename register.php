<?php
require __DIR__ . '/config/config.php';
if (!empty($_SESSION['user_id'])) redirect('user/dashboard.php');
if (!empty($_SESSION['admin_id'])) redirect('admin/dashboard.php');

$errors = [];
$old = ['name' => '', 'username' => '', 'email' => '', 'mobile' => '', 'gender' => '', 'dob' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $_) $old[$k] = trim((string)($_POST[$k] ?? ''));
    $old['email'] = strtolower($old['email']);
    $pass = $_POST['password'] ?? ''; $pass2 = $_POST['confirm'] ?? '';

    if (!valid_name($old['name']))           $errors['name'] = 'Use letters only (2–60 characters).';
    if (!valid_username($old['username']))   $errors['username'] = '4–20 characters: letters, numbers, underscore. Start with a letter.';
    if (!valid_email($old['email']))         $errors['email'] = 'Enter a valid email address.';
    if (!valid_mobile($old['mobile']))       $errors['mobile'] = 'Enter a valid 10-digit mobile number starting with 6–9.';
    if (!in_array($old['gender'], ['Male', 'Female', 'Other'], true)) $errors['gender'] = 'Select your gender.';
    if ($m = valid_dob($old['dob']))         $errors['dob'] = $m;
    if (strlen($old['address']) < 10 || strlen($old['address']) > 255) $errors['address'] = 'Address must be 10–255 characters.';
    if ($m = password_error($pass))          $errors['password'] = $m;
    if ($pass !== $pass2)                    $errors['confirm'] = 'Passwords do not match.';
    if (empty($_POST['terms']))              $errors['terms'] = 'Please accept the Terms & Conditions.';
    if (!captcha_verify($_POST['captcha'] ?? '')) $errors['captcha'] = 'Wrong answer — please solve the new question.';

    $photoErr = null;
    $photo = save_profile_photo($_FILES['photo'] ?? null, $photoErr);
    if ($photoErr) $errors['photo'] = $photoErr;

    if (!$errors) {
        $st = $pdo->prepare('SELECT email, username, phone FROM users WHERE email = ? OR username = ? OR phone = ?');
        $st->execute([$old['email'], $old['username'], $old['mobile']]);
        foreach ($st->fetchAll() as $r) {
            if (strcasecmp($r['email'], $old['email']) === 0)       $errors['email'] = 'This email is already registered.';
            if (strcasecmp($r['username'], $old['username']) === 0) $errors['username'] = 'This username is taken.';
            if ($r['phone'] === $old['mobile'])                     $errors['mobile'] = 'This mobile number is already registered.';
        }
    }

    if (!$errors) {
        // Details wait in the session until the OTP is verified; only then is the account created.
        otp_start('register', ['user' => $old + ['password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'photo' => $photo]], $old['email'], $old['mobile']);
        redirect('verify_otp.php');
    }
    delete_photo($photo);      // validation failed: don't keep the upload
}

$pageTitle = 'Create account';
$authWide = true;
include __DIR__ . '/includes/layouts/auth_header.php';
$maxDob = date('Y-m-d', strtotime('-' . MIN_AGE . ' years'));
?>
<h2>Create your account</h2>
<p class="sub">Join BusBook to search, book and manage your trips.</p>

<form method="post" enctype="multipart/form-data" data-validate novalidate>
  <?= csrf_field() ?>
  <div class="form-grid">
    <div class="span-2 photo-pick">
      <label class="drop" id="photoDrop" title="Choose profile photo"><?= icon('camera', 26) ?>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="photoDrop"></label>
      <div><strong>Profile photo</strong> <span class="hint">(optional)</span><br><small>JPG, PNG or WEBP, up to 2 MB.</small>
        <?= field_err($errors, 'photo') ?></div>
    </div>

    <?= fl_input(['id' => 'name', 'name' => 'name', 'label' => 'Full Name', 'icon' => 'user', 'v' => 'name', 'value' => $old['name'], 'err' => $errors['name'] ?? '', 'auto' => 'name']) ?>
    <?= fl_input(['id' => 'username', 'name' => 'username', 'label' => 'Username', 'icon' => 'at', 'v' => 'username', 'value' => $old['username'], 'err' => $errors['username'] ?? '', 'auto' => 'username']) ?>
    <?= fl_input(['id' => 'email', 'name' => 'email', 'type' => 'email', 'label' => 'Email Address', 'icon' => 'mail', 'v' => 'email', 'value' => $old['email'], 'err' => $errors['email'] ?? '', 'auto' => 'email']) ?>
    <?= fl_input(['id' => 'mobile', 'name' => 'mobile', 'type' => 'tel', 'label' => 'Mobile Number', 'icon' => 'phone', 'v' => 'mobile', 'value' => $old['mobile'], 'err' => $errors['mobile'] ?? '', 'auto' => 'tel', 'attrs' => 'inputmode="numeric" maxlength="10"']) ?>
    <?= fl_input(['id' => 'password', 'name' => 'password', 'type' => 'password', 'label' => 'Password', 'icon' => 'lock', 'v' => 'password', 'err' => $errors['password'] ?? '', 'auto' => 'new-password', 'strength' => true]) ?>
    <?= fl_input(['id' => 'confirm', 'name' => 'confirm', 'type' => 'password', 'label' => 'Confirm Password', 'icon' => 'lock', 'match' => '#password', 'err' => $errors['confirm'] ?? '', 'auto' => 'new-password']) ?>

    <div class="fw">
      <span class="lbl">Gender</span>
      <div class="chips">
        <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
          <input type="radio" name="gender" id="g-<?= $g ?>" value="<?= $g ?>" <?= $old['gender'] === $g ? 'checked' : '' ?> required><label for="g-<?= $g ?>"><?= $g ?></label>
        <?php endforeach; ?>
      </div>
      <?= field_err($errors, 'gender') ?>
    </div>
    <?= fl_input(['id' => 'dob', 'name' => 'dob', 'type' => 'date', 'label' => 'Date of Birth', 'icon' => 'calendar', 'v' => 'dob', 'value' => $old['dob'], 'err' => $errors['dob'] ?? '', 'attrs' => 'max="' . $maxDob . '" min="1900-01-01" data-minage="' . MIN_AGE . '"']) ?>

    <?= fl_textarea(['id' => 'address', 'name' => 'address', 'label' => 'Address', 'v' => 'address', 'value' => $old['address'], 'err' => $errors['address'] ?? '', 'class' => 'span-2']) ?>

    <div class="span-2"><?= captcha_widget($errors['captcha'] ?? '') ?></div>

    <div class="span-2">
      <label class="chk"><input type="checkbox" name="terms" value="1" <?= !empty($_POST['terms']) ? 'checked' : '' ?>>
        <span>I agree to the <a href="#terms">Terms &amp; Conditions</a> and Privacy Policy.</span></label>
      <small class="msg terms-msg<?= isset($errors['terms']) ? ' show' : '' ?>"><?= e($errors['terms'] ?? '') ?></small>
    </div>
    <div class="span-2"><button class="btn-main">Register &amp; send OTP</button></div>
  </div>
</form>
<p class="switch-link">Already have an account? <a href="login.php">Login</a></p>

<div class="modal" id="terms"><div class="box">
  <h3>Terms &amp; Conditions</h3>
  <ol>
    <li>You must provide accurate details and be at least <?= MIN_AGE ?> years old to register.</li>
    <li>You are responsible for keeping your password and OTP confidential.</li>
    <li>Seats are held for <?= HOLD_MINUTES ?> minutes after booking; unpaid holds are released automatically.</li>
    <li>Cancellations are allowed before departure; refunds are processed to the original method (simulated in this demo).</li>
    <li>Repeated failed logins lock the account for <?= LOCK_MINUTES ?> minutes for your protection.</li>
    <li>Your data is used only to provide booking services and is never sold to third parties.</li>
  </ol>
  <a class="btn-ghost" href="#">Close</a>
</div></div>
<?php include __DIR__ . '/includes/layouts/auth_footer.php'; ?>
