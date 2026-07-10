<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_header.php';
require_admin();
$s = settings();
admin_header('Results', 'results');
?>
<div class="card row-actions"><a class="btn small" href="export.php">Export CSV</a><a class="btn small secondary" href="../printable.php">Printable</a><a class="btn small secondary" href="../reveal.php">Reveal mode</a></div>
<?php foreach(active_participants() as $target):
$stmt = db()->prepare('SELECT c.*, a.name AS author_name FROM comments c JOIN participants a ON a.id=c.author_participant_id WHERE c.target_participant_id=? AND c.skipped=0 ORDER BY c.created_at');
$stmt->execute([(int)$target['id']]); $comments = $stmt->fetchAll(); ?>
<div class="comment-card"><h2><?=h($target['name'])?> <span class="muted">(<?=count($comments)?> comments)</span></h2>
<?php if(!$comments): ?><p class="muted">No comments yet.</p><?php endif; ?>
<?php foreach($comments as $c): ?><div class="comment"><?=h($c['comment_text'])?><?php if(!$s['anonymous_mode']): ?> <span class="muted">— <?=h($c['author_name'])?></span><?php endif; ?></div><?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php admin_footer(); ?>
