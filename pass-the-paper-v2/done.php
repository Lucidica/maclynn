<?php
require_once __DIR__ . '/includes/helpers.php';
$authorId = (int)($_SESSION['participant_id'] ?? 0);
$author = participant_by_id($authorId);
if ($author) {
    $progress = progress_for($authorId);
    if ($progress['done'] < $progress['total']) {
        redirect('play.php');
    }
}
page_header('Done - Pass The Paper');
?>
<div class="wrap hero">
  <div class="card">
    <div class="logo">🎉 You’re done</div>
    <p class="sub">Thanks<?= $author ? ', ' . h($author['name']) : '' ?>. You have successfully passed the paper.</p>
    <p class="notice">Please keep this page open or rejoin if the organiser asks you to check anything.</p>
    <form method="post" action="switch.php" class="row-actions center"><?=csrf_field()?><button class="link-btn" type="submit">Not you? Switch identity</button></form>
  </div>
</div>
<?php page_footer(); ?>
