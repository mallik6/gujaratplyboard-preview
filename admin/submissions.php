<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$db = getDb();

// Mark as read action
if (isset($_GET['mark_read']) && is_numeric($_GET['mark_read'])) {
    $db->prepare('UPDATE submissions SET is_read=1 WHERE id=?')->execute([(int)$_GET['mark_read']]);
    header('Location: /admin/submissions.php?id=' . (int)$_GET['mark_read']);
    exit;
}
// Delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $db->prepare('DELETE FROM submissions WHERE id=?')->execute([(int)$_POST['delete_id']]);
    setFlash('ok', 'Submission deleted.');
    header('Location: /admin/submissions.php');
    exit;
}

$id     = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : null;
$type   = $_GET['type'] ?? 'all';
$search = trim($_GET['q'] ?? '');

// Detail view
if ($id) {
    $sub = $db->prepare('SELECT * FROM submissions WHERE id=?');
    $sub->execute([$id]);
    $row = $sub->fetch();
    if (!$row) { header('Location: /admin/submissions.php'); exit; }

    // Auto-mark as read
    if (!$row['is_read']) {
        $db->prepare('UPDATE submissions SET is_read=1 WHERE id=?')->execute([$id]);
        $row['is_read'] = 1;
    }

    adminHead('Submission #' . $id, 'submissions');
    ?>
    <div style="margin-bottom:16px">
      <a href="/admin/submissions.php" class="btn btn--ghost btn--sm">← Back to list</a>
    </div>
    <div class="card">
      <div class="card__head">
        <h2>Submission #<?= $id ?> — <?= htmlspecialchars(ucfirst($row['type'])) ?></h2>
        <span class="badge badge--<?= htmlspecialchars($row['type']) ?>"><?= htmlspecialchars(ucfirst($row['type'])) ?></span>
        <span class="badge badge--read" style="margin-left:4px">Read</span>
      </div>
      <div class="card__body">
        <dl class="sub-detail">
          <?php
          $fields = [
            'Name'      => $row['name'],
            'Firm'      => $row['firm'],
            'Phone'     => $row['phone'],
            'Email'     => $row['email'],
            'City'      => $row['city'],
            'Product'   => $row['product'],
            'Quantity'  => $row['quantity'],
            'Message'   => $row['message'],
            'Subject'   => $row['subject'],
            'Submitted' => date('d M Y, h:i A', (int)$row['submitted_at']),
            'IP'        => $row['ip'],
          ];
          foreach ($fields as $k => $v):
            if (!$v) continue;
          ?>
          <dt><?= htmlspecialchars($k) ?></dt>
          <dd><?= nl2br(htmlspecialchars($v)) ?></dd>
          <?php endforeach; ?>
        </dl>
        <div class="btn-row" style="margin-top:24px;border-top:1px solid var(--line);padding-top:16px">
          <?php if ($row['phone']): ?>
          <a href="tel:<?= preg_replace('/\s/', '', htmlspecialchars($row['phone'])) ?>" class="btn btn--primary">📞 Call</a>
          <?php endif; ?>
          <?php if ($row['email']): ?>
          <a href="mailto:<?= htmlspecialchars($row['email']) ?>?subject=Re: <?= urlencode($row['subject'] ?? 'Your enquiry') ?>" class="btn btn--ghost">✉ Reply by email</a>
          <?php endif; ?>
          <form method="POST" style="margin-left:auto" onsubmit="return confirm('Delete this submission permanently?')">
            <input type="hidden" name="delete_id" value="<?= $id ?>">
            <button type="submit" class="btn btn--danger btn--sm">Delete</button>
          </form>
        </div>
      </div>
    </div>
    <?php
    adminFoot();
    exit;
}

// List view
$page  = max(1, (int)($_GET['p'] ?? 1));
$limit = 25;
$offset = ($page - 1) * $limit;

$where  = [];
$params = [];
if ($type !== 'all') { $where[] = 'type=?'; $params[] = $type; }
if ($search) {
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int)$db->prepare("SELECT COUNT(*) FROM submissions $whereClause")->execute($params) ? 1 : 0;
$stmt  = $db->prepare("SELECT COUNT(*) FROM submissions $whereClause");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$stmt2 = $db->prepare("SELECT id, type, name, firm, phone, email, city, product, subject, submitted_at, is_read FROM submissions $whereClause ORDER BY submitted_at DESC LIMIT $limit OFFSET $offset");
$stmt2->execute($params);
$rows = $stmt2->fetchAll();

$pages = max(1, (int)ceil($total / $limit));

adminHead('Submissions', 'submissions');
$f = flash(); renderFlash($f);
?>

<form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;align-items:center">
  <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, email, phone…" style="padding:8px 12px;border:1px solid var(--line);border-radius:6px;font-size:.9rem;width:220px">
  <select name="type" style="padding:8px 12px;border:1px solid var(--line);border-radius:6px;font-size:.9rem">
    <option value="all"    <?= $type==='all'    ? 'selected':'' ?>>All types</option>
    <option value="enquiry"<?= $type==='enquiry'? 'selected':'' ?>>Enquiries</option>
    <option value="dealer" <?= $type==='dealer' ? 'selected':'' ?>>Dealership</option>
    <option value="contact"<?= $type==='contact'? 'selected':'' ?>>Contact</option>
  </select>
  <button type="submit" class="btn btn--ghost">Filter</button>
  <?php if ($search || $type!=='all'): ?>
  <a href="/admin/submissions.php" class="btn btn--ghost">Clear</a>
  <?php endif; ?>
  <span class="td-muted" style="margin-left:auto;font-size:.85rem"><?= $total ?> result<?= $total !== 1 ? 's' : '' ?></span>
</form>

<div class="card">
  <div class="tbl-wrap">
    <?php if (!$rows): ?>
    <div class="card__body"><p class="td-muted">No submissions found.</p></div>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Type</th>
          <th>Name</th>
          <th>Phone</th>
          <th>Email</th>
          <th>Product/Subject</th>
          <th>Date</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $row): ?>
        <tr class="<?= !$row['is_read'] ? 'unread' : '' ?>">
          <td class="td-muted"><?= $row['id'] ?></td>
          <td><span class="badge badge--<?= htmlspecialchars($row['type']) ?>"><?= ucfirst(htmlspecialchars($row['type'])) ?></span></td>
          <td class="td-name">
            <?= htmlspecialchars($row['name'] ?? '—') ?>
            <?php if ($row['firm']): ?><br><small><?= htmlspecialchars($row['firm']) ?></small><?php endif; ?>
          </td>
          <td><?= htmlspecialchars($row['phone'] ?? '—') ?></td>
          <td><?= htmlspecialchars($row['email'] ?? '—') ?></td>
          <td class="td-muted"><?= htmlspecialchars($row['product'] ?: ($row['subject'] ?: '—')) ?></td>
          <td class="td-muted"><?= date('d M, H:i', (int)$row['submitted_at']) ?></td>
          <td><a href="/admin/submissions.php?id=<?= $row['id'] ?>" class="btn btn--ghost btn--sm">View</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php if ($pages > 1): ?>
<div class="pager">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
  <?php $qs = http_build_query(array_merge($_GET, ['p' => $i])); ?>
  <?php if ($i === $page): ?>
  <span class="current"><?= $i ?></span>
  <?php else: ?>
  <a href="?<?= $qs ?>"><?= $i ?></a>
  <?php endif; ?>
  <?php endfor; ?>
</div>
<?php endif; ?>

<?php adminFoot(); ?>
