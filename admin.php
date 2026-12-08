<?php
require 'config.php';
require_role(['admin']);
page_top('Admin Dashboard');
$f = forecast();
banner("Here is what is happening in your pharmacy today.", [['users.php','users','Manage users'], ['inventory.php','box','Check stocks'], ['forecast.php','chart','View forecast'], ['reports.php','file','Open reports']]);
cards([
    'Users' => val('SELECT COUNT(*) FROM users'),
    'Pending approvals' => val("SELECT COUNT(*) FROM users WHERE status='pending'"),
    'Medicines' => count($f),
    'Need restocking' => count(array_filter($f, fn($m) => $m['suggest'] > 0)),
    'Sales today' => peso(val('SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(sale_date)=CURDATE()')),
    'Sales last 30 days' => peso(val('SELECT COALESCE(SUM(total),0) FROM sales WHERE sale_date > NOW() - INTERVAL 30 DAY')),
]);
echo '<div class="split">';
sales_chart();
stock_donut($f);
echo '</div>';
echo '<div class="panel"><h3>System Activities</h3>';
$logs = rows('SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 20');
table(['Date','User','Activity'], array_map(fn($l) => [e($l['created_at']), e($l['full_name'] ?? 'Guest'), e($l['action'])], $logs));
echo '</div>';
page_end();
