<?php
require 'config.php';
$me = require_role(['pharmacist']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'send') {
        $sup = (int)($_POST['supplier_id'] ?? 0);
        $items = array_filter(array_map('intval', (array)($_POST['qty'] ?? [])), fn($n) => $n > 0);
        if (!$items || !val("SELECT COUNT(*) FROM users WHERE id=? AND role='supplier' AND status='active'", [$sup])) flash('Select a supplier and enter at least one quantity.', false);
        else {
            $pdo->beginTransaction();
            q('INSERT INTO orders (supplier_id,ordered_by,notes) VALUES (?,?,?)', [$sup, $me['id'], trim($_POST['notes'] ?? '')]);
            $oid = $pdo->lastInsertId();
            foreach ($items as $mid => $n) q('INSERT INTO order_items (order_id,medicine_id,quantity) SELECT ?,id,? FROM medicines WHERE id=? AND active=1', [$oid, $n, (int)$mid]);
            $pdo->commit();
            log_activity("Sent order #$oid"); flash("Order #$oid sent to supplier.");
        }
    } elseif ($a === 'cancel') {
        if (q("UPDATE orders SET status='Cancelled' WHERE id=? AND status='Pending'", [$id])->rowCount()) { log_activity("Cancelled order #$id"); flash('Order cancelled.'); }
    } elseif ($a === 'receive') {
        $exp = (array)($_POST['expiry'] ?? []);
        $items = rows('SELECT * FROM order_items WHERE order_id=?', [$id]);
        foreach ($items as $i) if (($exp[$i['id']] ?? '') <= date('Y-m-d')) { flash('Enter a future expiry date for every item.', false); go('orders.php'); }
        $pdo->beginTransaction();
        // An order can only be received once
        if (q("UPDATE orders SET status='Received' WHERE id=? AND status='Delivered'", [$id])->rowCount()) {
            foreach ($items as $i) q('INSERT INTO batches (medicine_id,quantity,expiry_date) VALUES (?,?,?)', [$i['medicine_id'], $i['quantity'], $exp[$i['id']]]);
            log_activity("Received order #$id"); flash('Delivery confirmed. Stocks updated.');
        }
        $pdo->commit();
    }
    go('orders.php');
}
page_top('Supplier Orders');
$suppliers = rows("SELECT id, full_name FROM users WHERE role='supplier' AND status='active' ORDER BY full_name");
echo '<div class="panel"><h3>New Order</h3><form method="post">'.csrf_field().'<input type="hidden" name="action" value="send"><div class="grid"><select name="supplier_id">';
foreach ($suppliers as $s) echo '<option value="'.(int)$s['id'].'">'.e($s['full_name']).'</option>';
echo '</select><input name="notes" placeholder="Notes (optional)" maxlength="255"></div>';
table(['Medicine','Stock','Forecast (30 days)','On order','Order quantity'], array_map(fn($m) => [
    e($m['name']), (int)$m['stock'], $m['demand'], $m['incoming'],
    '<input type="number" min="0" name="qty['.(int)$m['id'].']" value="'.$m['suggest'].'">'], forecast()));
echo '<p class="note">Quantities are pre-filled from the forecast. You can change them; 0 means the item is not included.</p><button>Send order</button></form></div>';

echo '<div class="panel"><h3>Orders</h3>';
$body = [];
foreach (rows('SELECT o.*, u.full_name FROM orders o JOIN users u ON u.id=o.supplier_id ORDER BY o.id DESC LIMIT 50') as $o) {
    $items = rows('SELECT i.*, m.name FROM order_items i JOIN medicines m ON m.id=i.medicine_id WHERE order_id=?', [$o['id']]);
    $list = implode('<br>', array_map(fn($i) => e($i['name']).' × '.(int)$i['quantity'], $items));
    $hid = csrf_field().'<input type="hidden" name="id" value="'.(int)$o['id'].'">';
    $act = '-';
    if ($o['status'] === 'Pending') $act = '<form method="post" class="inline">'.$hid.'<input type="hidden" name="action" value="cancel"><button class="red">Cancel</button></form>';
    if ($o['status'] === 'Delivered') {
        $act = '<form method="post">'.$hid.'<input type="hidden" name="action" value="receive">';
        foreach ($items as $i) $act .= '<label>Expiry: '.e($i['name']).'</label><input type="date" name="expiry['.(int)$i['id'].']" required>';
        $act .= '<button>Confirm delivery</button></form>';
    }
    $body[] = ['#'.(int)$o['id'], e($o['created_at']), e($o['full_name']), $list, badge($o['status']).($o['delivery_note'] ? '<br><small>'.e($o['delivery_note']).'</small>' : ''), $act];
}
table(['Order','Date','Supplier','Items','Status','Action'], $body);
echo '</div>';
page_end();
