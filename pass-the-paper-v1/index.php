<?php
require_once __DIR__ . '/includes/helpers.php';
$s = settings();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $participantId = (int)($_POST['participant_id'] ?? 0);
    $pin = trim($_POST['pin'] ?? '');
    $participant = participant_by_id($participantId);
    if (!$s['game_active']) {
        $error = 'The game is not active yet. Please wait for the organiser.';
    } elseif (!$participant || !$participant['active']) {
        $error = 'Please choose your name.';
    } elseif (!hash_equals((string)$s['pin'], $pin)) {
        $error = 'That PIN does not look right. Check the screen and try again.';
    } else {
        $_SESSION['participant_id'] = $participantId;
        redirect('play.php');
    }
}
page_header('Pass The Paper');
$participants = active_participants();
?>
<div class="wrap hero">
  <div class="card">
    <div class="logo">📄 Pass The Paper</div>
    <p class="sub">A quick, kind, slightly chaotic Lucidica appreciation game.</p>
    <?php if ($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
    <form method="post">
      <div class="field">
        <label for="participant_id">Who are you?</label>
        <select name="participant_id" id="participant_id" required>
          <option value="">Choose your name...</option>
          <?php foreach ($participants as $p): ?>
            <option value="<?=h($p['id'])?>"><?=h($p['name'])?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="pin">Game PIN</label>
        <input type="text" name="pin" id="pin" placeholder="Shown by organiser" autocomplete="off" required>
      </div>
      <button class="btn" type="submit">Start</button>
    </form>
  </div>
</div>
<?php page_footer(); ?>
