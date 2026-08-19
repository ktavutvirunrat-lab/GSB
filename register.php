<?php
define('AUTH_SKIP', true);
require 'config.php';

$error = $_SESSION['register_error'] ?? '';
$success = $_SESSION['register_success'] ?? '';
unset($_SESSION['register_error']);
unset($_SESSION['register_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'กรุณากรอกข้อมูลให้ครบทุกช่อง';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'รูปแบบอีเมลไม่ถูกต้อง';
    } elseif (strlen($password) < 6) {
        $error = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    } elseif ($password !== $password2) {
        $error = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';
    } else {
        $ok = create_user($email, $password, $name);
        if ($ok) {
            $_SESSION['register_success'] = 'สมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ';
            header('Location: login.php');
            exit;
        } else {
            $error = 'อีเมลนี้ถูกใช้ไปแล้ว';
        }
    }
    $_SESSION['register_error'] = $error;
    header('Location: register.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>สมัครสมาชิก - ระบบบันทึกการขายหน้าร้าน</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.login-wrap{display:flex;justify-content:center;align-items:center;min-height:80vh}
.login-box{background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:36px;width:100%;max-width:400px;box-shadow:0 4px 20px rgba(0,0,0,0.08)}
.login-box h2{text-align:center;color:#0e6e56;margin-bottom:6px;font-size:22px}
.login-box .sub{text-align:center;color:#888;font-size:13px;margin-bottom:24px}
.login-box .field{margin-bottom:16px}
.login-box .field label{display:block;font-size:13px;font-weight:600;color:#444;margin-bottom:4px}
.login-box .field input{width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:14px}
.login-box .field input:focus{outline:none;border-color:#0e6e56;box-shadow:0 0 0 2px rgba(14,110,86,0.15)}
.login-box .btn-primary{width:100%;padding:11px;font-size:15px;margin-top:4px}
.login-box .links{text-align:center;margin-top:18px;font-size:13px;color:#666}
.login-box .links a{color:#0e6e56;text-decoration:none;font-weight:600}
.login-box .links a:hover{text-decoration:underline}
.login-error{background:#fef2f2;color:#dc2626;border:1px solid #fecaca;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:13px}
.login-success{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:13px}
</style>
</head>
<body class="theme-green">
<main class="container">
<div class="login-wrap">
    <div class="login-box">
        <h2>สมัครสมาชิก</h2>
        <p class="sub">สร้างบัญชีผู้ใช้ใหม่</p>
        <?php if ($error !== ''): ?>
            <div class="login-error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <?php if ($success !== ''): ?>
            <div class="login-success"><?php echo e($success); ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="field">
                <label>ชื่อ</label>
                <input type="text" name="name" required placeholder="ชื่อที่ต้องการแสดง" value="<?php echo e($_POST['name'] ?? ''); ?>">
            </div>
            <div class="field">
                <label>อีเมล</label>
                <input type="email" name="email" required placeholder="example@email.com" value="<?php echo e($_POST['email'] ?? ''); ?>">
            </div>
            <div class="field">
                <label>รหัสผ่าน</label>
                <input type="password" name="password" required placeholder="อย่างน้อย 6 ตัวอักษร">
            </div>
            <div class="field">
                <label>ยืนยันรหัสผ่าน</label>
                <input type="password" name="password2" required placeholder="กรอกรหัสผ่านอีกครั้ง">
            </div>
            <button type="submit" class="btn btn-primary">สมัครสมาชิก</button>
        </form>
        <div class="links">
            มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a>
        </div>
    </div>
</div>
</main>
</body>
</html>
