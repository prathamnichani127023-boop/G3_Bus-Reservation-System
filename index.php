<?php
require __DIR__ . '/config/config.php';
// The site opens on the login page; only register/login screens are public.
if (!empty($_SESSION['admin_id'])) redirect('admin/dashboard.php');
if (!empty($_SESSION['user_id']))  redirect('user/dashboard.php');
redirect('login.php');
