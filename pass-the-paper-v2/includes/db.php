<?php
require_once __DIR__ . '/config.php';

date_default_timezone_set('Europe/London');

if (DEBUG_MODE) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}
ini_set('log_errors', '1');

// Friendly fallback page used whenever something unexpected blows up.
// Deliberately self-contained (inline CSS) so it never depends on assets
// loading correctly, and never leaks internals unless DEBUG_MODE is on.
function fatal_error_page(string $message, int $code = 500): never {
    if (!headers_sent()) {
        http_response_code($code);
    }
    echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Something went wrong</title>'
        . '<style>body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;'
        . 'background:#2b2620;color:#fff7e8;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:24px}'
        . '.box{max-width:420px;text-align:center;background:#fff7e8;color:#2b2620;border-radius:20px;padding:28px;'
        . 'border:3px solid #2b2620;box-shadow:6px 6px 0 #2b2620}'
        . '.box h1{font-size:20px;margin:0 0 10px}.box p{margin:6px 0;color:#4a443c}</style></head><body>'
        . '<div class="box"><h1>Something went wrong</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p>Please try again in a moment. If this keeps happening, tell the organiser.</p></div></body></html>';
    exit;
}

set_exception_handler(function (Throwable $e): void {
    error_log('Pass The Paper uncaught exception: ' . $e->getMessage());
    fatal_error_page('We hit a snag handling that request.');
});

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]);
        } catch (PDOException $e) {
            error_log('Pass The Paper DB connection failed: ' . $e->getMessage());
            fatal_error_page('We can’t reach the database right now.', 503);
        }
    }
    return $pdo;
}
