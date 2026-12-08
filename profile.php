<?php
require 'config.php';
$me = require_role(['admin','pharmacist','customer']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'name') {
        $name = mb_substr(trim($_POST['full_name'] ?? ''), 0, 100);
        if ($name === '') flash('Name cannot be empty.', false);
        else { q('UPDATE users SET full_name=? WHERE id=?', [$name, $me['id']]); log_activity('Updated profile'); flash('Profile updated.'); }
    } else {
        $new = $_POST['new'] ?? '';
        if (!password_verify($_POST['current'] ?? '', $me['password'])) flash('Current password is incorrect.', false);
        elseif (strlen($new) < 8 || $new !== ($_POST['confirm'] ?? '')) flash('New password must be at least 8 characters and match the confirmation.', false);
        else { q('UPDATE users SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]); log_activity('Changed password'); flash('Password changed.'); }
    }
    go('profile.php');
}
page_top('My Profile');
?>
<div class="panel"><h3>Account Details</h3>
  <form method="post" class="grid"><?= csrf_field() ?><input type="hidden" name="action" value="name">
    <div><label>Full name</label><input name="full_name" value="<?= e($me['full_name']) ?>" maxlength="100" required></div>
    <div><label>Email</label><input value="<?= e($me['email']) ?>" disabled></div>
    <button>Save changes</button>
  </form>
</div>
<div class="panel"><h3>Change Password</h3>
  <form method="post" class="grid"><?= csrf_field() ?><input type="hidden" name="action" value="password">
    <div><label>Current password</label><input type="password" name="current" required></div>
    <div><label>New password</label><input type="password" name="new" minlength="8" required></div>
    <div><label>Confirm new password</label><input type="password" name="confirm" minlength="8" required></div>
    <button>Change password</button>
  </form>
</div>
<?php page_end();
