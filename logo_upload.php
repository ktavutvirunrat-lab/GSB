<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['logofile']['name'])) {
    echo json_encode(array('ok' => false, 'msg' => 'ไม่พบไฟล์ภาพ'));
    exit;
}

$f = $_FILES['logofile'];
$allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp');
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed)) {
    echo json_encode(array('ok' => false, 'msg' => 'ประเภทไฟล์ไม่รองรับ (รองรับ jpg/png/gif/webp)'));
    exit;
}
if ((int)$f['size'] > 2 * 1024 * 1024) {
    echo json_encode(array('ok' => false, 'msg' => 'ขนาดไฟล์ต้องไม่เกิน 2 MB'));
    exit;
}

if (!is_dir(LOGO_DIR)) mkdir(LOGO_DIR, 0777, true);

$old = get_logo();
if ($old && strpos($old, LOGO_URL . '/') === 0) {
    $oldPath = __DIR__ . '/' . $old;
    if (file_exists($oldPath)) @unlink($oldPath);
}

$name = 'logo_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
if (!move_uploaded_file($f['tmp_name'], LOGO_DIR . '/' . $name)) {
    echo json_encode(array('ok' => false, 'msg' => 'อัปโหลดไม่สำเร็จ กรุณาลองใหม่'));
    exit;
}

$s = load_settings();
$s['logo'] = LOGO_URL . '/' . $name;
save_settings($s);

echo json_encode(array('ok' => true, 'url' => LOGO_URL . '/' . $name), JSON_UNESCAPED_UNICODE);
