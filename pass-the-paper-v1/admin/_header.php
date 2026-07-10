<?php
function admin_header(string $title): void {
    echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . h($title) . '</title><link rel="stylesheet" href="../assets/app.css"></head><body><div class="wrap"><h1>' . h($title) . '</h1><div class="admin-nav"><a href="index.php">Dashboard</a><a href="participants.php">Participants</a><a href="settings.php">Settings</a><a href="results.php">Results</a><a href="../reveal.php">Reveal</a><a href="../printable.php">Printable</a><a href="logout.php">Logout</a></div>';
}
function admin_footer(): void { echo '</div><script src="../assets/app.js"></script></body></html>'; }
?>
