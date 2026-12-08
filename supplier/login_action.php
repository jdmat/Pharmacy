<?php
require '../config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('index.php');
check_csrf();
$u = row("SELECT * FROM users WHERE email=? AND role='supplier'", [strtolower(trim($_POST['email'] ?? ''))]);
if (!$u || !password_verify($_POST['password'] ?? '', $u['password'])) flash('Wrong email or password.', false);
elseif ($u['status'] !== 'active') flash('Your account is not yet approved or is disabled.', false);
else { session_regenerate_id(true); $_SESSION['uid'] = $u['id']; log_activity('Logged in (supplier app)'); }
go('index.php');
