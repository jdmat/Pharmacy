<?php
// Database settings (XAMPP default: user "root", no password)
const DB_HOST = '127.0.0.1';
const DB_NAME = 'pharma_db';
const DB_USER = 'root';
const DB_PASS = '';

date_default_timezone_set('Asia/Manila');
session_start();

try {
    $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+08:00'");
    // Adds the photo column to databases imported from an earlier version
    if (!$pdo->query("SHOW COLUMNS FROM medicines LIKE 'image'")->fetch()) $pdo->exec('ALTER TABLE medicines ADD image VARCHAR(100) NULL');
} catch (PDOException $ex) {
    exit('Cannot connect to the database. Start MySQL in XAMPP and import database.sql.');
}

function q(string $sql, array $p = []): PDOStatement { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []) { return q($sql, $p)->fetch(); }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function peso($v): string { return '₱' . number_format((float)$v, 2); }
function go(string $url): void { header("Location: $url"); exit; }
function flash(string $msg, bool $ok = true): void { $_SESSION['flash'] = [$msg, $ok]; }

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.csrf().'">'; }
function check_csrf(): void {
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Session expired. Please refresh the page.'); }
}
function log_activity(string $action): void {
    q('INSERT INTO activity_logs (user_id, action) VALUES (?,?)', [$_SESSION['uid'] ?? null, $action]);
}
function user() {
    static $u = null;
    if ($u === null) $u = isset($_SESSION['uid']) ? row("SELECT * FROM users WHERE id=? AND status='active'", [$_SESSION['uid']]) : false;
    return $u;
}
function home_of(string $role): string {
    return ['admin'=>'admin.php','pharmacist'=>'pharmacist.php','customer'=>'customer.php','supplier'=>'supplier/index.php'][$role];
}
function require_role(array $roles, string $root = ''): array {
    $u = user();
    if (!$u) go($root.'index.php');
    if (!in_array($u['role'], $roles, true)) go($root.home_of($u['role']));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') check_csrf();
    return $u;
}

// Sellable stock (expired batches excluded)
const STOCK_SQL = "(SELECT COALESCE(SUM(b.quantity),0) FROM batches b WHERE b.medicine_id=m.id AND b.expiry_date > CURDATE())";

function medicines(): array {
    return rows("SELECT m.*, ".STOCK_SQL." AS stock,
        (SELECT MIN(b.expiry_date) FROM batches b WHERE b.medicine_id=m.id AND b.quantity>0 AND b.expiry_date>CURDATE()) AS next_expiry
        FROM medicines m WHERE m.active=1 ORDER BY m.name");
}

/* Demand forecast: weighted moving average of the last three 30-day periods
   (newest 50%, middle 30%, oldest 20%). */
function forecast(): array {
    $out = [];
    foreach (medicines() as $m) {
        $p = [];
        for ($i = 0; $i < 3; $i++) {
            $from = ($i + 1) * 30; $to = $i * 30;
            $p[$i] = (int)val("SELECT COALESCE(SUM(quantity),0) FROM sales WHERE medicine_id=?
                AND sale_date > NOW() - INTERVAL $from DAY AND sale_date <= NOW() - INTERVAL $to DAY", [$m['id']]);
        }
        $demand = (int)ceil($p[0]*0.5 + $p[1]*0.3 + $p[2]*0.2);
        $incoming = (int)val("SELECT COALESCE(SUM(i.quantity),0) FROM order_items i JOIN orders o ON o.id=i.order_id
            WHERE i.medicine_id=? AND o.status IN ('Pending','Accepted','Preparing','Out for Delivery','Delivered')", [$m['id']]);
        $stock = (int)$m['stock'];
        $days = $demand > 0 ? (int)floor($stock / ($demand / 30)) : null;
        $suggest = max(0, $demand + (int)$m['reorder_level'] - $stock - $incoming);
        if ($stock === 0) $risk = 'Out of stock';
        elseif ($stock <= $m['reorder_level'] || ($days !== null && $days <= 14)) $risk = 'High';
        elseif ($days !== null && $days <= 30) $risk = 'Medium';
        elseif ($demand > 0 && $stock > $demand * 4) $risk = 'Overstock';
        else $risk = 'OK';
        $out[] = $m + ['p'=>$p, 'demand'=>$demand, 'incoming'=>$incoming, 'days'=>$days, 'suggest'=>$suggest, 'risk'=>$risk];
    }
    return $out;
}

function badge(string $text): string {
    $c = ['OK'=>'green','Received'=>'green','active'=>'green','Accepted'=>'blue','Preparing'=>'blue','Out for Delivery'=>'blue','Delivered'=>'blue',
          'Pending'=>'orange','pending'=>'orange','Medium'=>'orange','Overstock'=>'orange','Low stock'=>'orange',
          'High'=>'red','Out of stock'=>'red','Rejected'=>'red','Cancelled'=>'red','inactive'=>'red','Expired'=>'red'][$text] ?? 'blue';
    return "<span class=\"badge $c\">".e($text)."</span>";
}

// Simple table; every cell must already be escaped
function table(array $head, array $body): void {
    echo '<div class="table-wrap"><table><tr>';
    foreach ($head as $h) echo "<th>$h</th>";
    echo '</tr>';
    foreach ($body as $r) { echo '<tr>'; foreach ($r as $c) echo "<td>$c</td>"; echo '</tr>'; }
    if (!$body) echo '<tr><td colspan="'.count($head).'" class="empty">No records found.</td></tr>';
    echo '</table></div>';
}
function icon(string $name): string {
    $paths = [
        'home'=>'<path d="M3 11l9-8 9 8M5 10v10h14V10"/>',
        'users'=>'<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M16 4a4 4 0 010 8M18 15c3 1 4 3 4 6"/>',
        'pill'=>'<path d="M10.5 3.5a5 5 0 017 7l-7 7a5 5 0 01-7-7zM7 7l7 7"/>',
        'box'=>'<path d="M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8"/>',
        'cart'=>'<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l3 12h11l2-8H6"/>',
        'truck'=>'<path d="M2 6h12v10H2zM14 10h4l3 3v3h-7"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'chart'=>'<path d="M3 3v18h18M7 15l4-5 3 3 5-7"/>',
        'file'=>'<path d="M6 3h8l5 5v13H6zM14 3v5h5M9 13h7M9 17h7"/>',
        'chat'=>'<path d="M21 12a8 8 0 01-8 8H4l2-3a8 8 0 1115-5z"/>',
        'alert'=>'<path d="M12 3l10 18H2zM12 10v5M12 18v.5"/>',
        'moon'=>'<path d="M20 14A8 8 0 0110 4a8 8 0 1010 10z"/>',
        'logout'=>'<path d="M10 4H4v16h6M15 8l4 4-4 4M19 12H9"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';
}
function cards(array $items): void {
    echo '<div class="cards">';
    foreach ($items as $label => $v) {
        $l = strtolower($label);
        $name = 'chart'; $tone = 'blue';
        if (str_contains($l, 'user')) $name = 'users';
        elseif (preg_match('/expired|low|restock/', $l)) { $name = 'alert'; $tone = 'red'; }
        elseif (str_contains($l, 'pending') || str_contains($l, 'new')) { $name = 'file'; $tone = 'orange'; }
        elseif (str_contains($l, 'medicine')) $name = 'pill';
        elseif (preg_match('/order|progress/', $l)) $name = 'truck';
        elseif (preg_match('/sale|sold|completed/', $l)) { $name = 'cart'; $tone = 'green'; }
        echo '<div class="card"><span class="tile '.$tone.'">'.icon($name).'</span><div><p>'.e($label).'</p><h2>'.e($v).'</h2></div></div>';
    }
    echo '</div>';
}

// Welcome banner with quick action buttons: [href, icon, label]
function banner(string $text, array $actions): void {
    $h = (int)date('G');
    $hello = $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
    echo '<section class="banner"><div><h2>'.$hello.', '.e(explode(' ', user()['full_name'])[0]).'!</h2><p>'.e($text).'</p></div>';
    echo '<div class="art" aria-hidden="true"><i></i><i></i><i></i></div></section><div class="quick">';
    foreach ($actions as [$href, $ic, $label]) echo '<a href="'.$href.'"><span class="tile blue">'.icon($ic).'</span>'.e($label).'</a>';
    echo '</div>';
}

// Donut chart of stock health
function stock_donut(array $meds): void {
    $out = count(array_filter($meds, fn($m) => $m['stock'] == 0));
    $low = count(array_filter($meds, fn($m) => $m['stock'] > 0 && $m['stock'] <= $m['reorder_level']));
    $ok = count($meds) - $out - $low;
    $total = max(1, count($meds));
    $a = round($ok / $total * 100, 2); $b = round(($ok + $low) / $total * 100, 2);
    echo '<div class="panel"><h3>Stock Health</h3><div class="donut-wrap">';
    echo "<div class=\"donut\" style=\"background:conic-gradient(#1c9a62 0 $a%,#f0a229 $a% $b%,#d94343 $b% 100%)\"><span><b>$ok/".count($meds)."</b>healthy</span></div>";
    echo "<ul><li><i style=\"background:#1c9a62\"></i>In stock: <b>$ok</b></li><li><i style=\"background:#f0a229\"></i>Low stock: <b>$low</b></li><li><i style=\"background:#d94343\"></i>Out of stock: <b>$out</b></li></ul></div></div>";
}

// Bar chart of sales for the last 7 days
function sales_chart(): void {
    $data = [];
    for ($i = 6; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-$i days"));
        $data[$day] = (float)val('SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(sale_date)=?', [$day]);
    }
    $max = max(1, max($data));
    echo '<div class="panel"><h3>Sales, Last 7 Days</h3><div class="columns">';
    foreach ($data as $day => $v) echo '<div><small>'.peso($v).'</small><span style="height:'.round($v / $max * 130).'px"></span><small>'.date('D', strtotime($day)).'</small></div>';
    echo '</div></div>';
}

function page_top(string $title): void {
    $u = user();
    $menu = [
        'admin' => ['admin.php'=>'Dashboard','users.php'=>'User Accounts','medicines.php'=>'Medicine List','inventory.php'=>'Inventory','sales.php'=>'Sales','forecast.php'=>'Demand Forecast','reports.php'=>'Reports'],
        'pharmacist' => ['pharmacist.php'=>'Dashboard','medicines.php'=>'Medicine List','inventory.php'=>'Inventory','sales.php'=>'Sales','orders.php'=>'Supplier Orders','forecast.php'=>'Demand Forecast','reports.php'=>'Reports'],
        'customer' => ['customer.php'=>'Dashboard','chatbot.php'=>'AI Chatbot'],
    ][$u['role']];
    $here = basename($_SERVER['PHP_SELF']);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>'.e($title).' - PharmaForecast</title><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="dashboard.css"><script>try{if(localStorage.getItem("pf_theme")==="dark")document.documentElement.classList.add("dark")}catch(e){}</script></head><body>';
    echo '<aside><div class="brand"><div class="logo">✚</div><h2>PharmaForecast</h2></div><nav>';
    $icons = ['admin.php'=>'home','pharmacist.php'=>'home','customer.php'=>'home','users.php'=>'users','medicines.php'=>'pill','inventory.php'=>'box','sales.php'=>'cart','orders.php'=>'truck','forecast.php'=>'chart','reports.php'=>'file','chatbot.php'=>'chat','profile.php'=>'users'];
    $menu['profile.php'] = 'My Profile';
    foreach ($menu as $href => $label) echo '<a href="'.$href.'"'.($here===$href?' class="on"':'').'>'.icon($icons[$href]).$label.'</a>';
    echo '</nav><button type="button" id="theme" class="theme">'.icon('moon').'<span>Dark mode</span></button><a class="logout" href="logout.php">'.icon('logout').'Logout</a></aside><main>';
    echo '<header><h1>'.e($title).'</h1><div class="who"><span class="avatar">'.e(mb_strtoupper(mb_substr($u['full_name'],0,1))).'</span><div><b>'.e($u['full_name']).'</b><small>'.e(ucfirst($u['role'])).' · '.date('M j, Y').'</small></div></div></header>';
    if (!empty($_SESSION['flash'])) {
        [$m, $ok] = $_SESSION['flash']; unset($_SESSION['flash']);
        echo '<div class="alert'.($ok?'':' error').'">'.e($m).'</div>';
    }
}
function page_end(): void { echo '</main><script src="ui.js"></script></body></html>'; }
