<?php
require_once __DIR__ . '/includes/helpers.php';
$s = settings();
$authorId = (int)($_SESSION['participant_id'] ?? 0);
$author = participant_by_id($authorId);
if (!$author || !$author['active']) redirect('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $targetId = (int)($_POST['target_id'] ?? 0);
    $comment = trim($_POST['comment_text'] ?? '');
    $skip = (int)($_POST['skip'] ?? 0) === 1;
    $target = participant_by_id($targetId);
    if (!$target || !$target['active'] || $targetId === $authorId) {
        $error = 'Something went wrong with that person. Please try the next one.';
    } elseif ($skip && !$s['allow_skip']) {
        $error = 'Skipping is switched off — add a quick word or phrase.';
    } elseif (!$skip && $comment === '') {
        $error = 'Add a quick kind word or phrase before moving on.';
    } elseif (mb_strlen($comment) > 160) {
        $error = 'Keep it short — 160 characters max.';
    } elseif (!$skip && is_flagged_comment($comment)) {
        $error = 'Let’s keep this kind, warm, funny or thoughtful. Try a different phrase.';
    } else {
        $stmt = db()->prepare('INSERT IGNORE INTO comments (author_participant_id, target_participant_id, comment_text, skipped) VALUES (?, ?, ?, ?)');
        $stmt->execute([$authorId, $targetId, $skip ? '' : $comment, $skip ? 1 : 0]);
        redirect('play.php');
    }
}
$target = next_target_for($authorId);
if (!$target) redirect('done.php');
$progress = progress_for($authorId);
page_header('Play - Pass The Paper');
$percent = $progress['total'] > 0 ? round(($progress['done'] / $progress['total']) * 100) : 0;
?>
<div class="wrap">
  <div class="topbar"><strong><?=h($author['name'])?></strong><span><?=h($progress['done'] + 1)?> of <?=h($progress['total'])?></span></div>
  <div class="progress"><div class="bar" style="width: <?=$percent?>%"></div></div>
  <div class="card">
    <div class="timer" data-timer><?=h((int)$s['timer_seconds'])?></div>
    <p class="prompt">Write something about...</p>
    <div class="person-name"><?=h($target['name'])?></div>
    <div class="notice">Keep it kind, warm, funny or thoughtful — this is appreciation, not feedback.</div>
    <?php if ($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
    <p class="muted" data-time-note></p>
    <form method="post" data-play-form data-seconds="<?=h((int)$s['timer_seconds'])?>" data-allow-skip="<?=h((int)$s['allow_skip'])?>">
      <input type="hidden" name="target_id" value="<?=h($target['id'])?>">
      <input type="hidden" name="skip" value="0">
      <div class="field">
        <label for="comment_text">Your word or phrase</label>
        <textarea name="comment_text" id="comment_text" maxlength="160" placeholder="e.g. Calm under pressure" autofocus></textarea>
      </div>
      <button class="btn" type="submit">Send and next</button>
      <?php if ($s['allow_skip']): ?>
        <button class="btn secondary" type="submit" onclick="this.form.skip.value='1'" style="margin-top:12px">Skip</button>
      <?php endif; ?>
    </form>
  </div>
</div>
<?php page_footer(); ?>
