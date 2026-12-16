<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$db = getDb();

// Stats
$total   = (int)$db->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
$unread  = (int)$db->query("SELECT COUNT(*) FROM submissions WHERE is_read=0")->fetchColumn();
$today   = (int)$db->query("SELECT COUNT(*) FROM submissions WHERE submitted_at > " . strtotime('today'))->fetchColumn();
$thisWeek= (int)$db->query("SELECT COUNT(*) FROM submissions WHERE submitted_at > " . strtotime('-7 days'))->fetchColumn();

// Recent 10 submissions
$recent = $db->query(
    "SELECT id, type, name, phone, email, subject, submitted_at, is_read
     FROM submissions ORDER BY submitted_at DESC LIMIT 10"
)->fetchAll();

adminHead('Dashboard', 'dashboard');
?>

<?php $f = flash(); renderFlash($f); ?>

<div class="stats-row">
  <div class="stat-tile stat-tile--accent">
    <div class="stat-tile__label">Unread</div>
    <div class="stat-tile__value"><?= $unread ?></div>
  </div>
  <div class="stat-tile">
    <div class="stat-tile__label">Today</div>
    <div class="stat-tile__value"><?= $today ?></div>
  </div>
  <div class="stat-tile">
    <div class="stat-tile__label">This Week</div>
    <div class="stat-tile__value"><?= $thisWeek ?></div>
  </div>
  <div class="stat-tile">
    <div class="stat-tile__label">All Time</div>
    <div class="stat-tile__value"><?= $total ?></div>
  </div>
</div>

<div class="card">
  <div class="card__head">
    <h2>Recent Submissions</h2>
    <?php if ($unread > 0): ?>
    <span class="card__badge"><?= $unread ?> new</span>
    <?php endif; ?>
    <a href="/admin/submissions.php" class="btn btn--ghost btn--sm" style="margin-left:auto">View all →</a>
  </div>
  <div class="tbl-wrap">
    <?php if (!$recent): ?>
    <div class="card__body"><p class="td-muted">No submissions yet. They will appear here once visitors fill out the contact or enquiry forms.</p></div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Type</th>
          <th>Name</th>
          <th>Phone</th>
          <th>Email</th>
          <th>Date</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recent as $row): ?>
        <tr class="<?= !$row['is_read'] ? 'unread' : '' ?>">
          <td class="td-muted"><?= $row['id'] ?></td>
          <td><span class="badge badge--<?= htmlspecialchars($row['type']) ?>"><?= ucfirst(htmlspecialchars($row['type'])) ?></span></td>
          <td class="td-name"><?= htmlspecialchars($row['name'] ?? '—') ?></td>
          <td><?= htmlspecialchars($row['phone'] ?? '—') ?></td>
          <td><?= htmlspecialchars($row['email'] ?? '—') ?></td>
          <td class="td-muted"><?= date('d M, H:i', (int)$row['submitted_at']) ?></td>
          <td><a href="/admin/submissions.php?id=<?= $row['id'] ?>" class="btn btn--ghost btn--sm">View</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card__head"><h2>Quick Links</h2></div>
  <div class="card__body" style="display:flex;flex-wrap:wrap;gap:10px">
    <a href="/admin/submissions.php" class="btn btn--ghost">📋 All Submissions</a>
    <a href="/admin/settings.php"    class="btn btn--ghost">⚙️ SMTP Settings</a>
    <a href="/admin/security.php"    class="btn btn--ghost">🔒 Security / Blocked IPs</a>
    <a href="/admin/profile.php"     class="btn btn--ghost">👤 Change Password</a>
    <a href="/" target="_blank"      class="btn btn--ghost">🌐 View Website</a>
  </div>
</div>

<?php adminFoot(); ?>
