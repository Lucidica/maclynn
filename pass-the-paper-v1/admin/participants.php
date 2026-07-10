<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_header.php';
require_admin(); check_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_name'])) {
        $name = trim($_POST['add_name']);
        if ($name !== '') {
            $max = (int)db()->query('SELECT COALESCE(MAX(sort_order),0) FROM participants')->fetchColumn();
            $stmt = db()->prepare('INSERT IGNORE INTO participants (name, active, sort_order) VALUES (?,1,?)');
            $stmt->execute([$name, $max + 1]);
        }
    } elseif (isset($_POST['save'])) {
        foreach ($_POST['name'] ?? [] as $id => $name) {
            $active = isset($_POST['active'][$id]) ? 1 : 0;
            $stmt = db()->prepare('UPDATE participants SET name=?, active=? WHERE id=?');
            $stmt->execute([trim($name), $active, (int)$id]);
        }
    }
    redirect('participants.php');
}
$rows = db()->query('SELECT * FROM participants ORDER BY sort_order, name')->fetchAll();
admin_header('Participants');
?>
<div class="card">
  <form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><div class="field"><label>Add participant</label><input type="text" name="add_name" placeholder="Name"></div><button class="btn" type="submit">Add</button></form>
</div>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="save" value="1">
<table class="table"><thead><tr><th>Name</th><th>Active</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><input type="text" name="name[<?=h($r['id'])?>]" value="<?=h($r['name'])?>"></td><td><input type="checkbox" name="active[<?=h($r['id'])?>]" <?= $r['active'] ? 'checked' : '' ?>></td></tr><?php endforeach; ?>
</tbody></table><p><button class="btn" type="submit">Save participants</button></p></form>
<?php admin_footer(); ?>
