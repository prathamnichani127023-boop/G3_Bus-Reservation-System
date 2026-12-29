<?php
require __DIR__ . '/config/config.php';
// Logout only works through the POST button (with CSRF token) so other sites can't log you out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_check();
remember_clear($pdo);
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
session_start();                       // fresh, empty session just to carry the message
session_regenerate_id(true);
flash('success', 'You have been logged out securely.');
redirect('login.php');
