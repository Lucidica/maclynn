<?php
require_once __DIR__ . '/includes/helpers.php';
$s = settings();
$error = '';
$warning = '';
$token = device_token();
$selectedId = (int)($_POST['participant_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $participantId = (int)($_POST['participant_id'] ?? 0);
    $pin = trim($_POST['pin'] ?? '');
    $force = !empty($_POST['force']);
    $participant = participant_by_id($participantId);
    if (!$s['game_active']) {
        $error = 'The game is not active yet. Please wait for the organiser.';
    } elseif (!$participant || !$participant['active']) {
        $error = 'Please choose your name.';
    } elseif (!hash_equals((string)$s['pin'], $pin)) {
        $error = 'That PIN does not look right. Check the screen and try again.';
    } elseif (!claim_participant($participantId, $token, $force)) {
        $warning = h($participant['name']) . ' looks like it’s already active on another phone. If that’s not you, please double-check your name in the list. If it is you, tap continue below.';
    } else {
        session_regenerate_id(true);
        $_SESSION['participant_id'] = $participantId;
        redirect('play.php');
    }
}
page_header(h($s['title'] ?? APP_NAME));
$participants = active_participants();
?>
<div class="wrap hero">
  <div class="card">
    <?=brand_logo()?>
    <div class="logo"><?=h($s['title'] ?? 'Pass The Paper')?></div>
    <p class="sub">A quick, kind, slightly chaotic Lucidica appreciation game.</p>
    <?php if ($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
    <?php if ($warning): ?>
      <div class="warning">
        <?=$warning /* pre-escaped above */?>
        <form method="post" style="margin-top:12px">
          <?=csrf_field()?>
          <input type="hidden" name="participant_id" value="<?=h($selectedId)?>">
          <input type="hidden" name="pin" value="<?=h($_POST['pin'] ?? '')?>">
          <input type="hidden" name="force" value="1">
          <button class="btn secondary" type="submit">Yes, this is me — continue</button>
        </form>
      </div>
    <?php endif; ?>
    <form method="post">
      <?=csrf_field()?>
      <div class="field">
        <label for="participant_id">Who are you?</label>
        <select name="participant_id" id="participant_id" required>
          <option value="">Choose your name...</option>
          <?php foreach ($participants as $p): ?>
            <option value="<?=h($p['id'])?>" <?= $selectedId === (int)$p['id'] ? 'selected' : '' ?>><?=h($p['name'])?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="pin">Game PIN</label>
        <input type="text" name="pin" id="pin" placeholder="Shown by organiser" autocomplete="off" autocapitalize="characters" inputmode="text" required>
      </div>
      <button class="btn" type="submit">Start</button>
    </form>
  </div>
</div>
<?php page_footer(); ?>
