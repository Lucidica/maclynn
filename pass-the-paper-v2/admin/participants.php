<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_header.php';
require_admin(); check_csrf();
$notice = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_name'])) {
        $name = trim($_POST['add_name']);
        if ($name === '') {
            $error = 'Enter a name to add.';
        } elseif (mb_strlen($name) > 100) {
            $error = 'Names must be 100 characters or fewer.';
        } else {
            $max = (int)db()->query('SELECT COALESCE(MAX(sort_order),0) FROM participants')->fetchColumn();
            try {
                $stmt = db()->prepare('INSERT INTO participants (name, active, sort_order) VALUES (?,1,?)');
                $stmt->execute([$name, $max + 1]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $error = 'That name already exists.';
                } else {
                    throw $e;
                }
            }
        }
    } elseif (isset($_POST['save'])) {
        $names = $_POST['name'] ?? [];
        $dupe = false;
        foreach ($names as $id => $name) {
            $name = trim($name);
            if ($name === '' || mb_strlen($name) > 100) { $dupe = true; continue; }
            $active = isset($_POST['active'][$id]) ? 1 : 0;
            try {
                $stmt = db()->prepare('UPDATE participants SET name=?, active=? WHERE id=?');
                $stmt->execute([$name, $active, (int)$id]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') { $dupe = true; } else { throw $e; }
            }
        }
        if ($dupe) $error = 'Some names were skipped — blank, too long, or duplicate.';
    } elseif (isset($_POST['release_id'])) {
        release_claim((int)$_POST['release_id']);
        $notice = 'Released.';
    }
    if (!$error) redirect('participants.php');
}
$rows = db()->query('SELECT * FROM participants ORDER BY sort_order, name')->fetchAll();
admin_header('Participants', 'participants');
?>
<?php if($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
<?php if($notice): ?><div class="notice"><?=h($notice)?></div><?php endif; ?>
<div class="card">
  <form method="post"><?=csrf_field()?><div class="field"><label>Add participant</label><input type="text" name="add_name" placeholder="Name" maxlength="100"></div><button class="btn" type="submit">Add</button></form>
</div>
<p class="muted small" style="margin:0 0 10px">Untick "Active" to remove someone from the game (e.g. they didn't show up). Comments already written about them stay in the database but won't appear in Reveal, Printable or Results until they're active again — don't deactivate someone mid-event who already has comments waiting to be seen.</p>
<form method="post" class="card"><?=csrf_field()?><input type="hidden" name="save" value="1">
<table class="table"><thead><tr><th>Name</th><th>Active</th><th>Device</th></tr></thead><tbody>
<?php foreach($rows as $r):
  $claimed = !empty($r['claim_token']);
?>
<tr>
  <td><input type="text" name="name[<?=h($r['id'])?>]" value="<?=h($r['name'])?>" maxlength="100"></td>
  <td><input type="checkbox" name="active[<?=h($r['id'])?>]" <?= $r['active'] ? 'checked' : '' ?>></td>
  <td>
    <?php if ($claimed): ?>
      <span class="pill pill-in_progress">In use</span>
    <?php else: ?>
      <span class="muted">Free</span>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table><p><button class="btn" type="submit">Save participants</button></p></form>
<div class="card">
  <h2>Release a stuck device claim</h2>
  <p class="muted">If someone joined on the wrong phone or is locked out of their name, release it here so they can rejoin.</p>
  <form method="post" class="row-actions">
    <?=csrf_field()?>
    <select name="release_id">
      <?php foreach($rows as $r): if(empty($r['claim_token'])) continue; ?>
        <option value="<?=h($r['id'])?>"><?=h($r['name'])?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn secondary small" type="submit">Release</button>
  </form>
</div>
<?php admin_footer(); ?>
