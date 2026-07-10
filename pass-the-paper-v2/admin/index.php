<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/_header.php';
require_admin();
$stats = admin_stats();
$s = settings();
$rows = participant_progress_rows();
$appRoot = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$joinUrl = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . $appRoot . '/index.php';
admin_header('Pass The Paper Admin', 'dashboard');
?>
<?php if (isset($_GET['reset'])): ?>
  <div class="notice">Reset complete.</div>
<?php endif; ?>
<div class="card join-card">
  <div class="join-pin"><span class="muted">Game PIN</span><br><strong data-live-pin><?=h($s['pin'])?></strong></div>
  <div class="join-url"><span class="muted">Join link</span><br><code><?=h($joinUrl)?></code></div>
  <p class="muted">Game is currently: <strong><?= $s['game_active'] ? 'active' : 'paused' ?></strong> · Timer: <strong><?=h($s['timer_seconds'])?>s</strong> · Anonymous: <strong><?= $s['anonymous_mode'] ? 'yes' : 'no' ?></strong></p>
</div>
<div class="grid" data-stats-grid>
  <div class="stat"><b data-stat="participants"><?=h($stats['participants'])?></b><br>Participants</div>
  <div class="stat"><b data-stat="submitted"><?=h($stats['submitted'])?></b><br>Submitted/skipped</div>
  <div class="stat"><b data-stat="expected"><?=h($stats['expected'])?></b><br>Expected total</div>
  <div class="stat"><b data-stat="percent"><?=h($stats['percent'])?>%</b><br>Complete</div>
</div>
<div class="card">
  <h2>Live progress <span class="muted small" data-refresh-note></span></h2>
  <div class="progress"><div class="bar" data-live-bar style="width: <?=h($stats['percent'])?>%"></div></div>
  <p class="row-actions"><a class="btn small" href="results.php">View results</a><a class="btn small secondary" href="../reveal.php">Open reveal mode</a><a class="btn small secondary" href="../printable.php">Printable comments</a></p>
</div>
<div class="card">
  <h2>Participant completion <span class="muted small">(stragglers first)</span></h2>
  <table class="table" data-progress-table><thead><tr><th>Name</th><th>Done</th><th>Total</th><th>Status</th></tr></thead><tbody data-progress-body>
  <?php foreach($rows as $p): ?>
    <tr><td><?=h($p['name'])?></td><td><?=h($p['done'])?></td><td><?=h($p['total'])?></td><td><span class="pill pill-<?=h($p['status'])?>"><?= $p['status'] === 'done' ? 'Done' : ($p['status'] === 'in_progress' ? 'In progress' : 'Not started') ?></span></td></tr>
  <?php endforeach; ?>
  </tbody></table>
</div>
<div class="card">
  <h2>Personal results</h2>
  <?php if ($s['results_released']): ?>
    <p class="notice">Released — everyone can now refresh their own phone to see just the comments written about them (nobody sees anyone else's).</p>
    <form method="post" action="release.php"><?=csrf_field()?><input type="hidden" name="state" value="0"><button class="btn secondary" type="submit">Un-release (hide again)</button></form>
  <?php else: ?>
    <p class="muted">Until you release results, participants who are done just see a "you're finished" message. Release once the exercise has wrapped up and everyone (or enough people) has finished — each person will only ever see their own comments.</p>
    <form method="post" action="release.php"><?=csrf_field()?><input type="hidden" name="state" value="1"><button class="btn" type="submit">Release results to participants</button></form>
  <?php endif; ?>
</div>
<div class="card">
  <h2>Reset</h2>
  <p class="muted">Only use this before the real activity starts, or between test runs. This cannot be undone.</p>
  <form method="post" action="reset.php" data-reset-form>
    <?=csrf_field()?>
    <div class="field">
      <label for="reset_confirm">Type RESET to enable the buttons below</label>
      <input type="text" id="reset_confirm" data-reset-confirm autocomplete="off" placeholder="RESET">
    </div>
    <button class="btn danger" name="action" value="comments" type="submit" disabled data-reset-btn>Reset comments only</button>
    <button class="btn danger" name="action" value="everything" type="submit" style="margin-top:12px" disabled data-reset-btn>Reset everything to original 24 people</button>
  </form>
</div>
<?php admin_footer(); ?>
