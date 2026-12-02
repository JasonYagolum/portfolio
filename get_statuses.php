<?php
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$db = getDB();

$gr  = $db->query("SELECT setting_value FROM global_settings WHERE setting_key='commissions_open'");
$grv = $gr ? $gr->fetch_assoc() : null;
$globalOpen = $grv ? ($grv['setting_value'] === '1') : true;

$sr  = $db->query("SELECT service_name, is_open FROM service_settings");
$svcs = [];
if ($sr) {
    while ($row = $sr->fetch_assoc()) {
        $svcs[$row['service_name']] = (bool)(int)$row['is_open'];
    }
}

$db->close();
sendJSON(['global_open' => $globalOpen, 'services' => $svcs]);