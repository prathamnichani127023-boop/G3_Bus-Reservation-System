<?php
require __DIR__ . '/../config/config.php';
require_user();
$me = current_user($pdo);
$errors = [];
$v = ['name' => $me['name'], 'mobile' => $me['phone'], 'gender' => $me['gender'], 'dob' => $me['dob'], 'address' => $me['address']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    if (!valid_name($v['name']))     $errors['name'] = 'Use letters only (2–60 characters).';
    if (!valid_mobile($v['mobile'])) $errors['mobile'] = 'Enter a valid 10-digit mobile number starting with 6–9.';
    if (!in_array($v['gender'], ['Male', 'Female', 'Other'], true)) $errors['gender'] = 'Select your gender.';
    if ($m = valid_dob($v['dob']))   $errors['dob'] = $m;
    if (strlen($v['address']) < 10 || strlen($v['address']) > 255) $errors['address'] = 'Address must be 10–255 characters.';
    if (!$errors) {
        $d = $pdo->prepare('SELECT id FROM users WHERE phone = ? AND id <> ?'); $d->execute([$v['mobile'], $me['id']]);
        if ($d->fetch()) $errors['mobile'] = 'This mobile number is already used by another account.';
    }
    $photoErr = null; $photo = save_profile_photo($_FILES['photo'] ?? null, $photoErr);
    if ($photoErr) $errors['photo'] = $photoErr;

    if (!$errors) {
        $mobileChanged = $v['mobile'] !== $me['phone'];
        $pdo->prepare('UPDATE users SET name=?, phone=?, gender=?, dob=?, address=?, photo=?, two_factor=?, mobile_verified=? WHERE id=?')
            ->execute([$v['name'], $v['mobile'], $v['gender'], $v['dob'], $v['address'], $photo ?: $me['photo'], empty($_POST['two_factor']) ? 0 : 1, $mobileChanged ? 0 : $me['mobile_verified'], $me['id']]);
        if ($photo) delete_photo($me['photo']);
        $_SESSION['user_name'] = $v['name'];
        flash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
    delete_photo($photo);
}
$pageTitle = 'Edit Profile';
include __DIR__ . '/../includes/layouts/header.php';
$maxDob = date('Y-m-d', strtotime('-' . MIN_AGE . ' years'));
$av = str_replace('class="avatar', 'id="avPrev" class="avatar', avatar($me['name'], $me['photo'], 'lg', $base));
?>
<div class="page-head"><div><h2>Edit profile</h2><p>Keep your details up to date.</p></div></div>
<form method="post" enctype="multipart/form-data" class="card" data-validate novalidate>
  <?= csrf_field() ?>
  <div class="profile-head" style="margin-bottom:22px">
    <label class="photo-edit" title="Change photo"><?= $av ?><span class="cam"><?= icon('camera', 16) ?></span>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="avPrev"></label>
    <div><strong style="font-size:1.2rem"><?= e($me['name']) ?></strong><div class="muted-t">@<?= e($me['username']) ?> · <?= e($me['email']) ?></div>
      <?= field_err($errors, 'photo') ?></div>
  </div>
  <div class="form-2">
    <?= app_input(['id' => 'name', 'name' => 'name', 'label' => 'Full Name', 'v' => 'name', 'value' => $v['name'], 'err' => $errors['name'] ?? '']) ?>
    <?= app_input(['id' => 'mobile', 'name' => 'mobile', 'type' => 'tel', 'label' => 'Mobile Number', 'v' => 'mobile', 'value' => $v['mobile'], 'err' => $errors['mobile'] ?? '', 'attrs' => 'maxlength="10" inputmode="numeric"']) ?>
    <div class="field"><label>Email (cannot be changed)</label><div class="ro"><?= e($me['email']) ?></div></div>
    <div class="field"><label>Username (cannot be changed)</label><div class="ro">@<?= e($me['username']) ?></div></div>
    <div class="field"><label for="gender">Gender</label>
      <select id="gender" name="gender" required><?php foreach (['Male', 'Female', 'Other'] as $g) echo '<option' . ($v['gender'] === $g ? ' selected' : '') . '>' . $g . '</option>'; ?></select><?= field_err($errors, 'gender') ?></div>
    <?= app_input(['id' => 'dob', 'name' => 'dob', 'type' => 'date', 'label' => 'Date of Birth', 'v' => 'dob', 'value' => $v['dob'], 'err' => $errors['dob'] ?? '', 'attrs' => 'max="' . $maxDob . '" data-minage="' . MIN_AGE . '"']) ?>
  </div>
  <div class="field <?= isset($errors['address']) ? 'err' : '' ?>"><label for="address">Address</label>
    <textarea id="address" name="address" data-v="address" maxlength="255" required><?= e($v['address']) ?></textarea><?= field_err($errors, 'address') ?></div>
  <div class="switch-row" style="margin-bottom:20px">
    <div><strong>Two-factor authentication</strong><div class="muted-t">Ask for an OTP every time you log in.</div></div>
    <input type="checkbox" class="switch" name="two_factor" value="1" <?= $me['two_factor'] ? 'checked' : '' ?> aria-label="Two-factor authentication">
  </div>
  <button class="btn">Save changes</button>
</form>
<?php include __DIR__ . '/../includes/layouts/footer.php'; ?>
