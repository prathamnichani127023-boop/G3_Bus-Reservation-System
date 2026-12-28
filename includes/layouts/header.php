<?php
// Signed-in USER layout (sidebar). Public pages use auth_header.php instead.
require_once __DIR__ . '/../forms.php';
require_once __DIR__ . '/shell.php';
$base = '../';
shell_start([
    'base' => '../', 'dir' => '', 'home' => 'dashboard.php', 'sub' => 'Passenger',
    'title' => $pageTitle ?? 'BusBook', 'acct' => current_user($pdo), 'cur' => basename($_SERVER['SCRIPT_NAME']),
    'nav' => [
        'dashboard.php' => ['grid',   'Dashboard',    []],
        'search.php'    => ['search', 'Search Buses', []],
    ],
    'profile_links' => ['profile.php' => ['edit', 'Edit Profile'], 'change_password.php' => ['key', 'Password']],
]);
