<?php
require_once __DIR__ . '/icons.php';

/** Escape output */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): void { header("Location: $url"); exit; }
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }

function show_flash(): void {
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) echo '<div class="alert ' . e($t) . '" role="alert">' . e($m) . '</div>';
    unset($_SESSION['flash']);
}

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Invalid or expired form. Go back, refresh and try again.');
    }
}

/* ---------- Page guards ---------- */
function require_user(): void {
    global $pdo;
    if (empty($_SESSION['user_id']) || !current_user($pdo)) {
        unset($_SESSION['user_id'], $_SESSION['user_name']);
        flash('error', 'Please log in to continue.');
        redirect('../login.php?next=' . urlencode(basename($_SERVER['REQUEST_URI'])));
    }
}
function require_admin(): void {
    global $pdo;
    if (empty($_SESSION['admin_id']) || !current_admin($pdo)) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name']);
        flash('error', 'Please log in as admin to continue.');
        redirect('../login.php');
    }
}

/* ---------- Seat availability ---------- */
function active_booking_sql(string $alias = 'k'): string {
    return "($alias.status = 'Confirmed' OR ($alias.status = 'Pending' AND $alias.booked_at > NOW() - INTERVAL " . HOLD_MINUTES . " MINUTE))";
}
function get_booked_seats(PDO $pdo, int $scheduleId): array {
    $st = $pdo->prepare("SELECT p.seat_no FROM passengers p JOIN bookings k ON k.id = p.booking_id
                         WHERE k.schedule_id = ? AND " . active_booking_sql('k'));
    $st->execute([$scheduleId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}
function generate_pnr(): string { return strtoupper(substr(bin2hex(random_bytes(5)), 0, 10)); }
function money($v): string { return '₹' . number_format((float)$v, 2); }
function fmt_time(string $t): string { return date('h:i A', strtotime($t)); }
function fmt_date(string $d): string { return date('d M Y', strtotime($d)); }

/* ---------- Avatars / uploads ---------- */
function avatar(string $name, ?string $photo, string $size = 'md', string $base = ''): string {
    if ($photo && is_file(__DIR__ . '/../uploads/profiles/' . basename($photo))) {
        return '<img class="avatar ' . e($size) . '" src="' . e($base) . 'uploads/profiles/' . e(basename($photo)) . '" alt="">';
    }
    $n = trim($name);
    $i = $n === '' ? '?' : (function_exists('mb_substr') ? mb_strtoupper(mb_substr($n, 0, 1)) : strtoupper($n[0]));
    return '<span class="avatar ' . e($size) . '">' . e($i) . '</span>';
}

/** Validate + store an uploaded profile photo. Returns stored file name, or null (check $err). */
function save_profile_photo(?array $f, ?string &$err): ?string {
    $err = null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] === UPLOAD_ERR_OK && (int)$f['size'] === 0) return null;   // empty file field = no photo chosen
    if ($f['error'] !== UPLOAD_ERR_OK) { $err = 'Photo upload failed. Try a smaller image.'; return null; }
    if ($f['size'] > 2 * 1024 * 1024) { $err = 'Photo must be 2 MB or smaller.'; return null; }
    $info = @getimagesize($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext) { $err = 'Photo must be a JPG, PNG or WEBP image.'; return null; }
    $dir = __DIR__ . '/../uploads/profiles/';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = bin2hex(random_bytes(12)) . '.' . $ext;   // random name, never the user's file name
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) { $err = 'Could not save the photo.'; return null; }
    return $name;
}
function delete_photo(?string $name): void {
    if ($name) { $p = __DIR__ . '/../uploads/profiles/' . basename($name); if (is_file($p)) @unlink($p); }
}

/* ---------- Validation (same rules as assets/app.js) ---------- */
function valid_name(string $v): bool     { return (bool)preg_match("/^[A-Za-z][A-Za-z .'-]{1,59}$/", $v); }
function valid_username(string $v): bool { return (bool)preg_match('/^[A-Za-z][A-Za-z0-9_]{3,19}$/', $v); }
function valid_mobile(string $v): bool   { return (bool)preg_match('/^[6-9][0-9]{9}$/', $v); }
function valid_email(string $v): bool    { return (bool)filter_var($v, FILTER_VALIDATE_EMAIL) && strlen($v) <= 120; }
function valid_dob(string $v): ?string {
    $d = DateTime::createFromFormat('Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) return 'Enter a valid date of birth.';
    if ($d > new DateTime('-' . MIN_AGE . ' years')) return 'You must be at least ' . MIN_AGE . ' years old.';
    if ($d < new DateTime('1900-01-01')) return 'Enter a valid date of birth.';
    return null;
}
function password_error(string $p): ?string {
    if (strlen($p) < 8 || !preg_match('/[a-z]/', $p) || !preg_match('/[A-Z]/', $p) || !preg_match('/\d/', $p))
        return 'Password needs at least 8 characters with an uppercase letter, a lowercase letter and a number.';
    return null;
}
function field_err(array $errors, string $k): string {
    return isset($errors[$k]) ? '<small class="msg show">' . e($errors[$k]) . '</small>' : '<small class="msg"></small>';
}

/* ---------- CAPTCHA (arithmetic, single use, 10 min) ---------- */
function captcha_question(bool $fresh = false): string {
    if ($fresh || empty($_SESSION['captcha'])) {
        $op = random_int(0, 2);
        if ($op === 0)      { $a = random_int(2, 15); $b = random_int(1, 9); $ans = $a + $b; $q = "$a + $b"; }
        elseif ($op === 1)  { $a = random_int(8, 20); $b = random_int(1, 7); $ans = $a - $b; $q = "$a − $b"; }
        else                { $a = random_int(2, 9);  $b = random_int(2, 9); $ans = $a * $b; $q = "$a × $b"; }
        $_SESSION['captcha'] = ['q' => $q, 'a' => $ans, 't' => time()];
    }
    return $_SESSION['captcha']['q'];
}
function captcha_verify(string $in): bool {
    $c = $_SESSION['captcha'] ?? null;
    unset($_SESSION['captcha']);                      // single use
    $in = trim($in);
    return $c && time() - $c['t'] < 600 && preg_match('/^-?\d+$/', $in) && (int)$in === $c['a'];
}
function captcha_widget(string $error = ''): string {
    return '<div class="field-block"><span class="lbl">Security verification</span>
      <div class="captcha">
        <div class="cq" id="cq" aria-label="CAPTCHA question">' . e(captcha_question()) . ' = ?</div>
        <button type="button" class="icon-btn" data-captcha-refresh title="New question" aria-label="New question">' . icon('refresh', 18) . '</button>
        <input name="captcha" inputmode="numeric" autocomplete="off" placeholder="Answer" data-v="captcha" aria-label="CAPTCHA answer">
      </div>' . ($error ? '<small class="msg show">' . e($error) . '</small>' : '<small class="msg"></small>') . '</div>';
}

/* ---------- OTP (demo delivery) ---------- */
function mask_email(string $e): string {
    [$u, $d] = explode('@', $e) + ['', ''];
    return substr($u, 0, 1) . str_repeat('•', max(2, strlen($u) - 1)) . '@' . $d;
}
function mask_mobile(string $m): string { return '+91 ' . substr($m, 0, 2) . '••••' . substr($m, -2); }

/** Create a 6-digit OTP for an action ('register' | 'login2fa' | 'reset'). */
function otp_start(string $purpose, array $data, string $email, string $mobile): void {
    $_SESSION['otp'] = [
        'purpose' => $purpose, 'code' => sprintf('%06d', random_int(0, 999999)),
        'exp' => time() + OTP_TTL, 'sent' => time(), 'tries' => 0,
        'data' => $data, 'email' => $email, 'mobile' => $mobile,
    ];
    // Real deployment: send $_SESSION['otp']['code'] to $email (mail()/SMTP) and $mobile (SMS gateway) here.
}
