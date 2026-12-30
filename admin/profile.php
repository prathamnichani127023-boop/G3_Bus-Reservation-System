<?php
require __DIR__ . '/../config/config.php';
require_admin();
$me = current_admin($pdo);
$errors = [];
$v = ['name' => $me['name'], 'email' => $me['email'], 'mobile' => $me['mobile']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $v['email'] = strtolower($v['email']);
    if (!valid_name($v['name']))     $errors['name'] = 'Use letters only (2–60 characters).';
    if (!valid_email($v['email']))   $errors['email'] = 'Enter a valid email address.';
    if (!valid_mobile($v['mobile'])) $errors['mobile'] = 'Enter a valid 10-digit mobile number starting with 6–9.';
    if (!$errors) {
        $d = $pdo->prepare('SELECT id FROM admin WHERE email = ? AND id <> ?'); $d->execute([$v['email'], $me['id']]);
        if ($d->fetch()) $errors['email'] = 'This email is already used by another admin.';
    }
    $photoErr = null; $photo = save_profile_photo($_FILES['photo'] ?? null, $photoErr);
    if ($photoErr) $errors['photo'] = $photoErr;
    if (!$errors) {
        $pdo->prepare('UPDATE admin SET name=?, email=?, mobile=?, photo=?, two_factor=? WHERE id=?')
            ->execute([$v['name'], $v['email'], $v['mobile'], $photo ?: $me['photo'], empty($_POST['two_factor']) ? 0 : 1, $me['id']]);
        if ($photo) delete_photo($me['photo']);
        $_SESSION['admin_name'] = $v['name'];
        flash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
    delete_photo($photo);
}
$pageTitle = 'Edit Profile';
include __DIR__ . '/../includes/layouts/admin_header.php';
$av = str_replace('class="avatar', 'id="avPrev" class="avatar', avatar($me['name'], $me['photo'], 'lg', '../'));
?>
<div class="page-head"><div><h2>Edit profile</h2><p>Update your admin profile details.</p></div></div>
<form method="post" enctype="multipart/form-data" class="card" data-validate novalidate>
  <?= csrf_field() ?>
  <div class="profile-head" style="margin-bottom:22px">
    <label class="photo-edit" title="Change photo"><?= $av ?><span class="cam"><?= icon('camera', 16) ?></span>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-preview="avPrev"></label>
    <div><strong style="font-size:1.2rem"><?= e($me['name']) ?></strong><div class="muted-t">Username: <?= e($me['username']) ?></div>
      <?= field_err($errors, 'photo') ?></div>
  </div>
  <div class="form-2">
    <?= app_input(['id' => 'name', 'name' => 'name', 'label' => 'Admin Name', 'v' => 'name', 'value' => $v['name'], 'err' => $errors['name'] ?? '']) ?>
    <?= app_input(['id' => 'email', 'name' => 'email', 'type' => 'email', 'label' => 'Email Address', 'v' => 'email', 'value' => $v['email'], 'err' => $errors['email'] ?? '']) ?>
    <?= app_input(['id' => 'mobile', 'name' => 'mobile', 'type' => 'tel', 'label' => 'Mobile Number', 'v' => 'mobile', 'value' => $v['mobile'], 'err' => $errors['mobile'] ?? '', 'attrs' => 'maxlength="10" inputmode="numeric"']) ?>
  </div>
  <div class="switch-row" style="margin-bottom:20px">
    <div><strong>Two-factor authentication</strong><div class="muted-t">Ask for an OTP every time you log in.</div></div>
    <input type="checkbox" class="switch" name="two_factor" value="1" <?= $me['two_factor'] ? 'checked' : '' ?> aria-label="Two-factor authentication">
  </div>
  <button class="btn">Save changes</button>
</form>
<?php include __DIR__ . '/../includes/layouts/admin_footer.php'; ?>
