<?php
require 'config.php';
require_role(['admin','pharmacist']);
page_top('Demand Forecasting');
$f = forecast();
usort($f, fn($a, $b) => $b['demand'] <=> $a['demand']);
echo '<div class="panel"><h3>Predicted Needs for the Next 30 Days</h3>';
table(['Medicine','61-90 days ago','31-60 days ago','Last 30 days','Forecast','Stock','Runs out in','On order','Suggested order','Risk'], array_map(fn($m) => [
    e($m['name']), $m['p'][2], $m['p'][1], $m['p'][0], '<b>'.$m['demand'].'</b>', (int)$m['stock'],
    $m['days'] === null ? '-' : $m['days'].' days', $m['incoming'], '<b>'.$m['suggest'].'</b>', badge($m['risk'])], $f));
echo '<p class="note">Method: weighted moving average (50% last 30 days, 30% previous, 20% oldest). Suggested order = forecast + reorder level − stock − on order. This is an estimate; the pharmacist makes the final decision.</p></div>';
echo '<div class="panel"><h3>Demand Chart (forecast units)</h3>';
$max = max(1, ...array_merge([1], array_column($f, 'demand')));
table(['Medicine','','Units'], array_map(fn($m) => [e($m['name']), '<div style="width:300px"><div class="bar" style="width:'.round($m['demand']/$max*100).'%"></div></div>', $m['demand']], $f));
echo '</div>';
page_end();
