<?php
require 'config.php';
$me = require_role(['admin']);
$roles = ['admin','pharmacist','customer','supplier'];
$statuses = ['active','pending','inactive'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $pass = $_POST['password'] ?? ''; $role = $_POST['role'] ?? ''; $status = $_POST['status'] ?? '';
    if ($a === 'add') {
        $email = strtolower(trim($_POST['email'] ?? '')); $name = trim($_POST['full_name'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8 || !in_array($role, $roles, true)) flash('Complete the form (password: 8+ characters).', false);
        elseif (val('SELECT COUNT(*) FROM users WHERE email=?', [$email])) flash('Email already exists.', false);
        else { q("INSERT INTO users (full_name,email,password,role,status) VALUES (?,?,?,?,'active')", [$name,$email,password_hash($pass, PASSWORD_DEFAULT),$role]); log_activity("Added user $email"); flash('User added.'); }
    } elseif ($a === 'update' && $id !== (int)$me['id'] && in_array($role, $roles, true) && in_array($status, $statuses, true)) {
        q('UPDATE users SET role=?, status=? WHERE id=?', [$role,$status,$id]); log_activity("Updated user #$id: $role, $status"); flash('User updated.');
    } elseif ($a === 'reset') {
        if (strlen($pass) < 8) flash('Password must be at least 8 characters.', false);
        else { q('UPDATE users SET password=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT),$id]); log_activity("Reset password of user #$id"); flash('Password reset.'); }
    }
    go('users.php');
}
$opts = fn(array $list, string $sel) => implode('', array_map(fn($o) => '<option value="'.$o.'"'.($o===$sel?' selected':'').'>'.ucfirst($o).'</option>', $list));
page_top('User Accounts');
?>
<div class="panel"><h3>Add User</h3><form method="post" class="grid"><?= csrf_field() ?><input type="hidden" name="action" value="add">
<input name="full_name" placeholder="Full name" required><input type="email" name="email" placeholder="Email" required>
<input type="password" name="password" placeholder="Password (8+)" minlength="8" required><select name="role"><?= $opts($roles,'pharmacist') ?></select><button>Add</button></form></div>
<div class="panel"><h3>All Users</h3>
<?php
$body = [];
foreach (rows("SELECT * FROM users ORDER BY status='pending' DESC, role, full_name") as $u) {
    $hid = csrf_field().'<input type="hidden" name="id" value="'.(int)$u['id'].'">';
    $edit = $u['id'] == $me['id'] ? '(you)' : '<form method="post" class="inline">'.$hid.'<input type="hidden" name="action" value="update"><select name="role">'.$opts($roles,$u['role']).'</select><select name="status">'.$opts($statuses,$u['status']).'</select><button>Save</button></form>';
    $reset = '<form method="post" class="inline">'.$hid.'<input type="hidden" name="action" value="reset"><input type="password" name="password" placeholder="New password" minlength="8" required><button class="gray">Reset</button></form>';
    $body[] = [e($u['full_name']), e($u['email']), badge($u['status']), $edit, $reset];
}
table(['Name','Email','Status','Role / Status','Password'], $body);
echo '</div>';
page_end();
