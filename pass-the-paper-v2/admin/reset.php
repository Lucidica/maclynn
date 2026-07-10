<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('This action must be submitted from the dashboard form.');
}
check_csrf();
$action = $_POST['action'] ?? '';

$pdo = db();
$pdo->beginTransaction();
try {
    $pdo->exec('DELETE FROM comments');
    $pdo->exec('UPDATE participants SET claim_token = NULL, claimed_at = NULL');
    if ($action === 'everything') {
        $pdo->exec('DELETE FROM participants');
        $names = ['Ugo','Mariana','Maria','Ali','Diana','Claudia','Rebecca','Anastasia','Joe','Simone','Simion','Jamal','Sean','Kunle','Mike','Andriy','Valentyna','Olha','Gozde','Edo','Olena','Parinaz','Larissa','Thomas'];
        $stmt = $pdo->prepare('INSERT INTO participants (name, active, sort_order) VALUES (?,1,?)');
        foreach($names as $i => $name){ $stmt->execute([$name, $i+1]); }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
redirect('index.php?reset=1');
