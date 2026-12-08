<?php
require 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('index.php');
check_csrf();
$email = strtolower(trim($_POST['email'] ?? ''));
$pass = $_POST['password'] ?? '';

if (($_POST['action'] ?? '') === 'login') {
    $u = row('SELECT * FROM users WHERE email=?', [$email]);
    if (!$u || !password_verify($pass, $u['password'])) { flash('Wrong email or password.', false); go('index.php'); }
    if ($u['status'] !== 'active') { flash($u['status'] === 'pending' ? 'Your account is waiting for admin approval.' : 'Your account is disabled.', false); go('index.php'); }
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id'];
    log_activity('Logged in');
    go(home_of($u['role']));
}

$name = trim($_POST['full_name'] ?? '');
$role = $_POST['role'] ?? '';
$error = null;
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter your name and a valid email.';
elseif (!in_array($role, ['customer','pharmacist','supplier'], true)) $error = 'Select a role.';
elseif (strlen($pass) < 8) $error = 'Password must be at least 8 characters.';
elseif ($pass !== ($_POST['confirm'] ?? '')) $error = 'Passwords do not match.';
elseif (val('SELECT COUNT(*) FROM users WHERE email=?', [$email])) $error = 'Email is already registered.';
if ($error) { $_SESSION['old'] = ['full_name'=>$name, 'email'=>$email]; flash($error, false); go('index.php'); }

$status = $role === 'customer' ? 'active' : 'pending';
q('INSERT INTO users (full_name,email,password,role,status) VALUES (?,?,?,?,?)', [$name, $email, password_hash($pass, PASSWORD_DEFAULT), $role, $status]);
log_activity("New $role registration: $email");
flash($status === 'active' ? 'Account created. You can now log in.' : 'Account created. Wait for admin approval before logging in.');
go('index.php');
