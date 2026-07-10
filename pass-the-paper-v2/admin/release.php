<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('This action must be submitted from the dashboard form.');
}
check_csrf();
$state = ((int)($_POST['state'] ?? 0)) === 1 ? 1 : 0;
$stmt = db()->prepare('UPDATE game_settings SET results_released = ? WHERE id = 1');
$stmt->execute([$state]);
redirect('index.php');
