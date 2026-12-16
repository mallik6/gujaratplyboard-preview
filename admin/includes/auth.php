<?php
/**
 * Authentication helpers — session, rate limiting, IP lockout
 */
declare(strict_types=1);

const MAX_ATTEMPTS   = 5;    // attempts before full block
const WARN_AT        = 3;    // start warning after this many failures
const LOCKOUT_HOURS  = 48;   // block duration
const ATTEMPT_WINDOW = 3600; // seconds: attempts counted within this window (1 h)

function startAdminSession(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('gpi_admin');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/admin',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function requireAuth(): void {
    startAdminSession();
    if (empty($_SESSION['admin_id'])) {
        header('Location: /admin/login.php');
        exit;
    }
    // Regenerate session ID periodically
    if (empty($_SESSION['last_regen']) || time() - $_SESSION['last_regen'] > 300) {
        session_regenerate_id(true);
        $_SESSION['last_regen'] = time();
    }
}

function isLoggedIn(): bool {
    startAdminSession();
    return !empty($_SESSION['admin_id']);
}

function logIn(PDO $db, string $username, string $password): array {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    // Check if IP is blocked
    $block = $db->prepare('SELECT blocked_until FROM blocked_ips WHERE ip=?');
    $block->execute([$ip]);
    $row = $block->fetch();
    if ($row && $row['blocked_until'] > time()) {
        $remaining = ceil(($row['blocked_until'] - time()) / 3600);
        return ['ok' => false, 'blocked' => true, 'message' => "This IP is blocked for $remaining more hour(s) due to too many failed login attempts."];
    }

    // Count recent failed attempts for this IP
    $since = time() - ATTEMPT_WINDOW;
    $countStmt = $db->prepare(
        'SELECT COUNT(*) FROM login_attempts WHERE ip=? AND success=0 AND attempted_at>?'
    );
    $countStmt->execute([$ip, $since]);
    $failures = (int)$countStmt->fetchColumn();

    if ($failures >= MAX_ATTEMPTS) {
        // Block the IP for 48 hours
        $until = time() + (LOCKOUT_HOURS * 3600);
        $db->prepare('INSERT OR REPLACE INTO blocked_ips (ip, blocked_at, blocked_until) VALUES (?,?,?)')
           ->execute([$ip, time(), $until]);
        return ['ok' => false, 'blocked' => true, 'message' => "Too many failed attempts. This IP has been blocked for " . LOCKOUT_HOURS . " hours."];
    }

    // Verify credentials
    $userRow = $db->prepare('SELECT id, password_hash FROM users WHERE username=?');
    $userRow->execute([$username]);
    $user = $userRow->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        // Record failed attempt
        $db->prepare('INSERT INTO login_attempts (ip, attempted_at, success) VALUES (?,?,0)')
           ->execute([$ip, time()]);

        // Recount after recording
        $countStmt->execute([$ip, $since]);
        $failures = (int)$countStmt->fetchColumn();

        $remaining = MAX_ATTEMPTS - $failures;

        if ($failures >= MAX_ATTEMPTS) {
            $until = time() + (LOCKOUT_HOURS * 3600);
            $db->prepare('INSERT OR REPLACE INTO blocked_ips (ip, blocked_at, blocked_until) VALUES (?,?,?)')
               ->execute([$ip, time(), $until]);
            return ['ok' => false, 'blocked' => true, 'message' => "Too many failed attempts. This IP has been blocked for " . LOCKOUT_HOURS . " hours."];
        }

        if ($remaining === 1) {
            $msg = "Incorrect username or password. <strong>1 attempt left</strong> before your IP is blocked for " . LOCKOUT_HOURS . " hours.";
        } elseif ($failures >= WARN_AT) {
            $msg = "Incorrect username or password. $remaining attempts remaining before your IP is blocked.";
        } else {
            $msg = "Incorrect username or password.";
        }
        return ['ok' => false, 'blocked' => false, 'message' => $msg];
    }

    // Success — record and start session
    $db->prepare('INSERT INTO login_attempts (ip, attempted_at, success) VALUES (?,?,1)')
       ->execute([$ip, time()]);

    startAdminSession();
    session_regenerate_id(true);
    $_SESSION['admin_id']       = $user['id'];
    $_SESSION['admin_username'] = $username;
    $_SESSION['last_regen']     = time();

    return ['ok' => true];
}

function logOut(): void {
    startAdminSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function currentUsername(): string {
    return $_SESSION['admin_username'] ?? 'admin';
}

function getBlockedIps(PDO $db): array {
    return $db->query('SELECT ip, blocked_at, blocked_until FROM blocked_ips WHERE blocked_until > ' . time() . ' ORDER BY blocked_at DESC')->fetchAll();
}

function unblockIp(PDO $db, string $ip): void {
    $db->prepare('DELETE FROM blocked_ips WHERE ip=?')->execute([$ip]);
    $db->prepare('DELETE FROM login_attempts WHERE ip=?')->execute([$ip]);
}
