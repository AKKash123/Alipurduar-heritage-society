<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Kolkata');

define('AHS_SESSION_TTL', 3600); // 1 hour max session lifetime
define('AHS_IDLE_TTL', 300);     // 5 minutes inactivity timeout
define('AHS_UPLOAD_DIR', __DIR__ . '/uploads');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', (string)AHS_SESSION_TTL);
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => AHS_SESSION_TTL,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/defaults.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $c = require __DIR__ . '/db-config.php';
            $pdo = new PDO(
                "mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4",
                $c['user'],
                $c['pass'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (Throwable $e) {
            fail_unavailable($e);
        }
    }
    return $pdo;
}

function fail_unavailable(Throwable $e): void {
    error_log('AHS: ' . $e->getMessage());
    http_response_code(503);
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'index.php') {
        $_GET['code'] = 503;
        require __DIR__ . '/error.php';
    } else {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Database is unavailable']);
    }
    exit;
}

set_exception_handler('fail_unavailable');

function guess_media_mime(string $filename, string $fallback = 'application/octet-stream'): string {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $map = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'bmp' => 'image/bmp',
        'svg' => 'image/svg+xml', 'avif' => 'image/avif',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogg' => 'video/ogg',
        'mov' => 'video/quicktime', 'm4v' => 'video/x-m4v', 'avi' => 'video/x-msvideo',
        'mkv' => 'video/x-matroska', 'pdf' => 'application/pdf',
    ];
    return $map[$ext] ?? $fallback;
}


function save_media_to_sql(string $filename, string $mime, string $mediaType, string $bytes): bool {
    try {
        $st = db()->prepare(
            "INSERT INTO ahs_media (filename, mime_type, media_type, file_size, data) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), file_size = VALUES(file_size)"
        );
        $st->bindValue(1, $filename);
        $st->bindValue(2, $mime);
        $st->bindValue(3, $mediaType);
        $st->bindValue(4, strlen($bytes), PDO::PARAM_INT);
        $st->bindValue(5, $bytes, PDO::PARAM_LOB);
        return $st->execute();
    } catch (Throwable $e) {
        // Large videos can exceed MySQL max_allowed_packet; the file on disk is still saved.
        error_log('AHS media backup skipped: ' . $e->getMessage());
        return false;
    }
}

function load_media_from_sql(string $filename): ?array {
    $st = db()->prepare('SELECT mime_type, data FROM ahs_media WHERE filename = ? LIMIT 1');
    $st->execute([$filename]);
    return $st->fetch() ?: null;
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function merge_defaults(array $data): array {
    $def = get_default_state();
    $data['settings'] = array_merge($def['settings'], $data['settings'] ?? []);
    $data['sections'] = array_merge($def['sections'], $data['sections'] ?? []);
    return array_merge($def, $data);
}

function load_site_data(bool $lock = false): array {
    $row = db()->query('SELECT payload FROM ahs_database WHERE id = 1' . ($lock ? ' FOR UPDATE' : ''))->fetch();
    if (!$row) {
        // database.sql has not been imported completely.
        throw new RuntimeException('No site content found. Import database.sql.');
    }
    $data = json_decode((string)$row['payload'], true);
    if (!is_array($data)) {
        throw new RuntimeException('Stored site content is not valid JSON.');
    }
    return merge_defaults($data);
}

function save_site_data(array $data): void {
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    db()->prepare('UPDATE ahs_database SET payload = ? WHERE id = 1')->execute([$json]);
}

/** Read, change and write the content while the row is locked, so two requests cannot overwrite each other. */
function update_site_data(callable $change): array {
    $pdo = db();
    $pdo->beginTransaction();
    $state = $change(load_site_data(true));
    save_site_data($state);
    $pdo->commit();
    return $state;
}

/** Full data for the admin; visitors never receive messages or unapproved reviews. */
function public_site_data(array $data): array {
    unset($data['settings']['adminPass']);
    if (!is_admin()) {
        $data['contacts'] = [];
        $data['reviews'] = array_values(array_filter(
            $data['reviews'] ?? [],
            fn($r) => ($r['status'] ?? '') === 'approved'
        ));
    }
    return $data;
}

/** Returns false once an IP has used up $max attempts within $seconds. */
function throttle(string $action, int $max, int $seconds): bool {
    $key = hash('sha256', $action . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $now = time();
    db()->prepare(
        'INSERT INTO ahs_throttle (k, hits, started) VALUES (?, 1, ?)
         ON DUPLICATE KEY UPDATE hits = IF(started < ?, 1, hits + 1), started = IF(started < ?, ?, started)'
    )->execute([$key, $now, $now - $seconds, $now - $seconds, $now]);
    $st = db()->prepare('SELECT hits FROM ahs_throttle WHERE k = ?');
    $st->execute([$key]);
    return (int)$st->fetchColumn() <= $max;
}

function is_admin(): bool {
    if (empty($_SESSION['ahs_admin'])) {
        return false;
    }
    $now = time();
    $loginAt = (int)($_SESSION['ahs_login_at'] ?? 0);
    $lastAct = (int)($_SESSION['ahs_last_act'] ?? 0);
    if (!$loginAt || ($now - $loginAt) > AHS_SESSION_TTL || !$lastAct || ($now - $lastAct) > AHS_IDLE_TTL) {
        unset($_SESSION['ahs_admin'], $_SESSION['ahs_login_at'], $_SESSION['ahs_last_act']);
        return false;
    }
    return true;
}

function admin_session_meta(): ?array {
    if (!is_admin()) {
        return null;
    }
    $loginAt = (int)$_SESSION['ahs_login_at'];
    return [
        'sessionExpiresAt' => ($loginAt + AHS_SESSION_TTL) * 1000,
        'sessionMaxMs'     => AHS_SESSION_TTL * 1000,
        'idleTimeoutMs'    => AHS_IDLE_TTL * 1000,
    ];
}
