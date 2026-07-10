<?php
require_once __DIR__ . '/../includes/helpers.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (hash_equals(ADMIN_PASSWORD, $_POST['password'] ?? '')) {
        $_SESSION['admin_ok'] = true;
        redirect('index.php');
    }
    $error = 'Incorrect password.';
}
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin login</title><link rel="stylesheet" href="../assets/app.css"></head><body>
<div class="wrap"><div class="card"><h1>Admin login</h1><?php if($error): ?><div class="error"><?=h($error)?></div><?php endif; ?><form method="post"><div class="field"><label>Password</label><input type="password" name="password" required></div><button class="btn" type="submit">Sign in</button></form></div></div>
</body></html>
