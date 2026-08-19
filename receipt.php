<?php
require 'config.php';

$all = load_records(current_user()['email'] ?? null);
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$batch_id = isset($_GET['batch_id']) && $_GET['batch_id'] !== '' ? (int)$_GET['batch_id'] : 0;

$group = array();
foreach ($all as $r) {
    if ($batch_id > 0 && (int)($r['batch_id'] ?? 0) === $batch_id) {
        $group[] = $r;
    } elseif ($id > 0 && (int)($r['id'] ?? 0) === $id) {
        $group[] = $r;
        if (($r['batch_id'] ?? '') !== '') {
            $bid = (string)$r['batch_id'];
            foreach ($all as $r2) {
                if ($r2 !== $r && ($r2['batch_id'] ?? '') === $bid) {
                    $group[] = $r2;
                }
            }
        }
        break;
    }
}

if (empty($group)) {
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>ไม่พบรายการ</title></head><body style="text-align:center;padding:60px;font-family:sans-serif"><h2>ไม่พบรายการที่ระบุ</h2><p><a href="javascript:history.back()">ย้อนกลับ</a></p></body></html>';
    exit;
}

usort($group, function ($a, $b) {
    return (int)($a['id'] ?? 0) - (int)($b['id'] ?? 0);
});

$r0 = $group[0];
$is_deliver = ($r0['transaction_type'] ?? '') === 'deliver_collect';
$company_name = 'ระบบบันทึกการขายหน้าร้าน';

$gda = 0; $gca = 0; $gdq = 0; $gcq = 0; $gpa = 0;
foreach ($group as $g) {
    $gda += (float)($g['delivery_amount'] ?? 0);
    $gca += (float)($g['collect_amount'] ?? 0);
    $gdq += (int)($g['delivery_qty'] ?? 0);
    $gcq += (int)($g['collect_qty'] ?? 0);
    $gpa += (float)($g['payment_amount'] ?? 0);
}
$outstanding = $gda - $gpa;
if ($outstanding < 0) $outstanding = 0;

$receipt_no = $r0['batch_id'] ?? ('R-' . $r0['id']);
$receipt_date = isset($r0['record_date']) ? date('d/m/Y', strtotime($r0['record_date'])) : date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ใบเสร็จรับเงิน <?php echo e($receipt_no); ?></title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Sarabun', 'Segoe UI', Tahoma, sans-serif; background: #f0f0f0; color: #333; }
.receipt-wrap { max-width: 400px; margin: 20px auto; background: #fff; border: 1px solid #ddd; border-radius: 4px; }
.receipt { padding: 24px 20px; }
.receipt-header { text-align: center; border-bottom: 2px dashed #ccc; padding-bottom: 12px; margin-bottom: 12px; }
.receipt-header .logo { max-height: 50px; margin-bottom: 4px; }
.receipt-header h1 { font-size: 16px; font-weight: 700; }
.receipt-header .sub { font-size: 12px; color: #666; margin-top: 2px; }
.receipt-info { font-size: 13px; margin-bottom: 12px; }
.receipt-info table { width: 100%; }
.receipt-info td { padding: 2px 0; vertical-align: top; }
.receipt-info td:first-child { color: #888; width: 90px; }
.receipt-info td:last-child { font-weight: 500; }
.receipt-items { border-top: 1px dashed #ccc; padding-top: 10px; margin-top: 10px; }
.receipt-items h3 { font-size: 13px; font-weight: 600; margin-bottom: 8px; color: #555; }
.receipt-items table { width: 100%; border-collapse: collapse; font-size: 13px; }
.receipt-items th { text-align: left; padding: 4px 0; border-bottom: 1px solid #ddd; font-weight: 600; color: #555; font-size: 12px; }
.receipt-items td { padding: 5px 0; border-bottom: 1px dotted #eee; }
.receipt-items .num { text-align: right; font-variant-numeric: tabular-nums; }
.receipt-items .prod-name { font-weight: 500; }
.receipt-items .prod-detail { font-size: 11px; color: #888; }
.receipt-total { border-top: 2px solid #333; margin-top: 10px; padding-top: 10px; }
.receipt-total table { width: 100%; font-size: 14px; }
.receipt-total td { padding: 3px 0; }
.receipt-total .num { text-align: right; font-variant-numeric: tabular-nums; }
.receipt-total .grand { font-weight: 700; font-size: 16px; }
.receipt-total .grand td { border-top: 1px solid #333; padding-top: 6px; }
.receipt-footer { text-align: center; border-top: 2px dashed #ccc; margin-top: 14px; padding-top: 12px; font-size: 11px; color: #999; }
.receipt-footer .thanks { font-size: 14px; font-weight: 600; color: #555; margin-bottom: 4px; }
.receipt-footer .barcode { font-family: monospace; font-size: 10px; letter-spacing: 1px; margin-top: 6px; color: #aaa; }
.btn-print {
    display: block; max-width: 400px; margin: 0 auto 20px; padding: 10px 24px;
    background: #0e6e56; color: #fff; border: none; border-radius: 8px;
    font-size: 15px; font-weight: 600; cursor: pointer; text-align: center;
}
.btn-print:hover { background: #0c5e48; }
.btn-back {
    display: block; max-width: 400px; margin: 0 auto 20px; padding: 10px 24px;
    background: #f3f4f6; color: #333; border: 1px solid #ddd; border-radius: 8px;
    font-size: 14px; cursor: pointer; text-align: center; text-decoration: none;
}
.btn-back:hover { background: #e5e7eb; }
@media print {
    body { background: #fff; margin: 0; padding: 0; }
    .btn-print, .btn-back, .no-print { display: none !important; }
    .receipt-wrap { margin: 0 auto; border: none; box-shadow: none; }
}
</style>
</head>
<body>

<button class="btn-print no-print" onclick="window.print()">พิมพ์ใบเสร็จ</button>
<a href="javascript:history.back()" class="btn-back no-print">ย้อนกลับ</a>

<div class="receipt-wrap">
    <div class="receipt">
        <div class="receipt-header">
            <?php if (get_logo()): ?>
                <img src="<?php echo e(get_logo()); ?>" alt="โลโก้" class="logo">
            <?php endif; ?>
            <h1><?php echo e($company_name); ?></h1>
            <div class="sub">ใบเสร็จรับเงิน / Receipt</div>
        </div>

        <div class="receipt-info">
            <table>
                <tr><td>เลขที่</td><td><?php echo e($receipt_no); ?></td></tr>
                <tr><td>วันที่</td><td><?php echo e($receipt_date); ?></td></tr>
                <tr><td>ร้านค้า</td><td><?php echo e($r0['store'] ?? ''); ?></td></tr>
                <tr><td>อำเภอ</td><td><?php echo e($r0['district'] ?? ''); ?></td></tr>
                <tr><td>รอบบัญชี</td><td><?php echo e($r0['accounting_month'] ?? ''); ?></td></tr>
                <tr><td>พนักงานขาย</td><td><?php echo e($r0['salesperson'] ?? ''); ?></td></tr>
                <tr><td>ประเภท</td><td><?php echo e($is_deliver ? 'ส่งสินค้าและเก็บกลับ' : 'ชำระเงิน'); ?></td></tr>
            </table>
        </div>

        <?php if ($is_deliver): ?>
        <div class="receipt-items">
            <h3>รายการสินค้า</h3>
            <table>
                <thead>
                    <tr>
                        <th>สินค้า</th>
                        <th class="num">ส่ง (ชิ้น)</th>
                        <th class="num">ส่ง (บาท)</th>
                        <th class="num">เก็บ (ชิ้น)</th>
                        <th class="num">เก็บ (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($group as $g): ?>
                        <?php
                            $pt = $g['product_type'] ?? '-';
                            $dq = (int)($g['delivery_qty'] ?? 0);
                            $da = (float)($g['delivery_amount'] ?? 0);
                            $cq = (int)($g['collect_qty'] ?? 0);
                            $ca = (float)($g['collect_amount'] ?? 0);
                        ?>
                        <tr>
                            <td class="prod-name"><?php echo e($pt); ?></td>
                            <td class="num"><?php echo $dq > 0 ? number_format($dq) : '-'; ?></td>
                            <td class="num"><?php echo $da > 0 ? money($da) : '-'; ?></td>
                            <td class="num"><?php echo $cq > 0 ? number_format($cq) : '-'; ?></td>
                            <td class="num"><?php echo $ca > 0 ? money($ca) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="receipt-total">
            <table>
                <tr>
                    <td>ยอดส่งสินค้ารวม</td>
                    <td class="num"><?php echo number_format($gdq); ?> ชิ้น</td>
                    <td class="num"><?php echo money($gda); ?> บาท</td>
                </tr>
                <tr>
                    <td>ยอดเก็บกลับรวม</td>
                    <td class="num"><?php echo number_format($gcq); ?> ชิ้น</td>
                    <td class="num"><?php echo money($gca); ?> บาท</td>
                </tr>
                <?php if ($gpa > 0): ?>
                <tr>
                    <td>ยอดชำระเงิน</td>
                    <td class="num"></td>
                    <td class="num"><?php echo money($gpa); ?> บาท</td>
                </tr>
                <?php endif; ?>
                <?php if ($outstanding > 0): ?>
                <tr class="grand">
                    <td>ค้างชำระ</td>
                    <td class="num"></td>
                    <td class="num" style="color:#dc2626"><?php echo money($outstanding); ?> บาท</td>
                </tr>
                <?php endif; ?>
            </table>
        </div>

        <?php else: ?>

        <div class="receipt-items">
            <h3>รายการชำระเงิน</h3>
            <table>
                <tbody>
                    <tr>
                        <td>ช่องทางชำระ</td>
                        <td class="num" colspan="2"><?php echo e($r0['payment_channel'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td>ยอดชำระ</td>
                        <td class="num" colspan="2" style="font-weight:700;font-size:15px"><?php echo money($gpa); ?> บาท</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <?php endif; ?>

        <?php if (!empty($r0['comment'])): ?>
        <div style="font-size:12px;color:#666;margin-top:10px;padding-top:8px;border-top:1px dashed #ddd">
            <strong>หมายเหตุ:</strong> <?php echo e($r0['comment']); ?>
        </div>
        <?php endif; ?>

        <div class="receipt-footer">
            <div class="thanks">ขอบคุณครับ/ค่ะ</div>
            <div>ใบเสร็จนี้ออกโดยระบบบันทึกการขายหน้าร้าน</div>
            <div class="barcode"><?php echo e($receipt_no); ?></div>
        </div>
    </div>
</div>

</body>
</html>
