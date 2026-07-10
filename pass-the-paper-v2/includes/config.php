<?php
// Pass The Paper configuration. Update these values before using live.
// This file is also blocked from direct browser access by includes/.htaccess.

define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');

define('ADMIN_PASSWORD', 'change-me-now');
define('APP_NAME', 'Pass The Paper');

// Basic friendly filter. Keep this short and add your own if needed.
$GLOBALS['FLAGGED_WORDS'] = [
    'idiot', 'stupid', 'hate', 'useless', 'terrible', 'shut up', 'ugly',
];

// Set true while testing if you want verbose PHP errors on-screen. Keep false for live use.
define('DEBUG_MODE', false);
