<?php
require_once __DIR__ . '/../../config/db.php';
$db = getDB(); $m = $_SERVER['REQUEST_METHOD'];
if ($m === 'GET') jsonOut(['ok' => true, 'notices' => $db->query("SELECT * FROM notices ORDER BY notice_date DESC, id DESC")->fetchAll()]);
if ($m === 'POST') {
    $saved = null; $orig = null;
    if (!empty($_FILES['pdf_file']['name']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
        $orig = basename($_FILES['pdf_file']['name']);
        $saved = 'notice_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
        move_uploaded_file($_FILES['pdf_file']['tmp_name'], UPLOAD_DIR . $saved);
    }
    $db->prepare("INSERT INTO notices (title,notice_date,summary,pdf_filename,pdf_original_name,is_active) VALUES (?,?,?,?,?,1)")
       ->execute([trim($_POST['title']??''),$_POST['notice_date']?:date('Y-m-d'),trim($_POST['summary']??''),$saved,$orig]);
    jsonOut(['ok' => true]);
}
if ($m === 'DELETE') {
    $d = json_decode(file_get_contents('php://input'), true) ?: $_GET;
    $id = (int)($d['id']??0);
    $st = $db->prepare("SELECT pdf_filename FROM notices WHERE id=?"); $st->execute([$id]); $r = $st->fetch();
    if ($r && !empty($r['pdf_filename']) && is_file(UPLOAD_DIR.$r['pdf_filename'])) unlink(UPLOAD_DIR.$r['pdf_filename']);
    $db->prepare("DELETE FROM notices WHERE id=?")->execute([$id]);
    jsonOut(['ok' => true]);
}
