<?php
require_once __DIR__ . '/../../config/db.php';
$db = getDB(); $m = $_SERVER['REQUEST_METHOD'];
if ($m === 'GET') jsonOut(['ok' => true, 'members' => $db->query("SELECT * FROM members ORDER BY id DESC")->fetchAll()]);
$d = json_decode(file_get_contents('php://input'), true) ?: $_POST;
if ($m === 'POST') {
    $db->prepare("INSERT INTO members (full_name,designation,email,phone,role_type,joined_date,status) VALUES (?,?,?,?,?,?,?)")
       ->execute([trim($d['full_name']??''),trim($d['designation']??''),trim($d['email']??''),trim($d['phone']??''),$d['role_type']??'executive',$d['joined_date']?:date('Y-m-d'),$d['status']??'active']);
    jsonOut(['ok' => true]);
}
if ($m === 'PUT') {
    $db->prepare("UPDATE members SET full_name=?,designation=?,email=?,phone=?,role_type=?,joined_date=?,status=? WHERE id=?")
       ->execute([trim($d['full_name']??''),trim($d['designation']??''),trim($d['email']??''),trim($d['phone']??''),$d['role_type']??'executive',$d['joined_date']?:null,$d['status']??'active',(int)$d['id']]);
    jsonOut(['ok' => true]);
}
if ($m === 'DELETE') {
    $db->prepare("DELETE FROM members WHERE id=?")->execute([(int)($d['id']??0)]);
    jsonOut(['ok' => true]);
}
