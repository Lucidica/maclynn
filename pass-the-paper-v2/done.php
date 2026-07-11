<?php
require_once __DIR__ . '/includes/helpers.php';
$s = settings();
$authorId = (int)($_SESSION['participant_id'] ?? 0);
$author = participant_by_id($authorId);
if ($author && !$s['results_released']) {
    $progress = progress_for($authorId);
    if ($progress['done'] < $progress['total']) {
        redirect('play.php');
    }
}
$comments = ($author && $s['results_released'])
    ? comments_received_by($authorId, !$s['anonymous_mode'])
    : [];
page_header('Done - Pass The Paper');
?>
<div class="wrap hero">
  <div class="card">
    <?=brand_logo()?>
    <?php if ($s['results_released'] && $author): ?>
      <div class="logo">💌 Your comments</div>
      <p class="sub">Here’s what people wrote about <?=h($author['name'])?> — just for you, nobody else can see this list.</p>
    <?php else: ?>
      <div class="logo">🎉 You’re done</div>
      <p class="sub">Thanks<?= $author ? ', ' . h($author['name']) : '' ?>. You have successfully passed the paper.</p>
      <p class="notice">The organiser will release everyone's personal comments here once the exercise has finished — check back and refresh this page.</p>
    <?php endif; ?>
  </div>
  <?php if ($s['results_released'] && $author): ?>
    <?php if (!$comments): ?>
      <div class="card"><p class="muted">No comments came in for you this time — sorry!</p></div>
    <?php else: ?>
      <div class="card no-print row-actions center"><button class="btn small" data-print-btn>Print / Save as PDF</button></div>
      <?php foreach ($comments as $c): ?>
        <div class="comment-card"><div class="comment">“<?=h($c['comment_text'])?>”<?php if (!$s['anonymous_mode']): ?> <span class="muted">— <?=h($c['author_name'])?></span><?php endif; ?></div></div>
      <?php endforeach; ?>
    <?php endif; ?>
  <?php endif; ?>
  <form method="post" action="switch.php" class="row-actions center"><?=csrf_field()?><button class="link-btn" type="submit">Not you? Switch identity</button></form>
</div>
<?php page_footer(); ?>
