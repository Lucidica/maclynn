<?php
require_once __DIR__ . '/includes/helpers.php';
require_admin('admin/login.php');

$participants = active_participants();
$count = count($participants);
$skipEmpty = !empty($_GET['skipEmpty']);
$qs = $skipEmpty ? '&skipEmpty=1' : '';

function comments_for_target(int $targetId): array {
    $stmt = db()->prepare('SELECT c.*, a.name AS author_name FROM comments c JOIN participants a ON a.id=c.author_participant_id WHERE c.target_participant_id=? AND c.skipped=0 ORDER BY RAND()');
    $stmt->execute([$targetId]);
    return $stmt->fetchAll();
}

$idx = 0;
$target = null;
$comments = [];
if ($count > 0) {
    $idx = ((int)($_GET['i'] ?? 0) % $count + $count) % $count;
    if ($skipEmpty) {
        for ($tries = 0; $tries < $count; $tries++) {
            $candidate = $participants[$idx];
            $c = comments_for_target((int)$candidate['id']);
            if ($c) { $target = $candidate; $comments = $c; break; }
            $idx = ($idx + 1) % $count;
        }
        if ($target === null) { $target = $participants[$idx]; $comments = []; }
    } else {
        $target = $participants[$idx];
        $comments = comments_for_target((int)$target['id']);
    }
}
$s = settings();
$prevIdx = $count > 0 ? (($idx - 1) % $count + $count) % $count : 0;
$nextIdx = $count > 0 ? ($idx + 1) % $count : 0;
render_head('Reveal - Pass The Paper', 'assets/app.css', 'reveal');
?>
<div class="wrap">
<div class="card">
<?=brand_logo('assets/')?>
<?php if(!$target): ?><h1>No participants</h1><?php else: ?>
<div class="reveal-position no-print"><?=h($idx + 1)?> of <?=h($count)?></div>
<div class="reveal-name"><?=h($target['name'])?></div>
<?php if(!$comments): ?><p class="reveal-comment muted">No comments yet.</p><?php endif; ?>
<?php foreach($comments as $c): ?><p class="reveal-comment">“<?=h($c['comment_text'])?>”<?php if(!$s['anonymous_mode']): ?><br><span class="muted">— <?=h($c['author_name'])?></span><?php endif; ?></p><?php endforeach; ?>
<div class="row-actions no-print" data-reveal-nav data-prev="?i=<?=$prevIdx?><?=$qs?>" data-next="?i=<?=$nextIdx?><?=$qs?>">
  <a class="btn small secondary" href="?i=<?=$prevIdx?><?=$qs?>">◀ Previous</a>
  <a class="btn small" href="?i=<?=$nextIdx?><?=$qs?>">Next ▶</a>
  <a class="btn small secondary" href="?i=<?=$count > 1 ? random_int(0, $count - 1) : 0?><?=$qs?>">🎲 Surprise me</a>
  <a class="btn small secondary" href="?i=<?=$idx?><?= $skipEmpty ? '' : '&skipEmpty=1' ?>"><?= $skipEmpty ? 'Show everyone' : 'Skip empty' ?></a>
  <a class="btn small secondary" href="admin/index.php">Admin</a>
</div>
<?php endif; ?>
</div></div>
<?php render_foot('assets/app.js'); ?>
