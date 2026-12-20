<?php
/**
 * visitors.php - lightweight visitor counter for the AHS Digital Museum.
 *
 * POST visitors.php?action=hit  -> records this visit (once per browser/day) and returns counts
 * GET  visitors.php             -> returns counts without recording
 *
 * Counts are stored in data/visitors.json (created automatically, protected from web access).
 * Place this file next to index.php. No database or config.php changes needed.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// ---- Settings ----
const START_TOTAL = 0;               // set to e.g. 1250 to continue from an older counter
const COOKIE_DAYS = 365;
const TZ          = 'Asia/Kolkata';

date_default_timezone_set(TZ);
$dir  = __DIR__ . '/data';
$file = $dir . '/visitors.json';

if (!is_dir($dir)) {
    @mkdir($dir, 0755, true);
}
// Block direct web access to the data folder (Apache). On Nginx, deny /data/ in the server config.
if (is_dir($dir) && !file_exists($dir . '/.htaccess')) {
    @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
}
if (is_dir($dir) && !file_exists($dir . '/index.html')) {
    @file_put_contents($dir . '/index.html', '');
}

$empty = ['total' => START_TOTAL, 'views' => 0, 'days' => []];
$today = date('Y-m-d');

$isBot = (bool) preg_match(
    '/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget|python-requests|headless/i',
    $_SERVER['HTTP_USER_AGENT'] ?? ''
);
$record = ($_SERVER['REQUEST_METHOD'] === 'POST')
    && (($_GET['action'] ?? '') === 'hit')
    && !$isBot;

$fp = @fopen($file, 'c+');
if (!$fp) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Counter storage is not writable']);
    exit;
}
flock($fp, $record ? LOCK_EX : LOCK_SH);

$raw  = stream_get_contents($fp);
$data = $raw ? json_decode($raw, true) : null;
if (!is_array($data)) {
    $data = $empty;
}
$data += $empty;

if ($record) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $opts = ['expires' => time() + COOKIE_DAYS * 86400, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax'];

    // Page views: once per browser session
    if (empty($_COOKIE['ahs_sess'])) {
        $data['views']++;
        setcookie('ahs_sess', '1', ['expires' => 0] + $opts);
    }

    // Unique visitors: once per browser, ever
    $returning = !empty($_COOKIE['ahs_vid']);
    if (!$returning) {
        $data['total']++;
        setcookie('ahs_vid', bin2hex(random_bytes(8)), $opts);
    }

    // Today's visitors: once per browser per day
    if (($_COOKIE['ahs_day'] ?? '') !== $today) {
        $data['days'][$today] = ($data['days'][$today] ?? 0) + 1;
        setcookie('ahs_day', $today, $opts);
        // keep only the last 60 days
        krsort($data['days']);
        $data['days'] = array_slice($data['days'], 0, 60, true);
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data));
    fflush($fp);
}

flock($fp, LOCK_UN);
fclose($fp);

echo json_encode([
    'ok'    => true,
    'total' => (int) $data['total'],
    'today' => (int) ($data['days'][$today] ?? 0),
    'views' => (int) $data['views'],
]);