<?php
require_once __DIR__ . '/../includes/helpers.php';
$error = '';
$lockedFor = 0;

if (!empty($_SESSION['login_lock_until']) && $_SESSION['login_lock_until'] > time()) {
    $lockedFor = $_SESSION['login_lock_until'] - time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lockedFor === 0) {
    check_csrf();
    if (hash_equals(ADMIN_PASSWORD, $_POST['password'] ?? '')) {
        unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
        session_regenerate_id(true);
        $_SESSION['admin_ok'] = true;
        redirect('index.php');
    }
    $_SESSION['login_attempts'] = (int)($_SESSION['login_attempts'] ?? 0) + 1;
    if ($_SESSION['login_attempts'] >= 5) {
        $_SESSION['login_lock_until'] = time() + 30;
        $lockedFor = 30;
        $_SESSION['login_attempts'] = 0;
    }
    $error = 'Incorrect password.';
}
render_head('Admin login', '../assets/app.css');
?>
<div class="wrap"><div class="card hero">
<?=brand_logo('../assets/')?>
<h1>Admin login</h1>
<?php if($error): ?><div class="error"><?=h($error)?></div><?php endif; ?>
<?php if($lockedFor > 0): ?>
  <div class="error">Too many attempts. Please wait <?=h($lockedFor)?> seconds and try again.</div>
<?php else: ?>
<form method="post">
  <?=csrf_field()?>
  <div class="field"><label>Password</label><input type="password" name="password" autocomplete="current-password" required></div>
  <button class="btn" type="submit">Sign in</button>
</form>
<?php endif; ?>
</div></div>
<?php render_foot('../assets/app.js'); ?>
