<?php
require '../config.php';
$me = user();
if (!$me || $me['role'] !== 'supplier') {
    if ($me) go('../'.home_of($me['role']));
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
    require 'login.php'; exit;
}
require_role(['supplier'], '../');

// Allowed status transitions
$next = ['Pending'=>['Accepted','Rejected'], 'Accepted'=>['Preparing'], 'Preparing'=>['Out for Delivery'], 'Out for Delivery'=>['Delivered']];

if (isset($_GET['poll'])) {
    header('Content-Type: application/json');
    echo json_encode(['latest' => (int)val('SELECT COALESCE(MAX(id),0) FROM orders WHERE supplier_id=?', [$me['id']]),
        'pending' => (int)val("SELECT COUNT(*) FROM orders WHERE supplier_id=? AND status='Pending'", [$me['id']])]);
    exit;
}
// Profile: update name or password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['profile'])) {
    if ($_POST['profile'] === 'name') {
        $name = mb_substr(trim($_POST['full_name'] ?? ''), 0, 100);
        if ($name === '') flash('Name cannot be empty.', false);
        else { q('UPDATE users SET full_name=? WHERE id=?', [$name, $me['id']]); log_activity('Updated profile'); flash('Profile updated.'); }
    } else {
        $new = $_POST['new'] ?? '';
        if (!password_verify($_POST['current'] ?? '', $me['password'])) flash('Current password is incorrect.', false);
        elseif (strlen($new) < 8 || $new !== ($_POST['confirm'] ?? '')) flash('New password must be at least 8 characters and match the confirmation.', false);
        else { q('UPDATE users SET password=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]); log_activity('Changed password'); flash('Password changed.'); }
    }
    go('index.php?view=profile');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $to = $_POST['status'] ?? ''; $note = mb_substr(trim($_POST['delivery_note'] ?? ''), 0, 255);
    $o = row('SELECT * FROM orders WHERE id=? AND supplier_id=?', [$id, $me['id']]);
    if ($o && in_array($to, $next[$o['status']] ?? [], true)) {
        q('UPDATE orders SET status=?, delivery_note=? WHERE id=? AND status=?', [$to, $note ?: $o['delivery_note'], $id, $o['status']]);
        log_activity("Order #$id marked $to"); flash("Order #$id: $to");
    } else flash('That update is not allowed.', false);
    go("index.php?view=order&id=$id");
}

$view = $_GET['view'] ?? 'home';
$titles = ['home'=>'Dashboard','orders'=>'Medicine Orders','order'=>'Order Details','delivery'=>'Delivery Status','history'=>'Order History','profile'=>'My Profile'];
if (!isset($titles[$view])) $view = 'home';
require 'header.php';

function order_list(string $where, int $sid, int $limit = 100): void {
    $list = rows("SELECT * FROM orders WHERE supplier_id=? AND $where ORDER BY id DESC LIMIT $limit", [$sid]);
    echo '<div class="list">';
    foreach ($list as $o) {
        $items = rows('SELECT i.quantity, m.name FROM order_items i JOIN medicines m ON m.id=i.medicine_id WHERE order_id=?', [$o['id']]);
        $names = implode(', ', array_slice(array_column($items, 'name'), 0, 2)).(count($items) > 2 ? ' +'.(count($items) - 2).' more' : '');
        echo '<a class="order s-'.strtolower(str_replace(' ', '-', $o['status'])).'" href="?view=order&id='.(int)$o['id'].'">';
        echo '<div class="row"><b>Order #'.(int)$o['id'].'</b>'.badge($o['status']).'</div><p>'.e($names).'</p>';
        echo '<div class="row"><small>'.date('M j, g:i A', strtotime($o['created_at'])).'</small><small>'.array_sum(array_column($items, 'quantity')).' units ›</small></div></a>';
    }
    if (!$list) echo '<div class="blank">'.icon('box').'<b>Nothing here yet</b><p>Orders will appear here.</p></div>';
    echo '</div>';
}

// Progress tracker of one order
function tracker(string $status): void {
    if (in_array($status, ['Rejected','Cancelled'], true)) { echo '<div class="alert error">This order was '.strtolower($status).'.</div>'; return; }
    $steps = ['Pending','Accepted','Preparing','Out for Delivery','Delivered','Received'];
    $now = array_search($status, $steps, true);
    echo '<ol class="track">';
    foreach (['Order placed','Accepted','Preparing','Out for delivery','Delivered','Received by pharmacy'] as $i => $label)
        echo '<li class="'.($i <= $now ? 'done' : '').($i === $now ? ' now' : '').'"><i>'.($i <= $now ? '✓' : $i + 1).'</i>'.$label.'</li>';
    echo '</ol>';
}

$sid = (int)$me['id'];
if ($view === 'home') {
    $count = fn($w) => (int)val("SELECT COUNT(*) FROM orders WHERE supplier_id=? AND $w", [$sid]);
    echo '<div class="stats">';
    foreach ([['New', "status='Pending'", 'file', 'orange', 'orders'], ['In progress', "status IN ('Accepted','Preparing','Out for Delivery')", 'truck', 'blue', 'delivery'], ['Completed', "status IN ('Delivered','Received')", 'box', 'green', 'history']] as [$label, $w, $ic, $tone, $to])
        echo '<a href="?view='.$to.'"><span class="tile '.$tone.'">'.icon($ic).'</span><b>'.$count($w).'</b><small>'.$label.'</small></a>';
    echo '</div><h3>New orders</h3>'; order_list("status='Pending'", $sid);
    echo '<h3>Recent orders</h3>'; order_list("status<>'Pending'", $sid, 5);
} elseif ($view === 'orders') {
    order_list("status IN ('Pending','Accepted','Preparing','Out for Delivery')", $sid);
} elseif ($view === 'delivery') {
    order_list("status IN ('Accepted','Preparing','Out for Delivery')", $sid);
} elseif ($view === 'profile') { ?>
    <form method="post" class="panel"><h3>Account Details</h3><?= csrf_field() ?><input type="hidden" name="profile" value="name">
        <label>Company / full name</label><input name="full_name" value="<?= e($me['full_name']) ?>" maxlength="100" required>
        <label>Email</label><input value="<?= e($me['email']) ?>" disabled>
        <div class="actions"><button>Save changes</button></div></form>
    <form method="post" class="panel"><h3>Change Password</h3><?= csrf_field() ?><input type="hidden" name="profile" value="password">
        <label>Current password</label><input type="password" name="current" required>
        <label>New password</label><input type="password" name="new" minlength="8" required>
        <label>Confirm new password</label><input type="password" name="confirm" minlength="8" required>
        <div class="actions"><button>Change password</button></div></form>
<?php } elseif ($view === 'history') {
    order_list("status IN ('Delivered','Received','Rejected','Cancelled')", $sid);
} else {
    $o = row('SELECT o.*, u.full_name FROM orders o JOIN users u ON u.id=o.ordered_by WHERE o.id=? AND supplier_id=?', [(int)($_GET['id'] ?? 0), $sid]);
    if (!$o) echo '<div class="panel">Order not found.</div>';
    else {
        echo '<div class="panel"><div class="row"><h3>Order #'.(int)$o['id'].'</h3>'.badge($o['status']).'</div><p class="muted">Requested by '.e($o['full_name']).' · '.date('M j, Y g:i A', strtotime($o['created_at'])).'</p>';
        if ($o['notes']) echo '<p class="memo"><b>Pharmacy note:</b> '.e($o['notes']).'</p>';
        if ($o['delivery_note']) echo '<p class="memo"><b>Delivery info:</b> '.e($o['delivery_note']).'</p>';
        echo '</div><div class="panel progress"><h3>Progress</h3>'; tracker($o['status']); echo '</div>';
        $items = rows('SELECT i.quantity, m.name, m.form FROM order_items i JOIN medicines m ON m.id=i.medicine_id WHERE order_id=?', [$o['id']]);
        echo '<div class="panel"><h3>Requested medicines</h3>';
        foreach ($items as $it) echo '<div class="line"><span class="tile blue">'.icon('pill').'</span><div><b>'.e($it['name']).'</b><small>'.e($it['form']).'</small></div><em>× '.(int)$it['quantity'].'</em></div>';
        echo '</div>';
        if (isset($next[$o['status']])) {
            echo '<form method="post" class="panel">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$o['id'].'"><label>Delivery info / reason (optional)</label><input name="delivery_note" maxlength="255" placeholder="e.g. Arriving Friday"><div class="actions">';
            foreach ($next[$o['status']] as $st) echo '<button name="status" value="'.$st.'" class="'.($st==='Rejected'?'red':'').'">'.(['Accepted'=>'Accept','Rejected'=>'Reject'][$st] ?? 'Mark as '.$st).'</button>';
            echo '</div></form>';
        }
    }
}
require 'footer.php';
