<?php
// Signed-in ADMIN layout (sidebar). No top bar, no "Admin:" label, no "View site" link.
require_once __DIR__ . '/../forms.php';
require_once __DIR__ . '/shell.php';
$base = '../';
shell_start([
    'base' => '../', 'dir' => '', 'home' => 'dashboard.php', 'sub' => 'Admin Panel',
    'title' => $pageTitle ?? 'Admin', 'acct' => current_admin($pdo), 'cur' => basename($_SERVER['SCRIPT_NAME']),
    'nav' => [
        'dashboard.php' => ['grid',     'Dashboard', []],
        'buses.php'     => ['bus',      'Buses',     []],
        'routes.php'    => ['route',    'Routes',    []],
    ],
    'profile_links' => ['profile.php' => ['edit', 'Edit Profile'], 'change_password.php' => ['key', 'Password']],
]);
