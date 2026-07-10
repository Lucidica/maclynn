<?php
require_once __DIR__ . '/../includes/helpers.php';
unset($_SESSION['admin_ok']);
redirect('login.php');
