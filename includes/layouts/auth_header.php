<?php require_once __DIR__ . '/../forms.php'; $base = $base ?? ''; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'BusBook') ?> · BusBook</title>
<link rel="stylesheet" href="<?= $base ?>assets/auth.css">
</head>
<body class="auth-body">
<div class="auth">
  <section class="auth-hero">
    <a class="brand" href="login.php"><span class="logo"><?= icon('bus', 24) ?></span> BusBook</a>
    <div>
      <h1>Travel smarter.<br><span>Book in seconds.</span></h1>
      <p>Search routes, pick your exact seat and get an instant e-ticket — protected by verified accounts and secure sign-in.</p>
      <ul class="feat">
        <li><span class="fi"><?= icon('shield', 18) ?></span> OTP, CAPTCHA &amp; account lock protection</li>
        <li><span class="fi"><?= icon('bus', 18) ?></span> Live seat map with real-time availability</li>
        <li><span class="fi"><?= icon('ticket', 18) ?></span> Printable e-tickets &amp; easy cancellation</li>
      </ul>
      <div class="road"></div>
    </div>
    <div class="hero-foot">© <?= date('Y') ?> BusBook · Bus Reservation System</div>
    <span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span>
  </section>
  <section class="auth-panel">
    <div class="auth-card<?= !empty($authWide) ? ' wide' : '' ?>">
<?php show_flash(); ?>
