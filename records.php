<?php
require 'config.php';

$flash_success = $_SESSION['form_success'] ?? '';
unset($_SESSION['form_success']);

$f_type = $_GET['type'] ?? '';
$f_district = $_GET['district'] ?? '';
$f_month = $_GET['month'] ?? '';
$f_status = $_GET['status'] ?? 'active';
$f_search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 50;

$all = load_records(current_user()['email'] ?? null);

$filtered = array();
foreach ($all as $r) {
    if ($f_type !== '' && ($r['transaction_type'] ?? '') !== $f_type) continue;
    if ($f_district !== '' && ($r['district'] ?? '') !== $f_district) continue;
    if ($f_month !== '' && ($r['accounting_month'] ?? '') !== $f_month) continue;
    if ($f_status === 'cancelled') {
        if (($r['status'] ?? '') !== 'cancelled') continue;
    } else {
        if (($r['status'] ?? '') !== 'active') continue;
    }
    if ($f_search !== '') {
        $hay = ($r['store'] ?? '') . ' ' . ($r['salesperson'] ?? '') . ' ' . ($r['product_type'] ?? '') . ' ' . ($r['comment'] ?? '');
        if (mb_stripos($hay, $f_search) === false) continue;
    }
    $filtered[] = $r;
}

usort($filtered, function ($a, $b) {
    $ca = $a['created_at'] ?? '';
    $cb = $b['created_at'] ?? '';
    if ($ca === $cb) return (int)($b['id'] ?? 0) - (int)($a['id'] ?? 0);
    return strcmp($cb, $ca);
});

$grouped = array();
$groupIndex = array();
foreach ($filtered as $r) {
    $is_batch = ($r['transaction_type'] ?? '') === 'deliver_collect'
        && (($r['batch_id'] ?? '') !== '' && ($r['batch_id'] ?? null) !== null);
    if ($is_batch) {
        $bid = (string)$r['batch_id'];
        if (isset($groupIndex[$bid])) {
            $grouped[$groupIndex[$bid]][] = $r;
        } else {
            $groupIndex[$bid] = count($grouped);
            $grouped[] = array($r);
        }
    } else {
        $grouped[] = array($r);
    }
}

$total = count($grouped);
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;
$records = array_slice($grouped, $offset, $per);

$dq = 0; $da = 0; $cq = 0; $ca = 0; $pa = 0;
foreach ($filtered as $r) {
    $dq += (int)($r['delivery_qty'] ?? 0);
    $da += (float)($r['delivery_amount'] ?? 0);
    $cq += (int)($r['collect_qty'] ?? 0);
    $ca += (float)($r['collect_amount'] ?? 0);
    $pa += (float)($r['payment_amount'] ?? 0);
}
$sum = array('dq' => $dq, 'da' => $da, 'cq' => $cq, 'ca' => $ca, 'pa' => $pa, 'cnt' => $total);

function filter_url($extra = array()) {
    $q = array_merge($_GET, $extra);
    unset($q['page']);
    return '?' . http_build_query($q);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>รายการที่บันทึกแล้ว - ระบบบันทึกการขายหน้าร้าน</title>
<link rel="stylesheet" href="assets/style.css">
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
    <?php if ($flash_success !== ''): ?>
        <div class="alert alert-success"><?php echo e($flash_success); ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>รายการที่บันทึกแล้ว</h2>

        <form method="get" class="filter-form">
            <div class="grid-4">
                <div class="field">
                    <label>ประเภทการทำรายการ</label>
                    <select name="type">
                        <option value="">ทั้งหมด</option>
                        <?php foreach ($transaction_types as $v => $label): ?>
                            <option value="<?php echo e($v); ?>" <?php if ($f_type === $v) echo 'selected'; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>อำเภอ</label>
                    <select name="district">
                        <option value="">ทั้งหมด</option>
                        <?php foreach ($districts as $d => $stores): ?>
                            <option value="<?php echo e($d); ?>" <?php if ($f_district === $d) echo 'selected'; ?>><?php echo e($d); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>รอบบัญชี</label>
                    <select name="month">
                        <option value="">ทั้งหมด</option>
                        <?php foreach ($months as $m): ?>
                            <option value="<?php echo e($m); ?>" <?php if ($f_month === $m) echo 'selected'; ?>><?php echo e($m); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>สถานะ</label>
                    <select name="status">
                        <option value="active" <?php if ($f_status === 'active') echo 'selected'; ?>>ปกติ</option>
                        <option value="cancelled" <?php if ($f_status === 'cancelled') echo 'selected'; ?>>ถูกยกเลิก</option>
                    </select>
                </div>
            </div>
            <div class="filter-row">
                <input type="text" name="q" value="<?php echo e($f_search); ?>" placeholder="ค้นหาร้านค้า / พนักงานขาย / ชนิดสินค้า...">
                <button type="submit" class="btn btn-primary">ค้นหา</button>
                <a href="records.php" class="btn btn-light">ล้างตัวกรอง</a>
            </div>
        </form>

        <div class="export-row">
            <span class="export-label">ส่งออกรายงาน (ตามตัวกรอง):</span>
            <a href="export.php?<?php echo e(http_build_query(array_filter(array(
                'type' => $f_type, 'district' => $f_district, 'month' => $f_month,
                'status' => $f_status, 'q' => $f_search,
            )))); ?>" class="btn btn-primary">ดาวน์โหลด Excel (CSV)</a>
            <button type="button" class="btn btn-light" onclick="copySheetUrl()">คัดลอกลิงก์สำหรับ Google Sheets</button>
        </div>

        <div class="summary-cards">
            <div class="sum-card">
                <span class="sum-label">รายการทั้งหมด</span>
                <span class="sum-value"><?php echo number_format((int)$sum['cnt']); ?></span>
            </div>
            <div class="sum-card">
                <span class="sum-label">ยอดส่งสินค้ารวม</span>
                <span class="sum-value"><?php echo money($sum['da']); ?> บาท</span>
                <span class="sum-sub"><?php echo number_format((int)$sum['dq']); ?> ชิ้น</span>
            </div>
            <div class="sum-card">
                <span class="sum-label">ยอดเก็บกลับรวม</span>
                <span class="sum-value"><?php echo money($sum['ca']); ?> บาท</span>
                <span class="sum-sub"><?php echo number_format((int)$sum['cq']); ?> ชิ้น</span>
            </div>
            <div class="sum-card">
                <span class="sum-label">ยอดชำระเงินรวม</span>
                <span class="sum-value"><?php echo money($sum['pa']); ?> บาท</span>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ประเภท</th>
                        <th>อำเภอ</th>
                        <th>ร้านค้า</th>
                        <th>รอบบัญชี</th>
                        <th>ชนิดสินค้า</th>
                        <th>ยอดส่ง</th>
                        <th>ยอดเก็บกลับ</th>
                        <th>ยอดชำระ</th>
                        <th>ช่องทางชำระ</th>
                        <th>พนักงานขาย</th>
                        <th>วันที่</th>
                        <th>สถานะ</th>
                        <th></th>
                        <th>ใบเสร็จ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($records) === 0): ?>
                        <tr><td colspan="15" class="empty">ไม่พบรายการ</td></tr>
                    <?php endif; ?>
                    <?php foreach ($records as $group): ?>
                        <?php
                            $r = $group[0];
                            $is_deliver = ($r['transaction_type'] === 'deliver_collect');
                            $multi = $is_deliver && count($group) > 1;
                            $gda = 0; $gca = 0; $gdq = 0; $gcq = 0;
                            foreach ($group as $g) {
                                $gda += (float)($g['delivery_amount'] ?? 0);
                                $gca += (float)($g['collect_amount'] ?? 0);
                                $gdq += (int)($g['delivery_qty'] ?? 0);
                                $gcq += (int)($g['collect_qty'] ?? 0);
                            }
                            $is_cancelled = ($r['status'] ?? '') === 'cancelled';
                            $g_min = PHP_INT_MAX;
                            $g_max = 0;
                            foreach ($group as $g) {
                                $gid = (int)$g['id'];
                                if ($gid < $g_min) $g_min = $gid;
                                if ($gid > $g_max) $g_max = $gid;
                            }
                        ?>
                        <tr class="<?php echo $is_cancelled ? 'row-cancelled' : ''; ?>">
                            <td><?php echo $multi ? $g_min . ' - ' . $g_max : $g_min; ?></td>
                            <td><span class="badge <?php echo $is_deliver ? 'badge-deliver' : 'badge-payment'; ?>"><?php echo e($transaction_types[$r['transaction_type']] ?? $r['transaction_type']); ?></span></td>
                            <td><?php echo e($r['district']); ?></td>
                            <td><?php echo e($r['store']); ?></td>
                            <td><?php echo e($r['accounting_month']); ?></td>
                            <td>
                                <?php if ($is_deliver): ?>
                                    <?php foreach ($group as $gi => $g): ?>
                                        <?php if ($gi > 0): ?><br><?php endif; ?>
                                        <?php
                                            $line = $g['product_type'];
                                            $dets = array();
                                            if ((int)($g['delivery_qty'] ?? 0) > 0) $dets[] = 'ส่ง ' . (int)$g['delivery_qty'] . ' ชิ้น';
                                            if ((float)($g['delivery_amount'] ?? 0) > 0) $dets[] = money($g['delivery_amount']) . ' บาท';
                                            if ((int)($g['collect_qty'] ?? 0) > 0) $dets[] = 'เก็บ ' . (int)$g['collect_qty'] . ' ชิ้น';
                                            if ((float)($g['collect_amount'] ?? 0) > 0) $dets[] = 'เก็บ ' . money($g['collect_amount']) . ' บาท';
                                            echo e($line);
                                            if ($dets) echo ' <span class="sub">(' . e(implode(', ', $dets)) . ')</span>';
                                        ?>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="num"><?php echo $is_deliver ? '<strong>' . money($gda) . '</strong>' . ($gdq ? '<span class="sub"> (' . number_format($gdq) . ' ชิ้น)</span>' : '') : '-'; ?></td>
                            <td class="num"><?php echo $is_deliver ? '<strong>' . money($gca) . '</strong>' . ($gcq ? '<span class="sub"> (' . number_format($gcq) . ' ชิ้น)</span>' : '') : '-'; ?></td>
                            <td class="num strong"><?php echo $is_deliver ? '-' : money($r['payment_amount']); ?></td>
                            <td>
                                <?php if (!$is_deliver): ?>
                                    <?php echo e($r['payment_channel']); ?>
                                    <?php if ($r['transfer_slip']): ?>
                                        <br><a href="<?php echo e($r['transfer_slip']); ?>" target="_blank" class="link">ดูสลิป</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($r['salesperson']); ?></td>
                            <td><?php echo e(date('d/m/Y', strtotime($r['record_date']))); ?><br><span class="sub"><?php echo e(substr($r['created_at'] ?? '', 11, 5)); ?></span></td>
                            <td>
                                <?php if ($is_cancelled): ?>
                                    <span class="badge badge-cancel">ยกเลิก</span>
                                <?php else: ?>
                                    <span class="badge badge-active">ปกติ</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$is_cancelled): ?>
                                    <button type="button" class="btn-cancel" onclick="cancelRecord(<?php echo $g_min; ?>)">ยกเลิก</button>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                    $receipt_url = ($r['batch_id'] ?? '') !== ''
                                        ? 'receipt.php?batch_id=' . urlencode($r['batch_id'])
                                        : 'receipt.php?id=' . $g_min;
                                ?>
                                <a href="<?php echo e($receipt_url); ?>" target="_blank" class="btn-receipt">ใบเสร็จ</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <div class="pagination">
                <?php for ($p = 1; $p <= $pages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="page active"><?php echo $p; ?></span>
                    <?php else: ?>
                        <a class="page" href="<?php echo e(filter_url(array('page' => $p))); ?>"><?php echo $p; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<footer class="footer">
    <div class="container">ระบบบันทึกการขายหน้าร้าน - เมื่อส่งแบบฟอร์มแล้วไม่สามารถแก้ไขได้ หากต้องการยกเลิกกรุณาติดต่อฝ่ายบัญชี</div>
</footer>

<script>
function cancelRecord(id) {
    var pass = prompt('โปรดกรอกรหัสผ่านฝ่ายบัญชี เพื่อยกเลิกรายการที่ ' + id + ':');
    if (pass === null || pass === '') return;
    var fd = new FormData();
    fd.append('id', id);
    fd.append('password', pass);
    fetch('cancel.php', { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            alert(d.ok ? 'ยกเลิกรายการสำเร็จ' : (d.msg || 'เกิดข้อผิดพลาด'));
            if (d.ok) location.reload();
        })
        .catch(function () { alert('เกิดข้อผิดพลาดในการเชื่อมต่อ'); });
}

function copySheetUrl() {
    var base = location.origin + location.pathname.replace(/[^/]*$/, '');
    var url = base + 'export.php?<?php echo e(http_build_query(array_filter(array(
        'type' => $f_type, 'district' => $f_district, 'month' => $f_month,
        'status' => $f_status, 'q' => $f_search,
    )))); ?>';
    var textarea = document.createElement('textarea');
    textarea.value = url;
    document.body.appendChild(textarea);
    textarea.select();
    try {
        document.execCommand('copy');
        alert('คัดลอกลิงก์แล้ว นำไปวางใน Google Sheets > File > Import > Upload เพื่อนำเข้าข้อมูล');
    } catch (err) {
        prompt('คัดลอกลิงก์นี้', url);
    }
    document.body.removeChild(textarea);
}
</script>

</body>
</html>
