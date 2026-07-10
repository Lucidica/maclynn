<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_header.php';
require_admin();
$stats = admin_stats();
$s = settings();
admin_header('Pass The Paper Admin');
?>
<div class="grid">
  <div class="stat"><b><?=h($stats['participants'])?></b><br>Participants</div>
  <div class="stat"><b><?=h($stats['submitted'])?></b><br>Submitted/skipped</div>
  <div class="stat"><b><?=h($stats['expected'])?></b><br>Expected total</div>
  <div class="stat"><b><?=h($stats['percent'])?>%</b><br>Complete</div>
</div>
<div class="card">
  <h2>Live progress</h2>
  <div class="progress"><div class="bar" style="width: <?=h($stats['percent'])?>%"></div></div>
  <p>Game PIN: <strong><?=h($s['pin'])?></strong> · Timer: <strong><?=h($s['timer_seconds'])?>s</strong> · Anonymous: <strong><?= $s['anonymous_mode'] ? 'yes' : 'no' ?></strong></p>
  <p class="row-actions"><a class="btn small" href="results.php">View results</a><a class="btn small secondary" href="../reveal.php">Open reveal mode</a><a class="btn small secondary" href="../printable.php">Printable comments</a></p>
</div>
<div class="card">
  <h2>Participant completion</h2>
  <table class="table"><thead><tr><th>Name</th><th>Done</th><th>Total</th><th>Status</th></tr></thead><tbody>
  <?php foreach(active_participants() as $p): $pr = progress_for((int)$p['id']); ?>
    <tr><td><?=h($p['name'])?></td><td><?=h($pr['done'])?></td><td><?=h($pr['total'])?></td><td><?= $pr['done'] >= $pr['total'] ? 'Done' : 'In progress' ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
</div>
<form method="post" action="reset.php" class="card" onsubmit="return confirm('Are you sure?')">
  <input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
  <button class="btn danger" name="action" value="comments" type="submit">Reset comments only</button>
  <button class="btn danger" name="action" value="everything" type="submit" style="margin-top:12px">Reset everything to original 24 people</button>
</form>
<?php admin_footer(); ?>
