<?php
/* =====  Accounts, lock-out, sessions and "remember me"  ===== */

function acct_table(string $role): string { return $role === 'admin' ? 'admin' : 'users'; }

function current_user(PDO $pdo): ?array {
    static $cache = [];
    $id = (int)($_SESSION['user_id'] ?? 0);
    if (!$id) return null;
    if (!array_key_exists($id, $cache)) {
        $st = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$id]);
        $cache[$id] = $st->fetch() ?: null;
    }
    return $cache[$id];
}
function current_admin(PDO $pdo): ?array {
    static $cache = [];
    $id = (int)($_SESSION['admin_id'] ?? 0);
    if (!$id) return null;
    if (!array_key_exists($id, $cache)) {
        $st = $pdo->prepare('SELECT * FROM admin WHERE id = ?'); $st->execute([$id]);
        $cache[$id] = $st->fetch() ?: null;
    }
    return $cache[$id];
}

/** Find an account by e-mail or username (case-insensitive). */
function find_account(PDO $pdo, string $role, string $ident): ?array {
    $t = acct_table($role);
    $st = $pdo->prepare("SELECT * FROM $t WHERE email = ? OR username = ? LIMIT 1");
    $st->execute([$ident, $ident]);
    return $st->fetch() ?: null;
}

/* ----- brute-force protection ----- */
function lock_minutes_left(array $a): int {
    if (empty($a['locked_until'])) return 0;
    $t = strtotime($a['locked_until']) - time();
    return $t > 0 ? (int)ceil($t / 60) : 0;
}
/** Clears an expired lock. Returns the fresh account row. */
function release_expired_lock(PDO $pdo, string $role, array $a): array {
    if (!empty($a['locked_until']) && lock_minutes_left($a) === 0) {
        $pdo->prepare('UPDATE ' . acct_table($role) . ' SET failed_attempts = 0, locked_until = NULL WHERE id = ?')->execute([$a['id']]);
        $a['failed_attempts'] = 0; $a['locked_until'] = null;
    }
    return $a;
}
/** Record a wrong password. Returns attempts remaining (0 = account just got locked). */
function register_failed_login(PDO $pdo, string $role, array $a): int {
    $n = (int)$a['failed_attempts'] + 1;
    $t = acct_table($role);
    if ($n >= MAX_LOGIN_ATTEMPTS) {
        $pdo->prepare("UPDATE $t SET failed_attempts = 0, locked_until = ? WHERE id = ?")
            ->execute([date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60), $a['id']]);
        return 0;
    }
    $pdo->prepare("UPDATE $t SET failed_attempts = ? WHERE id = ?")->execute([$n, $a['id']]);
    return MAX_LOGIN_ATTEMPTS - $n;
}

/* ----- sessions ----- */
function finalize_login(PDO $pdo, string $role, array $a, bool $remember = false): void {
    session_regenerate_id(true);                         // prevents session fixation
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['otp'], $_SESSION['captcha']);
    if ($role === 'admin') { $_SESSION['admin_id'] = (int)$a['id']; $_SESSION['admin_name'] = $a['name']; }
    else                   { $_SESSION['user_id']  = (int)$a['id']; $_SESSION['user_name']  = $a['name']; }
    $_SESSION['last_activity'] = time();
    $pdo->prepare('UPDATE ' . acct_table($role) . ' SET failed_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?')->execute([$a['id']]);
    if ($remember) remember_issue($pdo, $role, (int)$a['id']);
}

function remember_cookie(string $value, int $expires): void {
    setcookie('bb_remember', $value, ['expires' => $expires, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
}
function remember_issue(PDO $pdo, string $role, int $id): void {
    $sel = bin2hex(random_bytes(9)); $val = bin2hex(random_bytes(32));
    $exp = time() + REMEMBER_DAYS * 86400;
    $pdo->prepare('INSERT INTO remember_tokens (role, account_id, selector, validator_hash, expires_at) VALUES (?,?,?,?,?)')
        ->execute([$role, $id, $sel, hash('sha256', $val), date('Y-m-d H:i:s', $exp)]);
    remember_cookie("$sel:$val", $exp);
}
function remember_autologin(PDO $pdo): void {
    if (!empty($_SESSION['user_id']) || !empty($_SESSION['admin_id'])) return;
    $parts = explode(':', $_COOKIE['bb_remember'] ?? '');
    if (count($parts) !== 2) return;
    [$sel, $val] = $parts;
    $st = $pdo->prepare('SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()');
    $st->execute([$sel]);
    $t = $st->fetch();
    if (!$t || !hash_equals($t['validator_hash'], hash('sha256', $val))) { remember_cookie('', time() - 3600); return; }
    $pdo->prepare('DELETE FROM remember_tokens WHERE id = ?')->execute([$t['id']]);   // rotate: token is single use
    $a = $pdo->prepare('SELECT * FROM ' . acct_table($t['role']) . ' WHERE id = ?');
    $a->execute([$t['account_id']]);
    $a = $a->fetch();
    if ($a && lock_minutes_left($a) === 0) finalize_login($pdo, $t['role'], $a, true);
}
function remember_clear(PDO $pdo): void {
    $parts = explode(':', $_COOKIE['bb_remember'] ?? '');
    if (count($parts) === 2) $pdo->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([$parts[0]]);
    remember_cookie('', time() - 3600);
}
/** Sign out everywhere for this account (used after a password change/reset). */
function remember_revoke_all(PDO $pdo, string $role, int $id): void {
    $pdo->prepare('DELETE FROM remember_tokens WHERE role = ? AND account_id = ?')->execute([$role, $id]);
}

/** Shared "change password" logic for users and admin. Returns error array (empty = success). */
function change_password(PDO $pdo, string $role, array $acct, array $post): array {
    $err = [];
    if (!password_verify($post['current'] ?? '', $acct['password'])) $err['current'] = 'Current password is incorrect.';
    if ($m = password_error($post['new'] ?? '')) $err['new'] = $m;
    elseif (($post['new'] ?? '') === ($post['current'] ?? '')) $err['new'] = 'New password must be different from the current one.';
    if (($post['new'] ?? '') !== ($post['confirm'] ?? '')) $err['confirm'] = 'Passwords do not match.';
    if (!$err) {
        $pdo->prepare('UPDATE ' . acct_table($role) . ' SET password = ? WHERE id = ?')
            ->execute([password_hash($post['new'], PASSWORD_DEFAULT), $acct['id']]);
        remember_revoke_all($pdo, $role, (int)$acct['id']);
        session_regenerate_id(true);
    }
    return $err;
}
