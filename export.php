<?php
require 'config.php';

$f_type = $_GET['type'] ?? '';
$f_district = $_GET['district'] ?? '';
$f_month = $_GET['month'] ?? '';
$f_status = $_GET['status'] ?? 'active';
$f_search = trim($_GET['q'] ?? '');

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

$fname = 'รายงาน_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="report_' . date('Ymd_His') . '.csv"; filename*=UTF-8\'\'' . rawurlencode($fname));
header('Cache-Control: no-store, no-cache, must-revalidate');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

$header = array(
    'ID', 'ประเภทการทำรายการ', 'อำเภอ', 'ร้านค้า', 'รอบบัญชี', 'ชนิดสินค้า',
    'ยอดส่ง (ชิ้น)', 'ยอดส่ง (บาท)', 'ยอดเก็บกลับ (ชิ้น)', 'ยอดเก็บกลับ (บาท)',
    'ยอดชำระ (บาท)', 'ช่องทางชำระ', 'ช่องทางอื่นๆ', 'พนักงานขาย',
    'วันที่ทำรายการ', 'หมายเหตุ', 'สถานะ', 'วันที่บันทึก',
);
fputcsv($out, $header);

foreach ($filtered as $r) {
    $type_label = $transaction_types[$r['transaction_type']] ?? $r['transaction_type'];
    $status_label = ($r['status'] ?? '') === 'cancelled' ? 'ถูกยกเลิก' : 'ปกติ';
    $row = array(
        (int)($r['id'] ?? 0),
        $type_label,
        $r['district'] ?? '',
        $r['store'] ?? '',
        $r['accounting_month'] ?? '',
        $r['product_type'] ?? '',
        (int)($r['delivery_qty'] ?? 0),
        money($r['delivery_amount'] ?? 0),
        (int)($r['collect_qty'] ?? 0),
        money($r['collect_amount'] ?? 0),
        money($r['payment_amount'] ?? 0),
        $r['payment_channel'] ?? '',
        $r['payment_channel_other'] ?? '',
        $r['salesperson'] ?? '',
        $r['record_date'] ?? '',
        $r['comment'] ?? '',
        $status_label,
        $r['created_at'] ?? '',
    );
    fputcsv($out, $row);
}

$dq = 0; $da = 0; $cq = 0; $ca = 0; $pa = 0;
foreach ($filtered as $r) {
    $dq += (int)($r['delivery_qty'] ?? 0);
    $da += (float)($r['delivery_amount'] ?? 0);
    $cq += (int)($r['collect_qty'] ?? 0);
    $ca += (float)($r['collect_amount'] ?? 0);
    $pa += (float)($r['payment_amount'] ?? 0);
}

fputcsv($out, array());
fputcsv($out, array('สรุป'));
fputcsv($out, array('รายการทั้งหมด', count($filtered)));
fputcsv($out, array('ยอดส่งสินค้ารวม (บาท)', money($da)));
fputcsv($out, array('ยอดส่งสินค้ารวม (ชิ้น)', (int)$dq));
fputcsv($out, array('ยอดเก็บกลับรวม (บาท)', money($ca)));
fputcsv($out, array('ยอดเก็บกลับรวม (ชิ้น)', (int)$cq));
fputcsv($out, array('ยอดชำระเงินรวม (บาท)', money($pa)));

fclose($out);
exit;
