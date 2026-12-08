<?php
require 'config.php';
$me = require_role(['admin','pharmacist']);
$can = $me['role'] === 'pharmacist';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $can) {
    if (($_POST['action'] ?? '') === 'dispose') {
        q('UPDATE batches SET quantity=0 WHERE id=? AND expiry_date<=CURDATE()', [(int)$_POST['id']]);
        log_activity('Disposed expired batch #'.(int)$_POST['id']); flash('Expired batch removed.');
    } else {
        $mid = (int)($_POST['medicine_id'] ?? 0); $qty = (int)($_POST['quantity'] ?? 0); $exp = $_POST['expiry_date'] ?? '';
        if ($qty < 1 || $exp <= date('Y-m-d') || !val('SELECT COUNT(*) FROM medicines WHERE id=? AND active=1', [$mid])) flash('Enter a quantity and a future expiry date.', false);
        else { q('INSERT INTO batches (medicine_id,quantity,expiry_date) VALUES (?,?,?)', [$mid,$qty,$exp]); log_activity("Added $qty stock to medicine #$mid"); flash('Stock added.'); }
    }
    go('inventory.php');
}
page_top('Inventory');
$meds = medicines();
if ($can) {
    echo '<div class="panel"><h3>Add Stock </h3><form method="post" class="grid">'.csrf_field().'<select name="medicine_id">';
    foreach ($meds as $m) echo '<option value="'.(int)$m['id'].'">'.e($m['name']).'</option>';
    echo '</select><input type="number" name="quantity" min="1" placeholder="Quantity" required><div><label>Expiry date</label><input type="date" name="expiry_date" required></div><button>Add stock</button></form></div>';
}
echo '<div class="panel"><h3>Available Stocks</h3>';
table(['Medicine','Available','Reorder level','Nearest expiry','Status'], array_map(fn($m) => [
    e($m['name']), (int)$m['stock'], (int)$m['reorder_level'], e($m['next_expiry'] ?? '-'),
    badge($m['stock'] == 0 ? 'Out of stock' : ($m['stock'] <= $m['reorder_level'] ? 'Low stock' : 'OK'))], $meds));
echo '</div><div class="panel"><h3>Expired and Expiring (within 90 days)</h3>';
$body = [];
foreach (rows('SELECT b.*, m.name FROM batches b JOIN medicines m ON m.id=b.medicine_id WHERE m.active=1 AND b.quantity>0 AND b.expiry_date <= CURDATE() + INTERVAL 90 DAY ORDER BY b.expiry_date') as $b) {
    $expired = $b['expiry_date'] <= date('Y-m-d');
    $body[] = [e($b['name']), (int)$b['quantity'], e($b['expiry_date']), badge($expired ? 'Expired' : 'Medium'),
        $expired && $can ? '<form method="post" class="inline">'.csrf_field().'<input type="hidden" name="action" value="dispose"><input type="hidden" name="id" value="'.(int)$b['id'].'"><button class="red">Dispose</button></form>' : '-'];
}
table(['Medicine','Quantity','Expiry date','Status','Action'], $body);
echo '</div>';
page_end();
