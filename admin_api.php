<?php
require_once 'config.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');

define('ADMIN_KEY', 'haru2026');

// Parse query string manually in case $_GET is empty
parse_str($_SERVER['QUERY_STRING'] ?? '', $params);
$_POST_DATA = json_decode(file_get_contents('php://input'), true) ?? [];

$key    = trim($params['key'] ?? $_POST['key'] ?? $_POST_DATA['key'] ?? '');
$action = trim($params['action'] ?? $_POST['action'] ?? $_POST_DATA['action'] ?? '');

if ($key !== ADMIN_KEY) {
    http_response_code(403);
    sendJSON(['error' => 'Unauthorized', 'received' => $key, 'qs' => $_SERVER['QUERY_STRING'] ?? 'none']);
}

$db = getDB();

switch ($action) {

    case 'get_requests':
        $search = $db->real_escape_string($params['search'] ?? '');
        $status = $params['status'] ?? 'all';
        $where  = [];

        if ($status !== 'all' && in_array($status, ['pending','accepted','declined'])) {
            $s       = $db->real_escape_string($status);
            $where[] = "status='$s'";
        }
        if ($search !== '') {
            $where[] = "(name LIKE '%$search%' OR email LIKE '%$search%' OR service LIKE '%$search%')";
        }

        $wSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $res  = $db->query("SELECT * FROM commissions $wSQL ORDER BY created_at DESC");
        $rows = [];
        if ($res) while ($row = $res->fetch_assoc()) $rows[] = $row;

        $pr  = $db->query("SELECT COUNT(*) AS c FROM commissions WHERE status='pending'");
        $prv = $pr ? $pr->fetch_assoc() : ['c' => 0];

        $db->close();
        sendJSON(['requests' => $rows, 'pending_count' => (int)$prv['c']]);
        break;

    case 'set_status':
        $id     = (int)($_POST['id'] ?? $_POST_DATA['id'] ?? 0);
        $status = $_POST['status'] ?? $_POST_DATA['status'] ?? '';
        if (!$id || !in_array($status, ['pending','accepted','declined'])) {
            sendJSON(['error' => 'Invalid input']);
        }
        $s = $db->real_escape_string($status);
        $db->query("UPDATE commissions SET status='$s' WHERE id=$id");
        $db->close();
        sendJSON(['success' => true]);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? $_POST_DATA['id'] ?? 0);
        if (!$id) sendJSON(['error' => 'Invalid id']);
        $db->query("DELETE FROM commissions WHERE id=$id");
        $db->close();
        sendJSON(['success' => true]);
        break;

    case 'clear_declined':
        $db->query("DELETE FROM commissions WHERE status='declined'");
        $db->close();
        sendJSON(['success' => true]);
        break;

    case 'toggle_global':
        $val = $_POST['value'] ?? $_POST_DATA['value'] ?? '';
        if (!in_array($val, ['0','1'])) sendJSON(['error' => 'Invalid value']);
        $db->query("UPDATE global_settings SET setting_value='$val' WHERE setting_key='commissions_open'");
        $db->close();
        sendJSON(['success' => true]);
        break;

    case 'toggle_service':
        $svc = $db->real_escape_string($_POST['service'] ?? $_POST_DATA['service'] ?? '');
        $val = (int)($_POST['value'] ?? $_POST_DATA['value'] ?? 0);
        if (!$svc) sendJSON(['error' => 'Invalid service']);
        $db->query("UPDATE service_settings SET is_open=$val WHERE service_name='$svc'");
        $db->close();
        sendJSON(['success' => true]);
        break;

    case 'get_settings':
        $gr  = $db->query("SELECT setting_value FROM global_settings WHERE setting_key='commissions_open'");
        $grv = $gr ? $gr->fetch_assoc() : null;
        $sr  = $db->query("SELECT service_name, is_open FROM service_settings");
        $svcs = [];
        if ($sr) while ($row = $sr->fetch_assoc()) $svcs[$row['service_name']] = (bool)(int)$row['is_open'];
        $db->close();
        sendJSON(['global_open' => $grv ? ($grv['setting_value'] === '1') : true, 'services' => $svcs]);
        break;

    default:
        $db->close();
        sendJSON(['error' => 'Unknown action: ' . $action]);
}