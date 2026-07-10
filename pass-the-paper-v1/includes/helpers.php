<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function settings(): array {
    $stmt = db()->query('SELECT * FROM game_settings WHERE id = 1');
    return $stmt->fetch() ?: [];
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

function require_admin(): void {
    if (empty($_SESSION['admin_ok'])) {
        redirect('login.php');
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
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

function page_header(string $title): void {
    echo '<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . h($title) . '</title><link rel="stylesheet" href="assets/app.css"></head><body>';
}

function page_footer(): void {
    echo '<script src="assets/app.js"></script></body></html>';
}
