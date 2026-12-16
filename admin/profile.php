<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
requireAuth();

$db = getDb();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_credentials') {
        $newUsername  = trim($_POST['new_username'] ?? '');
        $currentPass  = $_POST['current_password'] ?? '';
        $newPass      = $_POST['new_password'] ?? '';
        $confirmPass  = $_POST['confirm_password'] ?? '';

        $userId = $_SESSION['admin_id'];
        $row    = $db->prepare('SELECT username, password_hash FROM users WHERE id=?');
        $row->execute([$userId]);
        $user   = $row->fetch();

        if (!password_verify($currentPass, $user['password_hash'])) {
            setFlash('err', 'Current password is incorrect.');
        } elseif ($newUsername && strlen($newUsername) < 3) {
            setFlash('err', 'Username must be at least 3 characters.');
        } elseif ($newPass && strlen($newPass) < 8) {
            setFlash('err', 'New password must be at least 8 characters.');
        } elseif ($newPass && $newPass !== $confirmPass) {
            setFlash('err', 'New password and confirmation do not match.');
        } else {
            $sets = [];
            $params = [];
            if ($newUsername && $newUsername !== $user['username']) {
                // Check uniqueness
                $exists = $db->prepare('SELECT COUNT(*) FROM users WHERE username=? AND id!=?');
                $exists->execute([$newUsername, $userId]);
                if ((int)$exists->fetchColumn() > 0) {
                    setFlash('err', 'That username is already taken.');
                    header('Location: /admin/profile.php');
                    exit;
                }
                $sets[] = 'username=?';
                $params[] = $newUsername;
                $_SESSION['admin_username'] = $newUsername;
            }
            if ($newPass) {
                $sets[] = 'password_hash=?';
                $params[] = password_hash($newPass, PASSWORD_BCRYPT);
            }
            if ($sets) {
                $params[] = $userId;
                $db->prepare('UPDATE users SET ' . implode(',', $sets) . ' WHERE id=?')
                   ->execute($params);
                setFlash('ok', 'Credentials updated successfully. Please log in again.');
                logOut();
                header('Location: /admin/login.php');
                exit;
            } else {
                setFlash('warn', 'No changes were made.');
            }
        }
        header('Location: /admin/profile.php');
        exit;
    }
}

adminHead('My Profile', 'profile');
$f = flash(); renderFlash($f);
?>

<div class="card">
  <div class="card__head"><h2>Change Username &amp; Password</h2></div>
  <div class="card__body">
    <div class="alert alert--info" style="margin-bottom:20px">
      You will be <strong>logged out</strong> after changing credentials and will need to sign in again.
    </div>
    <form method="POST" action="/admin/profile.php">
      <input type="hidden" name="action" value="change_credentials">
      <div class="form-grid" style="max-width:420px">
        <div class="field">
          <label for="current_password">Current Password <span style="color:red">*</span></label>
          <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        </div>
        <div class="field">
          <label for="new_username">New Username</label>
          <input type="text" id="new_username" name="new_username" value="<?= htmlspecialchars($_SESSION['admin_username'] ?? '') ?>" autocomplete="username" minlength="3">
          <span class="hint">Leave as-is to keep your current username</span>
        </div>
        <div class="field">
          <label for="new_password">New Password</label>
          <input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8">
          <span class="hint">Minimum 8 characters. Leave blank to keep current password.</span>
        </div>
        <div class="field">
          <label for="confirm_password">Confirm New Password</label>
          <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password">
        </div>
      </div>
      <div class="btn-row">
        <button type="submit" class="btn btn--primary">Update Credentials</button>
        <a href="/admin/index.php" class="btn btn--ghost">Cancel</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card__head"><h2>Password Requirements</h2></div>
  <div class="card__body" style="font-size:.88rem">
    <ul style="margin:0;padding-left:20px;line-height:2">
      <li>Minimum <strong>8 characters</strong></li>
      <li>Use a mix of letters, numbers, and symbols for stronger security</li>
      <li>Avoid reusing passwords from other accounts</li>
      <li>Store your password in a password manager (e.g. Bitwarden, 1Password)</li>
    </ul>
  </div>
</div>

<?php adminFoot(); ?>
