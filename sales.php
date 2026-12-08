<?php
require 'config.php';
$me = require_role(['admin','pharmacist']);
$can = $me['role'] === 'pharmacist';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can) {
    $mid = (int)($_POST['medicine_id'] ?? 0); $qty = (int)($_POST['quantity'] ?? 0);
    $pdo->beginTransaction();
    $m = row('SELECT * FROM medicines WHERE id=? AND active=1', [$mid]);
    // FEFO: sell the earliest-expiring batch first
    $batches = rows('SELECT * FROM batches WHERE medicine_id=? AND quantity>0 AND expiry_date>CURDATE() ORDER BY expiry_date FOR UPDATE', [$mid]);
    if (!$m || $qty < 1 || array_sum(array_column($batches, 'quantity')) < $qty) {
        $pdo->rollBack(); flash('Not enough stock or invalid quantity.', false);
    } else {
        $left = $qty;
        foreach ($batches as $b) {
            $take = min($left, $b['quantity']);
            q('UPDATE batches SET quantity=quantity-? WHERE id=?', [$take, $b['id']]);
            if (!($left -= $take)) break;
        }
        q('INSERT INTO sales (medicine_id,quantity,total,sold_by) VALUES (?,?,?,?)', [$mid, $qty, $qty * $m['price'], $me['id']]);
        log_activity("Sold $qty x {$m['name']}");
        $pdo->commit(); flash('Sale recorded: '.peso($qty * $m['price']));
    }
    go('sales.php');
}
page_top('Sales');
if ($can) {
    echo '<div class="panel"><h3>Record Sale</h3><form method="post" class="grid">'.csrf_field().'<select name="medicine_id">';
    foreach (medicines() as $m) if ($m['stock'] > 0) echo '<option value="'.(int)$m['id'].'">'.e($m['name']).' - '.peso($m['price']).' ('.(int)$m['stock'].' left)'.($m['rx_required']?' - Rx':'').'</option>';
    echo '</select><input type="number" name="quantity" min="1" placeholder="Quantity" required><button>Record sale</button></form><p class="note">For items marked "Rx", check the prescription before selling.</p></div>';
}
echo '<div class="panel"><h3>Recent Sales</h3>';
$s = rows('SELECT s.*, m.name, u.full_name FROM sales s JOIN medicines m ON m.id=s.medicine_id LEFT JOIN users u ON u.id=s.sold_by ORDER BY s.sale_date DESC, s.id DESC LIMIT 50');
table(['Date','Medicine','Qty','Total','Sold by'], array_map(fn($r) => [e($r['sale_date']), e($r['name']), (int)$r['quantity'], peso($r['total']), e($r['full_name'] ?? 'Sample data')], $s));
echo '</div>';
page_end();
