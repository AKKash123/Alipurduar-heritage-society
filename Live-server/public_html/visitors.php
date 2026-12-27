<?php
/**
 * Visitor counter, stored in MySQL.
 * POST visitors.php?action=hit records a visit; GET only returns the counts.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const COOKIE_DAYS = 365;
require_once __DIR__ . '/config.php';
$today = date('Y-m-d');

$isBot = (bool) preg_match(
    '/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget|python-requests|headless/i',
    $_SERVER['HTTP_USER_AGENT'] ?? ''
);
$record = ($_SERVER['REQUEST_METHOD'] === 'POST')
    && (($_GET['action'] ?? '') === 'hit')
    && !$isBot;

function bump(string $name): void {
    db()->prepare('INSERT INTO ahs_stats (name, value) VALUES (?, 1) ON DUPLICATE KEY UPDATE value = value + 1')->execute([$name]);
}

function stat_value(string $name): int {
    $st = db()->prepare('SELECT value FROM ahs_stats WHERE name = ?');
    $st->execute([$name]);
    return (int)$st->fetchColumn();
}

if ($record) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $opts = ['expires' => time() + COOKIE_DAYS * 86400, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax'];

    bump('views');
    if (empty($_COOKIE['ahs_vid'])) {
        bump('total');
        setcookie('ahs_vid', bin2hex(random_bytes(8)), $opts);
    }
    if (($_COOKIE['ahs_day'] ?? '') !== $today) {
        bump('day:' . $today);
        setcookie('ahs_day', $today, $opts);
    }
}

echo json_encode([
    'ok'    => true,
    'total' => stat_value('total'),
    'today' => stat_value('day:' . $today),
    'views' => stat_value('views'),
]);
