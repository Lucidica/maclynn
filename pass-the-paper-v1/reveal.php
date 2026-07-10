<?php
require_once __DIR__ . '/includes/helpers.php';
$participants = active_participants();
$idx = max(0, (int)($_GET['i'] ?? 0));
if ($idx >= count($participants)) $idx = 0;
$target = $participants[$idx] ?? null;
$s = settings();
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reveal - Pass The Paper</title><link rel="stylesheet" href="assets/app.css"></head><body class="reveal"><div class="wrap">
<div class="card">
<?php if(!$target): ?><h1>No participants</h1><?php else:
$stmt = db()->prepare('SELECT c.*, a.name AS author_name FROM comments c JOIN participants a ON a.id=c.author_participant_id WHERE c.target_participant_id=? AND c.skipped=0 ORDER BY RAND()');
$stmt->execute([(int)$target['id']]); $comments = $stmt->fetchAll(); ?>
<div class="reveal-name"><?=h($target['name'])?></div>
<?php if(!$comments): ?><p class="reveal-comment">No comments yet.</p><?php endif; ?>
<?php foreach($comments as $c): ?><p class="reveal-comment">“<?=h($c['comment_text'])?>”<?php if(!$s['anonymous_mode']): ?><br><span class="muted">— <?=h($c['author_name'])?></span><?php endif; ?></p><?php endforeach; ?>
<div class="row-actions no-print"><a class="btn small secondary" href="?i=<?=max(0,$idx-1)?>">Previous</a><a class="btn small" href="?i=<?=($idx+1)%max(1,count($participants))?>">Next</a><a class="btn small secondary" href="?i=<?=random_int(0,max(0,count($participants)-1))?>">Surprise me</a><a class="btn small secondary" href="admin/index.php">Admin</a></div>
<?php endif; ?>
</div></div></body></html>
