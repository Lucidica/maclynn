<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin(); check_csrf();
$action = $_POST['action'] ?? '';
db()->exec('DELETE FROM comments');
if ($action === 'everything') {
    db()->exec('DELETE FROM participants');
    $names = ['Ugo','Mariana','Maria','Ali','Diana','Claudia','Rebecca','Anastasia','Joe','Simone','Simion','Jamal','Sean','Kunle','Mike','Andriy','Valentyna','Olha','Gozde','Edo','Olena','Parinaz','Larissa','Thomas'];
    $stmt = db()->prepare('INSERT INTO participants (name, active, sort_order) VALUES (?,1,?)');
    foreach($names as $i => $name){ $stmt->execute([$name, $i+1]); }
}
redirect('index.php');
