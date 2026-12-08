<?php
require 'config.php';
$me = require_role(['admin','pharmacist']);
$can = $me['role'] === 'pharmacist';
$fields = ['name'=>'Name','generic_name'=>'Generic name','category'=>'Category','form'=>'Form (e.g. 500mg tablet)','price'=>'Price','reorder_level'=>'Reorder level'];
$texts = ['uses_info'=>'Used for','usage_info'=>'Proper use','side_effects'=>'Possible side effects'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$can) go('medicines.php');
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        q('UPDATE medicines SET active=0 WHERE id=?', [$id]); log_activity("Deleted medicine #$id"); flash('Medicine deleted.'); go('medicines.php');
    }
    $d = [];
    foreach (array_keys($fields + $texts) as $k) $d[] = trim($_POST[$k] ?? '');
    $d[] = isset($_POST['rx_required']) ? 1 : 0;
    $cols = array_merge(array_keys($fields + $texts), ['rx_required']);
    if ($d[0] === '' || !is_numeric($_POST['price'] ?? '') || $_POST['price'] < 0 || (int)($_POST['reorder_level'] ?? -1) < 0) { flash('Check the name, price and reorder level.', false); go('medicines.php'); }
    // Optional photo: JPG, PNG or WEBP up to 2 MB, saved under a random name
    $image = null;
    $file = $_FILES['image'] ?? null;
    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
        $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime'] ?? ''] ?? null;
        if (!$ext || $file['size'] > 2 * 1024 * 1024) { flash('Photo must be a JPG, PNG or WEBP file up to 2 MB.', false); go('medicines.php'); }
        $image = bin2hex(random_bytes(12)).'.'.$ext;
        if (!move_uploaded_file($file['tmp_name'], __DIR__.'/uploads/'.$image)) { flash('Could not save the photo.', false); go('medicines.php'); }
    }

    if ($id) {
        if ($image) q('UPDATE medicines SET image=? WHERE id=?', [$image, $id]);
        q('UPDATE medicines SET '.implode('=?,', $cols).'=? WHERE id=?', array_merge($d, [$id])); log_activity("Updated medicine {$d[0]}"); flash('Medicine updated.');
    } else {
        $qty = (int)($_POST['quantity'] ?? 0); $exp = $_POST['expiry_date'] ?? '';
        if ($qty > 0 && $exp <= date('Y-m-d')) { flash('Opening stock needs a future expiry date.', false); go('medicines.php'); }
        q('INSERT INTO medicines ('.implode(',', $cols).') VALUES ('.rtrim(str_repeat('?,', count($cols)), ',').')', $d);
        $newId = $pdo->lastInsertId();
        if ($image) q('UPDATE medicines SET image=? WHERE id=?', [$image, $newId]);
        if ($qty > 0) q('INSERT INTO batches (medicine_id,quantity,expiry_date) VALUES (?,?,?)', [$newId, $qty, $exp]);
        log_activity("Added medicine {$d[0]}"); flash('Medicine added.');
    }
    go('medicines.php');
}

$edit = $can && isset($_GET['edit']) ? row('SELECT * FROM medicines WHERE id=? AND active=1', [(int)$_GET['edit']]) : false;
page_top('Medicine List');
if ($can) {
    echo '<div class="panel"><h3>'.($edit ? 'Edit Medicine' : 'Add Medicine').'</h3><form method="post" action="medicines.php" class="grid" enctype="multipart/form-data">'.csrf_field().'<input type="hidden" name="id" value="'.(int)($edit['id'] ?? 0).'">';
    foreach ($fields as $k => $label) {
        $type = $k === 'price' ? 'type="number" step="0.01" min="0" required' : ($k === 'reorder_level' ? 'type="number" min="0" required' : ($k === 'name' ? 'required' : ''));
        echo "<div><label>$label</label><input name=\"$k\" $type value=\"".e($edit[$k] ?? '').'"></div>';
    }
    if (!$edit) echo '<div><label>Opening stock</label><input type="number" name="quantity" min="0" value="0"></div><div><label>Expiry date</label><input type="date" name="expiry_date"></div>';
    echo '<div><label>Photo (optional, max 2 MB)</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>';
    foreach ($texts as $k => $label) echo "<div class=\"wide\"><label>$label</label><textarea name=\"$k\" rows=\"2\">".e($edit[$k] ?? '').'</textarea></div>';
    echo '<label><input type="checkbox" name="rx_required" style="width:auto"'.(!empty($edit['rx_required'])?' checked':'').'> Prescription required</label>';
    echo '<button>'.($edit ? 'Save changes' : 'Add medicine').'</button>'.($edit ? '<a class="btn gray" href="medicines.php">Cancel</a>' : '').'</form></div>';
}
$body = [];
foreach (medicines() as $m) {
    $photo = $m['image'] ? '<img class="thumb" src="uploads/'.e($m['image']).'" alt="">' : icon('pill');
    $r = [$photo, e($m['name']), e($m['generic_name']), e($m['category']), e($m['form']), peso($m['price']), (int)$m['stock'], $m['rx_required'] ? 'Yes' : 'No'];
    if ($can) $r[] = '<a class="btn" href="?edit='.(int)$m['id'].'">Edit</a> <form method="post" class="inline" onsubmit="return confirm(\'Delete this medicine?\')">'.csrf_field().'<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int)$m['id'].'"><button class="red">Delete</button></form>';
    $body[] = $r;
}
echo '<div class="panel"><h3>Registered Medicines</h3>';
table(array_merge(['Photo','Name','Generic','Category','Form','Price','Stock','Rx'], $can ? ['Action'] : []), $body);
echo '</div>';
page_end();
