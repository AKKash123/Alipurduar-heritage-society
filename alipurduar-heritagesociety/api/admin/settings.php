<?php
require_once __DIR__ . '/../../config/db.php';
$d = json_decode(file_get_contents('php://input'), true) ?: [];
$st = getDB()->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
foreach ($d as $k => $v) $st->execute([(string)$k,(string)$v]);
jsonOut(['ok' => true]);
