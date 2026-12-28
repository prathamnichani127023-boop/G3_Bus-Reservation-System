<?php
// ---- Database settings: change these to match your MySQL/XAMPP setup ----
const DB_HOST = 'localhost';
const DB_NAME = 'bus_reservation';
const DB_USER = 'root';
const DB_PASS = '';

// ---- Booking rules ----
const HOLD_MINUTES = 10;            // unpaid seats are released after this many minutes
const MAX_SEATS_PER_BOOKING = 6;

// ---- Security rules ----
const MAX_LOGIN_ATTEMPTS = 5;       // wrong passwords before the account is locked
const LOCK_MINUTES = 15;            // how long the lock lasts
const SESSION_IDLE_MINUTES = 30;    // auto-logout after this much inactivity
const REMEMBER_DAYS = 30;           // "Remember me" cookie lifetime
const MIN_AGE = 18;                 // minimum age at registration
const OTP_TTL = 300;                // OTP validity in seconds
const OTP_MAX_TRIES = 5;
const OTP_RESEND_WAIT = 30;         // seconds before "Resend OTP" works
// Demo mode: no SMS/e-mail gateway is connected, so the OTP is shown on screen.
// For a real deployment set this to false and plug a sender into otp_start() in includes/functions.php.
const OTP_DEMO = true;

date_default_timezone_set('Asia/Kolkata');

// Hardened session cookie + basic security headers
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+05:30'");
} catch (PDOException $e) {
    die('Database connection failed. Check config.php and make sure you imported database.sql.');
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// ---- Session management: idle timeout, then "remember me" auto-login ----
if (!empty($_SESSION['user_id']) || !empty($_SESSION['admin_id'])) {
    if (time() - ($_SESSION['last_activity'] ?? time()) > SESSION_IDLE_MINUTES * 60) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('info', 'You were logged out after ' . SESSION_IDLE_MINUTES . ' minutes of inactivity.');
    } else {
        $_SESSION['last_activity'] = time();
    }
}
remember_autologin($pdo);
