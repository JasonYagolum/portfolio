<?php
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['error' => 'Method not allowed']);
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!$data) $data = $_POST;

$required = ['service','name','email','description','budget'];
foreach ($required as $f) {
    if (empty(trim($data[$f] ?? ''))) {
        sendJSON(['error' => "Missing field: $f"]);
    }
}

$db = getDB();

// Check global status
$gr = $db->query("SELECT setting_value FROM global_settings WHERE setting_key='commissions_open'");
$gv = $gr ? $gr->fetch_assoc() : null;
if ($gv && $gv['setting_value'] === '0') {
    sendJSON(['error' => 'Commissions are currently closed.']);
}

// Check per-service status
$svc = $db->real_escape_string(trim($data['service']));
$sr  = $db->query("SELECT is_open FROM service_settings WHERE service_name='$svc'");
$sv  = $sr ? $sr->fetch_assoc() : null;
if ($sv && (int)$sv['is_open'] === 0) {
    sendJSON(['error' => "The $svc service is currently closed."]);
}

$ref      = 'REQ-' . strtoupper(base_convert(time(), 10, 36)) . strtoupper(substr(md5(rand()), 0, 4));
$name     = $db->real_escape_string(trim($data['name']));
$email    = $db->real_escape_string(trim($data['email']));
$desc     = $db->real_escape_string(trim($data['description']));
$budget   = $db->real_escape_string(trim($data['budget']));
$deadline = $db->real_escape_string(trim($data['deadline'] ?? 'Flexible'));

$ok = $db->query("INSERT INTO commissions (ref_id,service,name,email,description,budget,deadline)
                  VALUES ('$ref','$svc','$name','$email','$desc','$budget','$deadline')");

$db->close();
sendJSON($ok ? ['success' => true, 'ref' => $ref] : ['error' => 'DB insert failed: ' . $db->error]);