<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();
$s = settings();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pass-the-paper-comments.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['target', 'comment', 'skipped', 'author']);
$sql = 'SELECT t.name AS target_name, a.name AS author_name, c.comment_text, c.skipped FROM comments c JOIN participants t ON t.id=c.target_participant_id JOIN participants a ON a.id=c.author_participant_id ORDER BY t.sort_order, c.created_at';
foreach(db()->query($sql) as $row){
    fputcsv($out, [$row['target_name'], $row['comment_text'], $row['skipped'], $s['anonymous_mode'] ? '' : $row['author_name']]);
}
