<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('ok' => false, 'msg' => 'Method not allowed'));
    exit;
}

$old = get_logo();
if ($old && strpos($old, LOGO_URL . '/') === 0) {
    $oldPath = __DIR__ . '/' . $old;
    if (file_exists($oldPath)) @unlink($oldPath);
}

$s = load_settings();
$s['logo'] = null;
save_settings($s);

echo json_encode(array('ok' => true));
