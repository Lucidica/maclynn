<?php
require_once __DIR__ . '/../includes/helpers.php';
unset($_SESSION['admin_ok']);
session_regenerate_id(true);
redirect('login.php');
