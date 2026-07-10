<?php
require_once __DIR__ . '/includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('This action must be submitted from the app.');
}
check_csrf();
$authorId = (int)($_SESSION['participant_id'] ?? 0);
if ($authorId > 0) {
    release_claim($authorId);
}
unset($_SESSION['participant_id']);
redirect('index.php');
