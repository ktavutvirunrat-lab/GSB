<?php
define('AUTH_SKIP', true);
require 'config.php';

if (!file_exists(data_path())) {
    save_records(array());
}

if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

$ok = is_writable(data_path()) || !file_exists(data_path());
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ติดตั้งระบบเสร็จเรียบร้อย</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container install-box">
    <div class="card center">
        <h1>ติดตั้งระบบเรียบร้อยแล้ว</h1>
        <?php if ($ok): ?>
            <p>สร้างไฟล์เก็บข้อมูล <strong>data.json</strong> เรียบร้อยแล้ว ข้อมูลใหม่จะถูกจดจำไว้ในไฟล์นี้</p>
        <?php else: ?>
            <p class="alert alert-error">ไม่สามารถสร้างไฟล์ data.json ได้ กรุณาตรวจสอบสิทธิ์การเขียนในโฟลเดอร์นี้</p>
        <?php endif; ?>
        <a href="index.php" class="btn btn-primary btn-big">เริ่มใช้งานระบบบันทึกการขาย</a>
    </div>
</main>
</body>
</html>
