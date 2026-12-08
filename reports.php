<?php
require 'config.php';
require_role(['admin','pharmacist']);
$valid = fn($d, $def) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : $def;
$from = $valid($_GET['from'] ?? '', date('Y-m-d', strtotime('-29 days')));
$to = $valid($_GET['to'] ?? '', date('Y-m-d'));
page_top('Reports');
echo '<div class="panel"><form class="inline">From <input type="date" name="from" value="'.e($from).'"> To <input type="date" name="to" value="'.e($to).'"><button>View</button></form> <button onclick="print()" class="gray">Print / Save PDF</button></div>';
$sales = rows('SELECT m.name, SUM(s.quantity) qty, SUM(s.total) total FROM sales s JOIN medicines m ON m.id=s.medicine_id WHERE DATE(s.sale_date) BETWEEN ? AND ? GROUP BY m.id, m.name ORDER BY total DESC', [$from, $to]);
cards(['Units sold' => array_sum(array_column($sales, 'qty')), 'Total sales' => peso(array_sum(array_column($sales, 'total')))]);
echo '<div class="panel"><h3>Sales Report</h3>';
table(['Medicine','Units sold','Total'], array_map(fn($s) => [e($s['name']), (int)$s['qty'], peso($s['total'])], $sales));
$f = forecast();
echo '</div><div class="panel"><h3>Stock Report (current)</h3>';
table(['Medicine','Stock','Stock value'], array_map(fn($m) => [e($m['name']), (int)$m['stock'], peso($m['stock'] * $m['price'])], $f));
echo '</div><div class="panel"><h3>Demand Report (next 30 days)</h3>';
table(['Medicine','Forecast','Suggested order','Risk'], array_map(fn($m) => [e($m['name']), $m['demand'], $m['suggest'], badge($m['risk'])], $f));
echo '</div>';
page_end();
