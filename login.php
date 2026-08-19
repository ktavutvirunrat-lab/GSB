<?php
define('AUTH_SKIP', true);
require 'config.php';

$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email === '' || $password === '') {
        $error = 'กรุณากรอกอีเมลและรหัสผ่าน';
    } else {
        $user = authenticate_user($email, $password);
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
        }
    }
    $_SESSION['login_error'] = $error;
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>เข้าสู่ระบบ - ระบบบันทึกการขายหน้าร้าน</title>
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
</style>
</head>
<body class="theme-green">
<main class="container">
<div class="login-wrap">
    <div class="login-box">
        <h2>ระบบบันทึกการขายหน้าร้าน</h2>
        <p class="sub">เข้าสู่ระบบด้วยอีเมล</p>
        <?php if ($error !== ''): ?>
            <div class="login-error"><?php echo e($error); ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="field">
                <label>อีเมล</label>
                <input type="email" name="email" required placeholder="example@email.com" value="<?php echo e($_POST['email'] ?? ''); ?>">
            </div>
            <div class="field">
                <label>รหัสผ่าน</label>
                <input type="password" name="password" required placeholder="กรอกรหัสผ่าน">
            </div>
            <button type="submit" class="btn btn-primary">เข้าสู่ระบบ</button>
        </form>
        <div class="links">
            ยังไม่มีบัญชี? <a href="register.php">สมัครสมาชิก</a>
        </div>
    </div>
</div>
</main>
</body>
</html>
