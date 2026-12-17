<?php
require_once __DIR__ . '/../config/db.php';
$db = getDB();
$today = date('Y-m-d');
if (empty($_SESSION['ahs_counted_date']) || $_SESSION['ahs_counted_date'] !== $today) {
    $db->prepare("INSERT INTO daily_views (view_date, view_count) VALUES (?, 1) ON DUPLICATE KEY UPDATE view_count = view_count + 1")->execute([$today]);
    $_SESSION['ahs_counted_date'] = $today;
}
$todayViews = (int)($db->query("SELECT view_count FROM daily_views WHERE view_date = '$today'")->fetchColumn() ?: 1);
$totalViews = (int)($db->query("SELECT COALESCE(SUM(view_count), 0) FROM daily_views")->fetchColumn() ?: 1);
$settings = [];
foreach ($db->query("SELECT setting_key, setting_value FROM settings") as $row) $settings[$row['setting_key']] = $row['setting_value'];
$notices = $db->query("SELECT id, title, notice_date, summary, pdf_filename, pdf_original_name FROM notices WHERE is_active = 1 ORDER BY notice_date DESC, id DESC")->fetchAll();
jsonOut(['ok' => true, 'settings' => $settings, 'notices' => $notices, 'views' => ['today' => $todayViews, 'total' => $totalViews]]);
