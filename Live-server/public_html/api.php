<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? '';
$state = load_site_data();

// Anything that changes data must be a POST, so a link on another site cannot trigger it.
$writes = ['login', 'logout', 'submit_review', 'submit_contact', 'save_state', 'update_password', 'upload_image', 'upload_media', 'reset_factory', 'restore_backup'];
if (in_array($action, $writes, true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

function json_out(array $payload, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function require_admin(): void {
    if (!is_admin()) {
        json_out(['ok' => false, 'error' => 'Session expired or unauthorized. Please log in again.'], 401);
    }
    $_SESSION['ahs_last_act'] = time();
}

if ($action === 'login') {
    $body = read_json_body();
    $pass = (string)($body['password'] ?? '');
    if (!throttle('login', 8, 900)) {
        json_out(['ok' => false, 'error' => 'Too many attempts. Try again in 15 minutes.'], 429);
    }
    if ($pass !== '' && password_verify($pass, (string)$state['settings']['adminPass'])) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $now = time();
        $_SESSION['ahs_admin'] = true;
        $_SESSION['ahs_login_at'] = $now;
        $_SESSION['ahs_last_act'] = $now;
        json_out(['ok' => true, 'state' => public_site_data($state), 'session' => admin_session_meta(), 'loadedAt' => microtime(true)]);
    }
    json_out(['ok' => false, 'error' => 'Incorrect password'], 403);
}

if ($action === 'logout') {
    unset($_SESSION['ahs_admin'], $_SESSION['ahs_login_at'], $_SESSION['ahs_last_act']);
    json_out(['ok' => true]);
}

if ($action === 'submit_review') {
    $body = read_json_body();
    $name = mb_substr(trim((string)($body['name'] ?? '')), 0, 100);
    $role = mb_substr(trim((string)($body['role'] ?? '')), 0, 100) ?: 'Visitor';
    $rating = max(1, min(5, (int)($body['rating'] ?? 5)));
    $text = mb_substr(trim((string)($body['text'] ?? '')), 0, 2000);
    if ($name === '' || $text === '') {
        json_out(['ok' => false, 'error' => 'Name and review text are required'], 400);
    }
    if (!throttle('review', 5, 3600)) {
        json_out(['ok' => false, 'error' => 'Too many submissions. Please try later.'], 429);
    }
    $review = [
        'id' => 'r' . bin2hex(random_bytes(6)),
        'name' => $name,
        'role' => $role,
        'rating' => $rating,
        'status' => 'pending',
        'featured' => false,
        'date' => date('Y-m-d'),
        'text' => $text,
        'ts' => microtime(true),
    ];
    update_site_data(function (array $s) use ($review) {
        array_unshift($s['reviews'], $review);
        return $s;
    });
    json_out(['ok' => true, 'review' => $review]);
}

if ($action === 'submit_contact') {
    $body = read_json_body();
    $name = mb_substr(trim((string)($body['name'] ?? '')), 0, 100);
    $email = mb_substr(trim((string)($body['email'] ?? '')), 0, 190);
    $msg = mb_substr(trim((string)($body['msg'] ?? '')), 0, 3000);
    if ($name === '' || $msg === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['ok' => false, 'error' => 'Name, a valid email and a message are required'], 400);
    }
    if (!throttle('contact', 5, 3600)) {
        json_out(['ok' => false, 'error' => 'Too many messages. Please try later.'], 429);
    }
    $entry = ['name' => $name, 'email' => $email, 'msg' => $msg, 'date' => date('Y-m-d'), 'ts' => microtime(true)];
    update_site_data(function (array $s) use ($entry) {
        array_unshift($s['contacts'], $entry);
        return $s;
    });
    json_out(['ok' => true]);
}

if ($action === 'save_state') {
    require_admin();
    $body = read_json_body();
    if (!isset($body['places']) || !isset($body['settings'])) {
        json_out(['ok' => false, 'error' => 'Invalid state payload'], 400);
    }
    $loadedAt = (float)($body['_loadedAt'] ?? 0);
    unset($body['_loadedAt']);
    $saved = update_site_data(function (array $current) use ($body, $loadedAt) {
        $body['settings']['adminPass'] = $current['settings']['adminPass'];
        // Keep reviews and messages that arrived after the admin's page was loaded.
        foreach (['reviews', 'contacts'] as $list) {
            $new = array_filter($current[$list], fn($x) => ($x['ts'] ?? 0) > $loadedAt);
            $have = array_map('json_encode', array_column($body[$list] ?? [], 'ts'));
            $missed = array_filter($new, fn($x) => !in_array(json_encode($x['ts']), $have, true));
            $body[$list] = array_merge(array_values($missed), $body[$list] ?? []);
        }
        return $body;
    });
    json_out(['ok' => true, 'state' => public_site_data($saved)]);
}

if ($action === 'update_password') {
    require_admin();
    $body = read_json_body();
    $cur = (string)($body['curPass'] ?? '');
    $new = trim((string)($body['newPass'] ?? ''));
    if (!password_verify($cur, (string)$state['settings']['adminPass'])) {
        json_out(['ok' => false, 'error' => 'Current password is incorrect'], 400);
    }
    if (strlen($new) < 8) {
        json_out(['ok' => false, 'error' => 'Password must be at least 8 characters'], 400);
    }
    update_site_data(function (array $s) use ($new) {
        $s['settings']['adminPass'] = password_hash($new, PASSWORD_DEFAULT);
        return $s;
    });
    json_out(['ok' => true]);
}

if ($action === 'upload_image' || $action === 'upload_media') {
    require_admin();
    $file = $_FILES['media'] ?? $_FILES['image'] ?? null;
    if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
        json_out(['ok' => false, 'error' => 'No valid media file uploaded'], 400);
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $imgExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'avif'];
    $vidExts = ['mp4', 'webm', 'ogg', 'mov', 'm4v', 'avi', 'mkv'];
    $docExts = ['pdf'];
    if (!in_array($ext, array_merge($imgExts, $vidExts, $docExts), true)) {
        json_out(['ok' => false, 'error' => 'Unsupported file format'], 400);
    }
    $realMime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    if (str_starts_with($realMime, 'text/') || str_contains($realMime, 'php')) {
        json_out(['ok' => false, 'error' => 'File content does not match its type'], 400);
    }
    $filename = 'med_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dest = AHS_UPLOAD_DIR . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        json_out(['ok' => false, 'error' => 'Failed to save uploaded file'], 500);
    }
    $mediaType = in_array($ext, $vidExts, true) ? 'video' : (in_array($ext, $docExts, true) ? 'doc' : 'image');
    $bytes = @file_get_contents($dest);
    $mime = guess_media_mime($filename, (string)($file['type'] ?? 'application/octet-stream'));
    $savedSql = is_string($bytes) ? save_media_to_sql($filename, $mime, $mediaType, $bytes) : false;
    json_out(['ok' => true, 'url' => 'uploads/' . $filename, 'mediaType' => $mediaType, 'savedToSql' => $savedSql]);
}

if ($action === 'reset_factory') {
    require_admin();
    $def = get_default_state();
    $def['settings']['adminPass'] = $state['settings']['adminPass'];
    save_site_data($def);
    json_out(['ok' => true, 'state' => public_site_data($def)]);
}

if ($action === 'restore_backup') {
    require_admin();
    $body = read_json_body();
    if (!isset($body['places']) || !isset($body['settings'])) {
        json_out(['ok' => false, 'error' => 'Invalid backup JSON'], 400);
    }
    $def = get_default_state();
    $restored = array_merge($def, $body);
    $restored['settings'] = array_merge($def['settings'], $body['settings'] ?? []);
    // A backup file never changes the current password.
    $restored['settings']['adminPass'] = $state['settings']['adminPass'];
    save_site_data($restored);
    json_out(['ok' => true, 'state' => public_site_data($restored)]);
}

if ($action === 'download_json') {
    require_admin();
    $dt = date('Y-m-d');
    header('Content-Type: application/json; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"ahs-database-{$dt}.json\"");
    echo json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'download_sql') {
    require_admin();
    $dt = date('Y-m-d');
    header('Content-Type: application/sql; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"ahs-database-{$dt}.sql\"");
    $escSql = fn($v) => "'" . str_replace(["\\", "'", "\r", "\n"], ["\\\\", "''", "\\r", "\\n"], (string)$v) . "'";
    echo "-- Alipurduar Heritage Society Database Backup ({$dt})\n";
    echo "CREATE TABLE IF NOT EXISTS ahs_database (id INT PRIMARY KEY, payload LONGTEXT NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);\n";
    echo "DELETE FROM ahs_database WHERE id = 1;\n";
    echo "INSERT INTO ahs_database (id, payload) VALUES (1, " . $escSql(json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . ");\n";
    echo "CREATE TABLE IF NOT EXISTS ahs_media (id INT AUTO_INCREMENT PRIMARY KEY, filename VARCHAR(255) NOT NULL UNIQUE, mime_type VARCHAR(128) NOT NULL, media_type VARCHAR(32) NOT NULL DEFAULT 'image', file_size INT NOT NULL DEFAULT 0, data LONGBLOB NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);\n";
    if (is_dir(AHS_UPLOAD_DIR)) {
        foreach (scandir(AHS_UPLOAD_DIR) ?: [] as $fn) {
            if ($fn === '.' || $fn === '..' || $fn === '.gitkeep' || str_starts_with($fn, '.')) continue;
            $fp = AHS_UPLOAD_DIR . '/' . $fn;
            if (!is_file($fp) || filesize($fp) > 16 * 1024 * 1024) continue;
            $raw = file_get_contents($fp);
            if ($raw === false) continue;
            $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
            $mt = in_array($ext, ['mp4','webm','ogg','mov','m4v','avi','mkv'], true) ? 'video' : ($ext === 'pdf' ? 'doc' : 'image');
            $mime = guess_media_mime($fn);
            echo "INSERT INTO ahs_media (filename, mime_type, media_type, file_size, data) VALUES ("
                . $escSql($fn) . ", " . $escSql($mime) . ", " . $escSql($mt) . ", " . strlen($raw)
                . ", UNHEX('" . bin2hex($raw) . "')) ON DUPLICATE KEY UPDATE data = VALUES(data);\n";
        }
    }
    exit;
}

if ($action === 'export_csv') {
    require_admin();
    $kind = ($_GET['kind'] ?? 'reviews') === 'contacts' ? 'contacts' : 'reviews';
    $dt = date('Y-m-d');
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"ahs-{$kind}-{$dt}.csv\"");
    $out = fopen('php://output', 'w');
    $safe = fn(array $row) => array_map(fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : $v, $row);
    if ($kind === 'reviews') {
        fputcsv($out, ['ID', 'Name', 'Role', 'Rating', 'Status', 'Featured', 'Date', 'Text']);
        foreach ($state['reviews'] as $r) {
            fputcsv($out, $safe([$r['id'] ?? '', $r['name'] ?? '', $r['role'] ?? '', $r['rating'] ?? '', $r['status'] ?? '', !empty($r['featured']) ? 'true' : 'false', $r['date'] ?? '', $r['text'] ?? '']));
        }
    } else {
        fputcsv($out, ['Name', 'Email', 'Date', 'Message']);
        foreach ($state['contacts'] as $c) {
            fputcsv($out, $safe([$c['name'] ?? '', $c['email'] ?? '', $c['date'] ?? '', $c['msg'] ?? '']));
        }
    }
    fclose($out);
    exit;
}

json_out(['ok' => false, 'error' => 'Unknown action'], 404);
