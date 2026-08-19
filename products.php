<?php
require 'config.php';

$msg = $_SESSION['product_msg'] ?? '';
unset($_SESSION['product_msg']);

$all_products = $products;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $new_name = trim($_POST['new_name'] ?? '');
        if ($new_name === '') {
            $_SESSION['product_msg'] = 'กรุณากรอกชื่อสินค้า';
        } elseif (in_array($new_name, $all_products)) {
            $_SESSION['product_msg'] = 'ชื่อสินค้า "' . $new_name . '" มีอยู่แล้ว';
        } else {
            add_custom_product($new_name);
            $_SESSION['product_msg'] = 'เพิ่มสินค้า "' . $new_name . '" เรียบร้อยแล้ว';
        }
    } elseif ($action === 'delete') {
        $del_name = trim($_POST['name'] ?? '');
        if ($del_name !== '') {
            $cd = load_custom_data();
            $custom_products_list = $cd['products'] ?? array();
            $idx = array_search($del_name, $custom_products_list);
            if ($idx !== false) {
                array_splice($cd['products'], $idx, 1);
                save_custom_data($cd);
                $_SESSION['product_msg'] = 'ลบสินค้า "' . $del_name . '" เรียบร้อยแล้ว';
            } elseif (in_array($del_name, $products)) {
                add_deleted_product($del_name);
                $_SESSION['product_msg'] = 'ลบสินค้า "' . $del_name . '" เรียบร้อยแล้ว';
            } else {
                $_SESSION['product_msg'] = 'ไม่พบสินค้าที่ต้องการลบ';
            }
        }
    } elseif ($action === 'restore') {
        $restore_name = trim($_POST['name'] ?? '');
        if ($restore_name !== '') {
            remove_deleted_product($restore_name);
            $_SESSION['product_msg'] = 'คืนสินค้า "' . $restore_name . '" เรียบร้อยแล้ว';
        }
    }

    header('Location: products.php');
    exit;
}

$cd = load_custom_data();
$custom_products = $cd['products'] ?? array();
$deleted_products = get_deleted_products();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>จัดการชนิดสินค้า - ระบบบันทึกการขายหน้าร้าน</title>
<link rel="stylesheet" href="assets/style.css">
<style>
    .product-list { list-style: none; padding: 0; margin: 0; }
    .product-list li {
        display: flex; align-items: center; justify-content: space-between;
        padding: 10px 14px; border-bottom: 1px solid #eee;
    }
    .product-list li:last-child { border-bottom: none; }
    .product-list .p-name { font-size: 15px; }
    .product-list .p-badge {
        font-size: 11px; padding: 2px 8px; border-radius: 10px;
        background: #e8f5e9; color: #2e7d32; margin-left: 8px;
    }
    .product-list .p-default .p-badge {
        background: #e3f2fd; color: #1565c0;
    }
    .add-form { display: flex; gap: 10px; margin-top: 16px; }
    .add-form input[type="text"] { flex: 1; padding: 8px 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 15px; }
    .btn-delete {
        background: none; border: none; color: #c62828; cursor: pointer;
        font-size: 18px; padding: 4px 8px; border-radius: 4px;
    }
    .btn-delete:hover { background: #ffebee; }
</style>
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
    <div class="brand">
        <?php if (get_logo()): ?>
            <img src="<?php echo e(get_logo()); ?>" alt="โลโก้" class="top-logo" id="topLogo">
        <?php endif; ?>
        <h1>ระบบบันทึกการขายหน้าร้าน</h1>
    </div>
    <nav>
        <a href="index.php" class="btn btn-light">บันทึกรายการ</a>
        <a href="records.php" class="btn btn-light">ดูรายการที่บันทึกแล้ว</a>
        <a href="products.php" class="btn btn-light">จัดการสินค้า</a>
        <a href="dashboard.php" class="btn btn-light">Dashboard</a>
        <a href="logout.php" class="btn btn-light">ออกจากระบบ</a>
    </nav>
</div>
</header>

<main class="container">
    <?php if ($msg !== ''): ?>
        <div class="alert alert-success"><?php echo e($msg); ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>ชนิดสินค้าทั้งหมด</h2>
        <p class="hint">สินค้าที่เพิ่มใหม่จะถูกนำไปใช้ในแบบฟอร์มบันทึกรายการโดยอัตโนมัติ</p>

        <ul class="product-list">
            <?php foreach ($all_products as $i => $p): ?>
                <li class="<?php echo in_array($p, $custom_products) ? '' : 'p-default'; ?>">
                    <span>
                        <strong>(<?php echo $i + 1; ?>)</strong> <?php echo e($p); ?>
                        <?php if (in_array($p, $custom_products)): ?>
                            <span class="p-badge">เพิ่มเอง</span>
                        <?php else: ?>
                            <span class="p-badge">เดิม</span>
                        <?php endif; ?>
                    </span>
                    <form method="post" style="display:inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="name" value="<?php echo e($p); ?>">
                        <button type="submit" class="btn-delete" title="ลบสินค้านี้">&times;</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (!empty($deleted_products)): ?>
            <h3 style="margin-top:20px;color:#888;font-size:14px">สินค้าที่ถูกลบ</h3>
            <ul class="product-list">
                <?php foreach ($deleted_products as $dp): ?>
                    <li style="opacity:0.6">
                        <span>
                            <s><?php echo e($dp); ?></s>
                            <span class="p-badge" style="background:#ffebee;color:#c62828">ถูกลบ</span>
                        </span>
                        <form method="post" style="display:inline">
                            <input type="hidden" name="action" value="restore">
                            <input type="hidden" name="name" value="<?php echo e($dp); ?>">
                            <button type="submit" class="btn-restore" title="คืนสินค้านี้" style="background:none;border:none;color:#1565c0;cursor:pointer;font-size:13px;padding:4px 8px;border-radius:4px">คืน</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>เพิ่มชนิดสินค้าใหม่</h2>
        <form method="post" class="add-form">
            <input type="hidden" name="action" value="add">
            <input type="text" name="new_name" placeholder="กรอกชื่อสินค้าใหม่ เช่น (11) น้ำพริกกุ้งสด" required>
            <button type="submit" class="btn btn-primary">เพิ่มสินค้า</button>
        </form>
    </section>
</main>

<footer class="footer">
    <div class="container">ระบบบันทึกการขายหน้าร้าน - ติดต่อฝ่ายบัญชีเพื่อยกเลิกรายการ</div>
</footer>


</body>
</html>
