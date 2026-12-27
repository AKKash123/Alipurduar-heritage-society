<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$file = basename((string)($_GET['f'] ?? ''));
if ($file === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $file)) {
    http_response_code(400);
    exit('Invalid media file');
}

$diskPath = AHS_UPLOAD_DIR . '/' . $file;
if (is_file($diskPath)) {
    $mime = guess_media_mime($file);
    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=604800');
    header('Content-Length: ' . filesize($diskPath));
    readfile($diskPath);
    exit;
}

$row = load_media_from_sql($file);
if ($row && isset($row['data'])) {
    $data = is_resource($row['data']) ? stream_get_contents($row['data']) : (string)$row['data'];
    $mime = !empty($row['mime_type']) ? (string)$row['mime_type'] : guess_media_mime($file);
    @file_put_contents($diskPath, $data, LOCK_EX);
    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=604800');
    header('Content-Length: ' . strlen($data));
    echo $data;
    exit;
}

http_response_code(404);
exit('Media not found');
