<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();
$s = settings();

// Neutralise formula injection: Excel/Sheets treat a cell starting with
// =, +, -, @, tab or CR as a formula. Prefix with a straight quote so it
// is always read back as plain text.
function csv_safe(string $value): string {
    if ($value !== '' && strpbrk($value[0], "=+-@\t\r") !== false) {
        return "'" . $value;
    }
    return $value;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pass-the-paper-comments-' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel renders accents/emoji correctly
fputcsv($out, ['target', 'comment', 'skipped', 'author', 'submitted_at']);
$sql = 'SELECT t.name AS target_name, a.name AS author_name, c.comment_text, c.skipped, c.created_at
        FROM comments c
        JOIN participants t ON t.id=c.target_participant_id
        JOIN participants a ON a.id=c.author_participant_id
        ORDER BY t.sort_order, c.created_at';
foreach(db()->query($sql) as $row){
    fputcsv($out, [
        csv_safe($row['target_name']),
        csv_safe($row['comment_text']),
        $row['skipped'],
        $s['anonymous_mode'] ? '' : csv_safe($row['author_name']),
        $row['created_at'],
    ]);
}
