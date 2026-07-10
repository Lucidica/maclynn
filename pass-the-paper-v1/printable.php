<?php
require_once __DIR__ . '/includes/helpers.php';
$s = settings();
page_header('Printable results');
?>
<div class="wrap"><div class="no-print"><p><button class="btn small" onclick="window.print()">Print / save as PDF</button> <a class="btn small secondary" href="admin/results.php">Back to results</a></p></div>
<h1>Pass The Paper Results</h1>
<?php foreach(active_participants() as $target):
$stmt = db()->prepare('SELECT c.*, a.name AS author_name FROM comments c JOIN participants a ON a.id=c.author_participant_id WHERE c.target_participant_id=? AND c.skipped=0 ORDER BY c.created_at');
$stmt->execute([(int)$target['id']]); $comments = $stmt->fetchAll(); ?>
<div class="comment-card"><h2><?=h($target['name'])?></h2>
<?php if(!$comments): ?><p class="muted">No comments yet.</p><?php endif; ?>
<?php foreach($comments as $c): ?><div class="comment"><?=h($c['comment_text'])?><?php if(!$s['anonymous_mode']): ?> <span class="muted">— <?=h($c['author_name'])?></span><?php endif; ?></div><?php endforeach; ?>
</div>
<?php endforeach; ?></div>
<?php page_footer(); ?>
