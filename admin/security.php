<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$db = getDb();

// Unblock IP action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['unblock_ip'])) {
    $ip = $_POST['unblock_ip'];
    unblockIp($db, $ip);
    setFlash('ok', "IP <code>$ip</code> has been unblocked.");
    header('Location: /admin/security.php');
    exit;
}

// Clear all old attempts
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_attempts'])) {
    $db->exec('DELETE FROM login_attempts WHERE attempted_at < ' . (time() - 86400));
    setFlash('ok', 'Old login attempts cleared.');
    header('Location: /admin/security.php');
    exit;
}

$blocked = getBlockedIps($db);

// Recent login attempts
$attempts = $db->query(
    "SELECT ip, success, attempted_at FROM login_attempts ORDER BY attempted_at DESC LIMIT 50"
)->fetchAll();

// Failed attempts by IP (last 24h)
$failuresByIp = $db->query(
    "SELECT ip, COUNT(*) as cnt FROM login_attempts WHERE success=0 AND attempted_at > " . (time() - 86400) . " GROUP BY ip ORDER BY cnt DESC LIMIT 20"
)->fetchAll();

adminHead('Security', 'security');
$f = flash(); renderFlash($f);
?>

<div class="stats-row">
  <div class="stat-tile <?= count($blocked) > 0 ? 'stat-tile--warn' : '' ?>">
    <div class="stat-tile__label">Blocked IPs</div>
    <div class="stat-tile__value"><?= count($blocked) ?></div>
  </div>
  <div class="stat-tile">
    <div class="stat-tile__label">Total Attempts</div>
    <div class="stat-tile__value"><?= count($attempts) ?></div>
  </div>
</div>

<div class="card" style="margin-bottom:20px">
  <div class="card__head">
    <h2>🚫 Blocked IPs</h2>
    <?php if (count($blocked)): ?>
    <span class="card__badge"><?= count($blocked) ?></span>
    <?php endif; ?>
  </div>
  <?php if (!$blocked): ?>
  <div class="card__body"><p class="td-muted">No IPs are currently blocked.</p></div>
  <?php else: ?>
  <div class="tbl-wrap">
    <table>
      <thead>
        <tr><th>IP Address</th><th>Blocked At</th><th>Blocked Until</th><th>Remaining</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($blocked as $row): ?>
        <tr>
          <td><code><?= htmlspecialchars($row['ip']) ?></code></td>
          <td><?= date('d M Y, H:i', (int)$row['blocked_at']) ?></td>
          <td><?= date('d M Y, H:i', (int)$row['blocked_until']) ?></td>
          <td><?= ceil(($row['blocked_until'] - time()) / 3600) ?>h remaining</td>
          <td>
            <form method="POST" style="display:inline" onsubmit="return confirm('Unblock this IP?')">
              <input type="hidden" name="unblock_ip" value="<?= htmlspecialchars($row['ip']) ?>">
              <button type="submit" class="btn btn--ghost btn--sm">Unblock</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<div class="card" style="margin-bottom:20px">
  <div class="card__head"><h2>📊 Failed Attempts (Last 24h)</h2></div>
  <?php if (!$failuresByIp): ?>
  <div class="card__body"><p class="td-muted">No failed attempts in the last 24 hours.</p></div>
  <?php else: ?>
  <div class="tbl-wrap">
    <table>
      <thead><tr><th>IP Address</th><th>Failed Attempts</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($failuresByIp as $row): ?>
        <?php $isBlocked = !empty(array_filter($blocked, fn($b) => $b['ip'] === $row['ip'])); ?>
        <tr>
          <td><code><?= htmlspecialchars($row['ip']) ?></code></td>
          <td><?= $row['cnt'] ?></td>
          <td>
            <?php if ($isBlocked): ?>
            <span class="badge badge--new">Blocked</span>
            <?php elseif ($row['cnt'] >= 3): ?>
            <span class="badge badge--dealer">Warning</span>
            <?php else: ?>
            <span class="badge badge--read">OK</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card__head"><h2>🕐 Recent Login Attempts</h2></div>
  <div class="tbl-wrap">
    <?php if (!$attempts): ?>
    <div class="card__body"><p class="td-muted">No login attempts on record.</p></div>
    <?php else: ?>
    <table>
      <thead><tr><th>IP</th><th>Time</th><th>Result</th></tr></thead>
      <tbody>
        <?php foreach ($attempts as $a): ?>
        <tr>
          <td><code><?= htmlspecialchars($a['ip']) ?></code></td>
          <td class="td-muted"><?= date('d M Y, H:i:s', (int)$a['attempted_at']) ?></td>
          <td>
            <?php if ($a['success']): ?>
            <span class="badge badge--enquiry">✓ Success</span>
            <?php else: ?>
            <span class="badge badge--new">✗ Failed</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<div class="btn-row">
  <form method="POST" onsubmit="return confirm('Clear all login attempts older than 24h?')">
    <input type="hidden" name="clear_attempts" value="1">
    <button type="submit" class="btn btn--danger btn--sm">Clear old attempts</button>
  </form>
</div>

<div class="card" style="margin-top:20px">
  <div class="card__head"><h2>🔐 Security Policy</h2></div>
  <div class="card__body" style="font-size:.88rem">
    <ul style="margin:0;padding-left:20px;line-height:2">
      <li>After <strong>3 failed</strong> login attempts: warning message shown</li>
      <li>After <strong>4 failed</strong> attempts: "1 attempt left" warning</li>
      <li>After <strong>5 failed</strong> attempts: IP blocked for <strong>48 hours</strong></li>
      <li>Attempts are counted within a 1-hour rolling window</li>
      <li>Blocked IPs can be manually unblocked from this page</li>
      <li>Session cookies are HttpOnly, SameSite=Strict, and Secure (on HTTPS)</li>
    </ul>
  </div>
</div>

<?php adminFoot(); ?>
