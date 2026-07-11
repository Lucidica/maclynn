<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

function apply_security_headers(): void {
    static $sent = false;
    if ($sent || headers_sent()) return;
    $sent = true;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
}
apply_security_headers();

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function settings(): array {
    $defaults = [
        'title' => APP_NAME,
        'pin' => '',
        'timer_seconds' => 15,
        'anonymous_mode' => 1,
        'allow_skip' => 1,
        'game_active' => 0,
        'results_released' => 0,
    ];
    $stmt = db()->query('SELECT * FROM game_settings WHERE id = 1');
    $row = $stmt->fetch();
    return $row ? array_merge($defaults, $row) : $defaults;
}

function active_participants(): array {
    $stmt = db()->query('SELECT * FROM participants WHERE active = 1 ORDER BY sort_order, name');
    return $stmt->fetchAll();
}

function participant_by_id(int $id): ?array {
    $stmt = db()->prepare('SELECT * FROM participants WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function require_admin(string $loginPath = 'login.php'): void {
    if (empty($_SESSION['admin_ok'])) {
        redirect($loginPath);
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(403);
            exit('Invalid form token. Please go back and try again.');
        }
    }
}

function is_flagged_comment(string $text): bool {
    $text = mb_strtolower($text);
    foreach ($GLOBALS['FLAGGED_WORDS'] as $word) {
        if ($word !== '' && str_contains($text, mb_strtolower($word))) {
            return true;
        }
    }
    return false;
}

function next_target_for(int $authorId): ?array {
    $sql = "SELECT p.* FROM participants p
            WHERE p.active = 1
              AND p.id <> ?
              AND NOT EXISTS (
                SELECT 1 FROM comments c
                WHERE c.author_participant_id = ? AND c.target_participant_id = p.id
              )
            ORDER BY RAND()
            LIMIT 1";
    $stmt = db()->prepare($sql);
    $stmt->execute([$authorId, $authorId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function progress_for(int $authorId): array {
    $totalStmt = db()->prepare('SELECT COUNT(*) FROM participants WHERE active = 1 AND id <> ?');
    $totalStmt->execute([$authorId]);
    $total = (int)$totalStmt->fetchColumn();

    $doneStmt = db()->prepare('SELECT COUNT(*) FROM comments WHERE author_participant_id = ?');
    $doneStmt->execute([$authorId]);
    $done = (int)$doneStmt->fetchColumn();

    return ['done' => $done, 'total' => $total];
}

function admin_stats(): array {
    $participants = db()->query('SELECT COUNT(*) FROM participants WHERE active = 1')->fetchColumn();
    $comments = db()->query('SELECT COUNT(*) FROM comments WHERE skipped = 0')->fetchColumn();
    $skips = db()->query('SELECT COUNT(*) FROM comments WHERE skipped = 1')->fetchColumn();
    $expected = ((int)$participants) * max(0, ((int)$participants - 1));
    $submitted = (int)$comments + (int)$skips;
    return [
        'participants' => (int)$participants,
        'comments' => (int)$comments,
        'skips' => (int)$skips,
        'expected' => $expected,
        'submitted' => $submitted,
        'percent' => $expected > 0 ? round(($submitted / $expected) * 100) : 0,
    ];
}

/** Per-participant completion, stragglers (least progress) first. */
function participant_progress_rows(): array {
    $sql = "SELECT p.id, p.name,
                   (SELECT COUNT(*) FROM comments c WHERE c.author_participant_id = p.id) AS done,
                   (SELECT COUNT(*) FROM participants a WHERE a.active = 1 AND a.id <> p.id) AS total
            FROM participants p
            WHERE p.active = 1
            ORDER BY done ASC, p.sort_order, p.name";
    $rows = db()->query($sql)->fetchAll();
    foreach ($rows as &$r) {
        $r['done'] = (int)$r['done'];
        $r['total'] = (int)$r['total'];
        $r['status'] = $r['done'] === 0 ? 'not_started' : ($r['done'] >= $r['total'] ? 'done' : 'in_progress');
    }
    return $rows;
}

/** Comments received by one participant, for their own personal results view. */
function comments_received_by(int $participantId, bool $includeAuthorName): array {
    $sql = $includeAuthorName
        ? 'SELECT c.comment_text, a.name AS author_name FROM comments c JOIN participants a ON a.id = c.author_participant_id WHERE c.target_participant_id = ? AND c.skipped = 0 ORDER BY c.created_at'
        : 'SELECT c.comment_text FROM comments c WHERE c.target_participant_id = ? AND c.skipped = 0 ORDER BY c.created_at';
    $stmt = db()->prepare($sql);
    $stmt->execute([$participantId]);
    return $stmt->fetchAll();
}

// --- Device claim: a lightweight guard against picking the wrong name on a
// shared/borrowed phone or a 24-name dropdown. Soft warning, not a hard lock.

function device_token(): string {
    if (!empty($_COOKIE['ptp_device'])) {
        return $_COOKIE['ptp_device'];
    }
    $token = bin2hex(random_bytes(16));
    setcookie('ptp_device', $token, [
        'expires' => time() + 60 * 60 * 24 * 2,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    $_COOKIE['ptp_device'] = $token;
    return $token;
}

/** Atomically claims a participant for this device, unless already claimed
 *  elsewhere and not stale, and $force is false. */
function claim_participant(int $id, string $token, bool $force = false): bool {
    $sql = "UPDATE participants
            SET claim_token = ?, claimed_at = NOW()
            WHERE id = ?
              AND (? = 1 OR claim_token IS NULL OR claim_token = ? OR claimed_at < (NOW() - INTERVAL 3 HOUR))";
    $stmt = db()->prepare($sql);
    $stmt->execute([$token, $id, $force ? 1 : 0, $token]);
    return $stmt->rowCount() > 0;
}

function release_claim(int $id): void {
    $stmt = db()->prepare('UPDATE participants SET claim_token = NULL, claimed_at = NULL WHERE id = ?');
    $stmt->execute([$id]);
}

// --- Shared page chrome ---

function render_head(string $title, string $cssPath = 'assets/app.css', string $bodyClass = ''): void {
    $class = $bodyClass !== '' ? ' class="' . h($bodyClass) . '"' : '';
    $assetBase = rtrim(dirname($cssPath), '/') . '/';
    if ($assetBase === './') $assetBase = '';
    echo '<!doctype html><html lang="en-GB"><head>';
    echo '<meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">';
    echo '<meta name="theme-color" content="#14192e">';
    echo '<meta name="robots" content="noindex, nofollow">';
    echo '<title>' . h($title) . '</title>';
    echo '<link rel="icon" href="' . h($assetBase) . 'img/favicon-32.png" sizes="32x32">';
    echo '<link rel="apple-touch-icon" href="' . h($assetBase) . 'img/favicon-192.png">';
    echo '<link rel="preload" href="' . h($assetBase) . 'fonts/open-sans.woff2" as="font" type="font/woff2" crossorigin>';
    echo '<link rel="stylesheet" href="' . h($cssPath) . '">';
    echo '</head><body' . $class . '>';
}

function render_foot(string $jsPath = 'assets/app.js'): void {
    echo '<script src="' . h($jsPath) . '" defer></script></body></html>';
}

function brand_logo(string $assetBase = 'assets/', string $extraClass = ''): string {
    $class = trim('brand-logo ' . $extraClass);
    return '<img class="' . h($class) . '" src="' . h($assetBase) . 'img/lucidica-logo.webp" alt="Lucidica" width="150" height="33">';
}

function page_header(string $title, string $bodyClass = ''): void {
    render_head($title, 'assets/app.css', $bodyClass);
}

function page_footer(): void {
    render_foot('assets/app.js');
}
