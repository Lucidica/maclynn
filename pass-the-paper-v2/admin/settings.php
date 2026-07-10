<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_header.php';
require_admin(); check_csrf();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '') ?: 'Pass The Paper';
    $pin = trim($_POST['pin'] ?? '');
    if ($pin === '' || mb_strlen($pin) > 50) {
        $error = 'PIN cannot be empty and must be 50 characters or fewer.';
    } else {
        $stmt = db()->prepare('UPDATE game_settings SET title=?, pin=?, timer_seconds=?, anonymous_mode=?, allow_skip=?, game_active=? WHERE id=1');
        $stmt->execute([
            mb_substr($title, 0, 150),
            $pin,
            max(5, min(60, (int)($_POST['timer_seconds'] ?? 15))),
            isset($_POST['anonymous_mode']) ? 1 : 0,
            isset($_POST['allow_skip']) ? 1 : 0,
            isset($_POST['game_active']) ? 1 : 0,
        ]);
        redirect('settings.php');
    }
}
$s = settings();
admin_header('Settings', 'settings');
?>
<?php if($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
<form method="post" class="card"><?=csrf_field()?>
  <div class="field"><label>Game title</label><input type="text" name="title" value="<?=h($s['title'])?>" maxlength="150"></div>
  <div class="field"><label>Game PIN</label><input type="text" name="pin" value="<?=h($s['pin'])?>" maxlength="50"></div>
  <div class="field"><label>Timer seconds</label><input type="number" name="timer_seconds" min="5" max="60" value="<?=h($s['timer_seconds'])?>"></div>
  <label class="checkbox-row"><input type="checkbox" name="anonymous_mode" <?= $s['anonymous_mode'] ? 'checked' : '' ?>> Anonymous mode</label>
  <label class="checkbox-row"><input type="checkbox" name="allow_skip" <?= $s['allow_skip'] ? 'checked' : '' ?>> Allow skip</label>
  <label class="checkbox-row"><input type="checkbox" name="game_active" <?= $s['game_active'] ? 'checked' : '' ?>> Game active</label>
  <button class="btn" type="submit">Save settings</button>
</form>
<div class="card">
  <p class="muted">Reveal mode and printable results now require admin login (they used to be open to anyone with the link) — sign in on the projector laptop once and it will stay signed in for the session.</p>
</div>
<?php admin_footer(); ?>
