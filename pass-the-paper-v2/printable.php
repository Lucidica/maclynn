<?php
require_once __DIR__ . '/includes/helpers.php';
require_admin('admin/login.php');
$s = settings();
$skipEmpty = !empty($_GET['skipEmpty']);
page_header('Printable results');
?>
<div class="wrap">
<div class="no-print card row-actions">
  <button class="btn small" data-print-btn>Print / save as PDF</button>
  <a class="btn small secondary" href="admin/results.php">Back to results</a>
  <a class="btn small secondary" href="?skipEmpty=<?= $skipEmpty ? 0 : 1 ?>"><?= $skipEmpty ? 'Show everyone' : 'Hide people with no comments' ?></a>
</div>
<?=brand_logo('assets/', 'small')?>
<h1><?=h($s['title'] ?? APP_NAME)?> — Results</h1>
<p class="muted no-print">Generated <?=h(date('j M Y, H:i'))?></p>
<?php foreach(active_participants() as $target):
$stmt = db()->prepare('SELECT c.*, a.name AS author_name FROM comments c JOIN participants a ON a.id=c.author_participant_id WHERE c.target_participant_id=? AND c.skipped=0 ORDER BY c.created_at');
$stmt->execute([(int)$target['id']]); $comments = $stmt->fetchAll();
if ($skipEmpty && !$comments) continue; ?>
<div class="comment-card"><h2><?=h($target['name'])?></h2>
<?php if(!$comments): ?><p class="muted">No comments yet.</p><?php endif; ?>
<?php foreach($comments as $c): ?><div class="comment"><?=h($c['comment_text'])?><?php if(!$s['anonymous_mode']): ?> <span class="muted">— <?=h($c['author_name'])?></span><?php endif; ?></div><?php endforeach; ?>
</div>
<?php endforeach; ?></div>
<?php page_footer(); ?>
