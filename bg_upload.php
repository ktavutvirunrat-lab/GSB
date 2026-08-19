<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['bgfile']['name'])) {
    echo json_encode(array('ok' => false, 'msg' => 'ไม่พบไฟล์ภาพ'));
    exit;
}

$f = $_FILES['bgfile'];
$allowed = array('jpg', 'jpeg', 'png', 'gif', 'webp');
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed)) {
    echo json_encode(array('ok' => false, 'msg' => 'ประเภทไฟล์ไม่รองรับ (รองรับ jpg/png/gif/webp)'));
    exit;
}
if ((int)$f['size'] > 5 * 1024 * 1024) {
    echo json_encode(array('ok' => false, 'msg' => 'ขนาดไฟล์ต้องไม่เกิน 5 MB'));
    exit;
}

$dir = __DIR__ . '/uploads/backgrounds';
if (!is_dir($dir)) mkdir($dir, 0777, true);

$name = 'bg_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
    echo json_encode(array('ok' => false, 'msg' => 'อัปโหลดไม่สำเร็จ กรุณาลองใหม่'));
    exit;
}

echo json_encode(array('ok' => true, 'url' => 'uploads/backgrounds/' . $name), JSON_UNESCAPED_UNICODE);
