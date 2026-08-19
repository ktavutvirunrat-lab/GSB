<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('ok' => false, 'msg' => 'Method not allowed'));
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$pass = $_POST['password'] ?? '';

if ($pass !== CANCEL_PASSWORD) {
    echo json_encode(array('ok' => false, 'msg' => 'รหัสผ่านไม่ถูกต้อง'));
    exit;
}

$records = load_records();
$bid = null;
$user_email = current_user()['email'] ?? '';
foreach ($records as $r) {
    if ((int)($r['id'] ?? 0) === $id) {
        $owner = strtolower($r['created_by'] ?? '');
        if ($owner !== '' && $owner !== strtolower($user_email)) {
            echo json_encode(array('ok' => false, 'msg' => 'ไม่สามารถยกเลิกรายการของผู้อื่นได้'));
            exit;
        }
        $bid = (string)($r['batch_id'] ?? '');
        break;
    }
}

$found = false;
if ($bid !== null) {
    foreach ($records as $i => $r) {
        if ((string)($r['batch_id'] ?? '') === $bid && ($r['status'] ?? '') === 'active') {
            $records[$i]['status'] = 'cancelled';
            $found = true;
        }
    }
}

if ($found) {
    save_records($records);
    echo json_encode(array('ok' => true));
} else {
    echo json_encode(array('ok' => false, 'msg' => 'ไม่พบรายการที่ต้องการยกเลิก หรือถูกยกเลิกไปแล้ว'));
}
