<?php
require_once __DIR__ . '/../config/db.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = getDB()->prepare("SELECT pdf_filename, pdf_original_name FROM notices WHERE id = ? AND is_active = 1");
$stmt->execute([$id]);
$n = $stmt->fetch();
if (!$n || empty($n['pdf_filename'])) { http_response_code(404); exit('PDF not found'); }
$path = realpath(UPLOAD_DIR . basename($n['pdf_filename']));
if (!$path || !is_file($path)) { http_response_code(404); exit('File missing'); }
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($n['pdf_original_name'] ?: ('notice-'.$id.'.pdf')) . '"');
readfile($path);
