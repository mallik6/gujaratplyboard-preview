<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/mailer.php';
requireAuth();

$db = getDb();
$s  = getSettings($db);

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'smtp') {
        $keys = ['notify_email','smtp_host','smtp_port','smtp_user','smtp_encryption',
                 'smtp_from_name','smtp_from_email','site_phone','site_email',
                 'social_facebook','social_twitter','social_instagram'];
        foreach ($keys as $k) {
            saveSetting($db, $k, trim($_POST[$k] ?? ''));
        }
        // Update smtp_pass only if provided (don't blank it on save)
        if (!empty($_POST['smtp_pass'])) {
            saveSetting($db, 'smtp_pass', $_POST['smtp_pass']);
        }
        setFlash('ok', 'Settings saved successfully.');
        header('Location: /admin/settings.php');
        exit;
    }

    if ($action === 'test_mail') {
        $db  = getDb();
        $to  = trim($_POST['test_to'] ?? '');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            setFlash('err', 'Please enter a valid test email address.');
        } else {
            try {
                $db2 = getDb();
                $ok  = sendMail($db2, $to, 'GPI Admin — SMTP Test', 'This is a test email from your Gujarat Plyboard Industries admin panel. If you received this, SMTP is working correctly!', '<p style="font-family:sans-serif">This is a test email from your <strong>Gujarat Plyboard Industries</strong> admin panel. SMTP is configured and working!</p>');
                if ($ok) setFlash('ok', "Test email sent to <strong>$to</strong> successfully.");
                else     setFlash('err', 'Mail function returned false. Check your SMTP settings and server logs.');
            } catch (Throwable $e) {
                setFlash('err', 'Error: ' . htmlspecialchars($e->getMessage()));
            }
        }
        header('Location: /admin/settings.php');
        exit;
    }
}

$s = getSettings($db);
adminHead('Settings', 'settings');
$f = flash(); renderFlash($f);
?>

<form method="POST" action="/admin/settings.php">
  <input type="hidden" name="action" value="smtp">

  <div class="card" style="margin-bottom:20px">
    <div class="card__head"><h2>📧 Notification Email</h2></div>
    <div class="card__body">
      <p style="margin-bottom:16px;color:var(--ink2);font-size:.9rem">
        When a visitor submits the enquiry or contact form, a notification is sent to this address.
      </p>
      <div class="form-grid form-grid--2">
        <div class="field">
          <label for="notify_email">Notify Email Address</label>
          <input type="email" id="notify_email" name="notify_email" value="<?= htmlspecialchars($s['notify_email'] ?? '') ?>" placeholder="info@gujaratplyboard.com">
          <span class="hint">Email where form notifications arrive</span>
        </div>
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom:20px">
    <div class="card__head"><h2>📡 SMTP Configuration</h2></div>
    <div class="card__body">
      <p style="margin-bottom:16px;color:var(--ink2);font-size:.9rem">
        Leave blank to use the server's default <code>mail()</code> function. Fill in for a dedicated SMTP relay (Gmail, Zoho, Brevo, etc.).
      </p>
      <div class="form-grid form-grid--2">
        <div class="field">
          <label for="smtp_host">SMTP Host</label>
          <input type="text" id="smtp_host" name="smtp_host" value="<?= htmlspecialchars($s['smtp_host'] ?? '') ?>" placeholder="smtp.gmail.com">
        </div>
        <div class="field">
          <label for="smtp_port">SMTP Port</label>
          <input type="number" id="smtp_port" name="smtp_port" value="<?= htmlspecialchars($s['smtp_port'] ?? '587') ?>" placeholder="587">
        </div>
        <div class="field">
          <label for="smtp_user">SMTP Username</label>
          <input type="text" id="smtp_user" name="smtp_user" value="<?= htmlspecialchars($s['smtp_user'] ?? '') ?>" placeholder="yourname@gmail.com">
        </div>
        <div class="field">
          <label for="smtp_pass">SMTP Password</label>
          <input type="password" id="smtp_pass" name="smtp_pass" autocomplete="new-password" placeholder="<?= $s['smtp_pass'] ? '••••••••• (saved)' : 'Enter password' ?>">
          <span class="hint">Leave blank to keep existing password</span>
        </div>
        <div class="field">
          <label for="smtp_encryption">Encryption</label>
          <select id="smtp_encryption" name="smtp_encryption">
            <option value="tls" <?= ($s['smtp_encryption'] ?? 'tls')==='tls' ? 'selected' : '' ?>>TLS (port 587 — recommended)</option>
            <option value="ssl" <?= ($s['smtp_encryption'] ?? '')==='ssl' ? 'selected' : '' ?>>SSL (port 465)</option>
            <option value="none"<?= ($s['smtp_encryption'] ?? '')==='none'? 'selected' : '' ?>>None (port 25)</option>
          </select>
        </div>
        <div class="field">
          <label for="smtp_from_name">From Name</label>
          <input type="text" id="smtp_from_name" name="smtp_from_name" value="<?= htmlspecialchars($s['smtp_from_name'] ?? 'Gujarat Plyboard Website') ?>">
        </div>
        <div class="field">
          <label for="smtp_from_email">From Email</label>
          <input type="email" id="smtp_from_email" name="smtp_from_email" value="<?= htmlspecialchars($s['smtp_from_email'] ?? '') ?>" placeholder="noreply@gujaratplyboard.com">
        </div>
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom:20px">
    <div class="card__head"><h2>🌐 Social Media Links</h2></div>
    <div class="card__body">
      <p style="margin-bottom:16px;color:var(--ink2);font-size:.9rem">
        These appear as social media buttons in the site footer. Changes here are stored and will be applied on the next site rebuild.
      </p>
      <div class="form-grid form-grid--2">
        <div class="field">
          <label for="social_facebook">Facebook URL</label>
          <input type="url" id="social_facebook" name="social_facebook" value="<?= htmlspecialchars($s['social_facebook'] ?? '') ?>" placeholder="https://www.facebook.com/...">
        </div>
        <div class="field">
          <label for="social_twitter">X / Twitter URL</label>
          <input type="url" id="social_twitter" name="social_twitter" value="<?= htmlspecialchars($s['social_twitter'] ?? '') ?>" placeholder="https://twitter.com/...">
        </div>
        <div class="field">
          <label for="social_instagram">Instagram URL</label>
          <input type="url" id="social_instagram" name="social_instagram" value="<?= htmlspecialchars($s['social_instagram'] ?? '') ?>" placeholder="https://www.instagram.com/...">
        </div>
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom:20px">
    <div class="card__head"><h2>📞 Contact Details</h2></div>
    <div class="card__body">
      <div class="form-grid form-grid--2">
        <div class="field">
          <label for="site_phone">Primary Phone</label>
          <input type="text" id="site_phone" name="site_phone" value="<?= htmlspecialchars($s['site_phone'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="site_email">Primary Email</label>
          <input type="email" id="site_email" name="site_email" value="<?= htmlspecialchars($s['site_email'] ?? '') ?>">
        </div>
      </div>
    </div>
  </div>

  <div class="btn-row">
    <button type="submit" class="btn btn--primary">Save All Settings</button>
  </div>
</form>

<hr style="margin:28px 0;border:none;border-top:1px solid var(--line)">

<div class="card">
  <div class="card__head"><h2>🧪 Test Email</h2></div>
  <div class="card__body">
    <p style="margin-bottom:16px;color:var(--ink2);font-size:.9rem">
      Send a test email to verify your SMTP settings are working. Save settings first before testing.
    </p>
    <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <input type="hidden" name="action" value="test_mail">
      <div class="field" style="flex:1;min-width:220px">
        <label for="test_to">Test recipient email</label>
        <input type="email" id="test_to" name="test_to" placeholder="your@email.com" required>
      </div>
      <button type="submit" class="btn btn--ghost">Send test email</button>
    </form>
  </div>
</div>

<?php adminFoot(); ?>
