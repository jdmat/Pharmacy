<?php
require 'config.php';
require_role(['pharmacist']);
page_top('Pharmacist Dashboard');
$f = forecast();
banner("Keep your shelves stocked and your records up to date.", [['sales.php','cart','Record a sale'], ['medicines.php','pill','Add medicine'], ['orders.php','truck','Order supplies'], ['inventory.php','alert','Check expiry']]);
$low = array_filter($f, fn($m) => $m['stock'] <= $m['reorder_level']);
cards([
    'Medicines' => count($f),
    'Low / out of stock' => count($low),
    'Expired batches' => val('SELECT COUNT(*) FROM batches WHERE quantity>0 AND expiry_date<=CURDATE()'),
    'Open orders' => val("SELECT COUNT(*) FROM orders WHERE status NOT IN ('Received','Rejected','Cancelled')"),
    'Sales today' => peso(val('SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(sale_date)=CURDATE()')),
]);
echo '<div class="split">';
sales_chart();
stock_donut($f);
echo '</div>';
echo '<div class="panel"><h3>Needs Restocking</h3>';
table(['Medicine','Stock','Reorder level','On order','Suggested order'], array_map(fn($m) =>
    [e($m['name']), (int)$m['stock'], (int)$m['reorder_level'], $m['incoming'], $m['suggest']], $low));
echo '<p class="note"><a class="btn" href="orders.php">Send order to supplier</a></p></div>';
page_end();
