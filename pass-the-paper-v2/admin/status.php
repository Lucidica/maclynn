<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();
header('Content-Type: application/json; charset=utf-8');
$stats = admin_stats();
$s = settings();
$rows = participant_progress_rows();
echo json_encode([
    'stats' => $stats,
    'pin' => $s['pin'],
    'rows' => $rows,
]);
