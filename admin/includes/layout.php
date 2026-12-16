<?php
/**
 * Admin layout helpers — header(), footer(), nav icon helper
 */
declare(strict_types=1);

function adminHead(string $title, string $activePage = ''): void {
    $user = $_SESSION['admin_username'] ?? 'admin';
    $initial = strtoupper($user[0]);
    $navItems = [
        ['href' => '/admin/index.php',       'label' => 'Dashboard',   'page' => 'dashboard', 'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><polyline points="9 22 9 12 15 12 15 22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'],
        ['href' => '/admin/submissions.php', 'label' => 'Submissions',  'page' => 'submissions','icon' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'],
        ['href' => '/admin/settings.php',    'label' => 'Settings',    'page' => 'settings',  'icon' => '<circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" fill="none" stroke="currentColor" stroke-width="1.8"/>'],
        ['href' => '/admin/security.php',    'label' => 'Security',    'page' => 'security',  'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'],
        ['href' => '/admin/profile.php',     'label' => 'My Profile',  'page' => 'profile',   'icon' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="7" r="4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'],
    ];
    echo '<!doctype html><html lang="en"><head>';
    echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . htmlspecialchars($title) . ' — GPI Admin</title>';
    echo '<meta name="robots" content="noindex, nofollow">';
    echo '<link rel="stylesheet" href="/admin/assets/admin.css">';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">';
    echo '</head><body>';
    echo '<div class="admin-shell">';
    // Sidebar
    echo '<aside class="sidebar">';
    echo '<div class="sidebar__logo"><strong>GPI Admin</strong><small>Gujarat Plyboard Industries</small></div>';
    echo '<nav class="sidebar__nav">';
    foreach ($navItems as $item) {
        $active = $activePage === $item['page'] ? ' is-active' : '';
        echo '<a href="' . $item['href'] . '" class="' . ltrim($active) . '">';
        echo '<svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">' . $item['icon'] . '</svg>';
        echo htmlspecialchars($item['label']);
        echo '</a>';
    }
    echo '</nav>';
    echo '<div class="sidebar__foot">';
    echo '<div>Logged in as <strong>' . htmlspecialchars($user) . '</strong></div>';
    echo '<a href="/admin/logout.php">Log out</a>';
    echo '</div>';
    echo '</aside>';
    // Main
    echo '<div class="main-area">';
    echo '<div class="topbar">';
    echo '<h1>' . htmlspecialchars($title) . '</h1>';
    echo '<div class="topbar__right">';
    echo '<a href="/" class="btn btn--ghost btn--sm" target="_blank">View site ↗</a>';
    echo '<div class="user-chip"><div class="avatar">' . htmlspecialchars($initial) . '</div>' . htmlspecialchars($user) . '</div>';
    echo '</div></div>';
    echo '<div class="page-body">';
}

function adminFoot(): void {
    echo '</div></div></div>'; // .page-body, .main-area, .admin-shell
    echo '</body></html>';
}

function flash(string $key = 'flash'): ?array {
    if (!empty($_SESSION[$key])) {
        $f = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $f;
    }
    return null;
}

function setFlash(string $type, string $msg, string $key = 'flash'): void {
    $_SESSION[$key] = ['type' => $type, 'msg' => $msg];
}

function renderFlash(?array $f): void {
    if (!$f) return;
    $t = htmlspecialchars($f['type'] ?? 'info');
    echo '<div class="alert alert--' . $t . '">' . $f['msg'] . '</div>';
}
