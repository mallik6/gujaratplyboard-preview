<?php
/**
 * Database bootstrap — SQLite via PDO
 * Creates the schema on first run.
 */
declare(strict_types=1);

function getDb(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    $dir = __DIR__ . '/../data';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    $file = $dir . '/gpi.db';
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('PRAGMA foreign_keys=ON');
    installSchema($pdo);
    return $pdo;
}

function installSchema(PDO $db): void {
    $db->exec("
        CREATE TABLE IF NOT EXISTS users (
            id            INTEGER PRIMARY KEY,
            username      TEXT    NOT NULL UNIQUE,
            password_hash TEXT    NOT NULL,
            created_at    INTEGER NOT NULL DEFAULT (strftime('%s','now'))
        );

        CREATE TABLE IF NOT EXISTS login_attempts (
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            ip           TEXT    NOT NULL,
            attempted_at INTEGER NOT NULL,
            success      INTEGER NOT NULL DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS blocked_ips (
            ip           TEXT    PRIMARY KEY,
            blocked_at   INTEGER NOT NULL,
            blocked_until INTEGER NOT NULL
        );

        CREATE TABLE IF NOT EXISTS submissions (
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            type         TEXT    NOT NULL DEFAULT 'enquiry',
            name         TEXT,
            firm         TEXT,
            phone        TEXT,
            email        TEXT,
            city         TEXT,
            product      TEXT,
            quantity     TEXT,
            message      TEXT,
            subject      TEXT,
            submitted_at INTEGER NOT NULL,
            ip           TEXT,
            is_read      INTEGER NOT NULL DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS settings (
            key   TEXT PRIMARY KEY,
            value TEXT
        );
    ");

    // Seed default admin if none exists
    $count = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        $hash = password_hash('admin@GPI2024', PASSWORD_BCRYPT);
        $db->prepare('INSERT INTO users (username, password_hash) VALUES (?,?)')
           ->execute(['admin', $hash]);
    }

    // Seed default settings
    $defaults = [
        'notify_email'      => 'info@gujaratplyboard.com',
        'smtp_host'         => '',
        'smtp_port'         => '587',
        'smtp_user'         => '',
        'smtp_pass'         => '',
        'smtp_from_name'    => 'Gujarat Plyboard Website',
        'smtp_from_email'   => 'noreply@gujaratplyboard.com',
        'smtp_encryption'   => 'tls',
        'site_phone'        => '+91 98795 33612',
        'site_email'        => 'info@gujaratplyboard.com',
        'social_facebook'   => 'https://www.facebook.com/SwarnimDoor',
        'social_twitter'    => 'https://twitter.com/GujartPlyboardI',
        'social_instagram'  => '',
    ];
    $ins = $db->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?,?)');
    foreach ($defaults as $k => $v) {
        $ins->execute([$k, $v]);
    }
}

function getSetting(PDO $db, string $key, string $default = ''): string {
    $row = $db->prepare('SELECT value FROM settings WHERE key=?');
    $row->execute([$key]);
    $r = $row->fetchColumn();
    return $r !== false ? (string)$r : $default;
}

function getSettings(PDO $db): array {
    $rows = $db->query('SELECT key, value FROM settings')->fetchAll();
    $out = [];
    foreach ($rows as $r) $out[$r['key']] = $r['value'];
    return $out;
}

function saveSetting(PDO $db, string $key, string $value): void {
    $db->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?,?)')
       ->execute([$key, $value]);
}
