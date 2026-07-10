<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_header.php';
require_admin(); check_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = db()->prepare('UPDATE game_settings SET title=?, pin=?, timer_seconds=?, anonymous_mode=?, allow_skip=?, game_active=? WHERE id=1');
    $stmt->execute([
        trim($_POST['title'] ?? 'Pass The Paper'),
        trim($_POST['pin'] ?? 'SAD2026'),
        max(5, min(60, (int)($_POST['timer_seconds'] ?? 15))),
        isset($_POST['anonymous_mode']) ? 1 : 0,
        isset($_POST['allow_skip']) ? 1 : 0,
        isset($_POST['game_active']) ? 1 : 0,
    ]);
    redirect('settings.php');
}
$s = settings();
admin_header('Settings');
?>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
  <div class="field"><label>Game title</label><input type="text" name="title" value="<?=h($s['title'])?>"></div>
  <div class="field"><label>Game PIN</label><input type="text" name="pin" value="<?=h($s['pin'])?>"></div>
  <div class="field"><label>Timer seconds</label><input type="number" name="timer_seconds" min="5" max="60" value="<?=h($s['timer_seconds'])?>"></div>
  <label class="checkbox-row"><input type="checkbox" name="anonymous_mode" <?= $s['anonymous_mode'] ? 'checked' : '' ?>> Anonymous mode</label>
  <label class="checkbox-row"><input type="checkbox" name="allow_skip" <?= $s['allow_skip'] ? 'checked' : '' ?>> Allow skip</label>
  <label class="checkbox-row"><input type="checkbox" name="game_active" <?= $s['game_active'] ? 'checked' : '' ?>> Game active</label>
  <button class="btn" type="submit">Save settings</button>
</form>
<?php admin_footer(); ?>
