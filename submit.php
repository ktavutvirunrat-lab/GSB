<?php
require 'config.php';

function fail($msg) {
    $_SESSION['form_error'] = $msg;
    header('Location: index.php');
    exit;
}

$type = $_POST['transaction_type'] ?? '';
if ($type !== 'deliver_collect' && $type !== 'payment') {
    fail('กรุณาเลือกประเภทการทำรายการ');
}

$district = trim($_POST['district'] ?? '');
$district_other = trim($_POST['district_other'] ?? '');
if ($district === '__other__') {
    if ($district_other === '') fail('กรุณากรอกชื่อเขตการขาย (อื่นๆ)');
    $district = $district_other;
    add_custom_district($district);
}
$store = trim($_POST['store'] ?? '');
$store_other = trim($_POST['store_other'] ?? '');
if ($store === '__other__') {
    if ($store_other === '') fail('กรุณากรอกชื่อร้านค้า (อื่นๆ)');
    $store = $store_other;
    add_custom_store($district, $store);
}
if (!isset($districts[$district]) || $store === '') {
    fail('กรุณาเลือกอำเภอและร้านค้า');
}

$month = trim($_POST['accounting_month'] ?? '');
if (!in_array($month, $months)) {
    fail('รอบบัญชีไม่ถูกต้อง');
}

$record_date_raw = trim($_POST['record_date'] ?? '');
if (!preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $record_date_raw, $mm)) {
    fail('รูปแบบวันที่ไม่ถูกต้อง (ต้องเป็น วว/ดด/ปปปป เช่น 07/08/2026)');
}
if (!checkdate((int)$mm[2], (int)$mm[1], (int)$mm[3])) {
    fail('วันที่ไม่ถูกต้อง');
}
$record_date = sprintf('%04d-%02d-%02d', (int)$mm[3], (int)$mm[2], (int)$mm[1]);

$salesperson = current_user()['name'] ?? '';

$comment = trim($_POST['comment'] ?? '');

$records = load_records(current_user()['email'] ?? null);

if ($type === 'deliver_collect') {

    $products_in = $_POST['product_type'] ?? array();
    $products_other = $_POST['product_other'] ?? array();
    $delivery_qty = $_POST['delivery_qty'] ?? array();
    $delivery_amount = $_POST['delivery_amount'] ?? array();
    $collect_qty = $_POST['collect_qty'] ?? array();
    $collect_amount = $_POST['collect_amount'] ?? array();

    $seen = array();
    $rows = array();
    if (is_array($products_in)) {
        foreach ($products_in as $i => $pt) {
            $pt = trim((string)$pt);
            if ($pt === '') continue;
            if ($pt === '__other__') {
                $po = trim((string)($products_other[$i] ?? ''));
                if ($po === '') fail('กรุณากรอกชื่อสินค้า (อื่นๆ)');
                $pt = add_custom_product($po);
            }
            if (!in_array($pt, $products)) fail('ชนิดสินค้าไม่ถูกต้อง');
            if (isset($seen[$pt])) fail('ชนิดสินค้า "' . $pt . '" ซ้ำกันในแบบฟอร์ม');
            $seen[$pt] = true;

            $dq = isset($delivery_qty[$i]) ? abs((int)$delivery_qty[$i]) : 0;
            $da = isset($delivery_amount[$i]) ? abs((float)$delivery_amount[$i]) : 0;
            $cq = isset($collect_qty[$i]) ? abs((int)$collect_qty[$i]) : 0;
            $ca = isset($collect_amount[$i]) ? abs((float)$collect_amount[$i]) : 0;

            if ($da <= 0 && $dq <= 0) fail('ชนิดสินค้า "' . $pt . '" ต้องระบุจำนวนส่งหรือยอดส่งอย่างน้อย 1 อย่าง');

            $rows[] = array($pt, $dq, $da, $cq, $ca);
        }
    }
    if (count($rows) === 0) fail('กรุณาเพิ่มรายการสินค้าอย่างน้อย 1 รายการ');

    foreach ($rows as $r) {
        foreach ($records as $existing) {
            if (($existing['status'] ?? '') !== 'active') continue;
            if (($existing['transaction_type'] ?? '') === 'deliver_collect'
                && ($existing['store'] ?? '') === $store
                && ($existing['accounting_month'] ?? '') === $month
                && ($existing['product_type'] ?? '') === $r[0]) {
                fail('ไม่สามารถบันทึกได้: ชนิดสินค้า "' . $r[0] . '" ของร้าน "' . $store . '" รอบบัญชี ' . $month . ' ได้ทำรายการไปแล้ว (ทำได้เพียง 1 ครั้งต่อสินค้า 1 ชนิด)');
            }
        }
    }

    $bid = next_id($records);
    $nid = $bid;
    foreach ($rows as $r) {
        $records[] = array(
            'id' => $nid++,
            'batch_id' => $bid,
            'transaction_type' => 'deliver_collect',
            'district' => $district,
            'store' => $store,
            'accounting_month' => $month,
            'product_type' => $r[0],
            'delivery_qty' => $r[1],
            'delivery_amount' => $r[2],
            'collect_qty' => $r[3],
            'collect_amount' => $r[4],
            'payment_amount' => null,
            'payment_channel' => null,
            'payment_channel_other' => null,
            'transfer_slip' => null,
            'salesperson' => $salesperson,
            'salesperson_other' => null,
            'record_date' => $record_date,
            'comment' => $comment,
            'status' => 'active',
            'created_by' => current_user()['email'] ?? '',
            'created_at' => date('Y-m-d H:i:s'),
        );
    }
    save_records($records);

    $_SESSION['form_success'] = 'บันทึกรายการส่งสินค้า / เก็บสินค้ากลับสำเร็จ (' . count($rows) . ' รายการ)';

} else {

    $payment_amount = isset($_POST['payment_amount']) ? (float)$_POST['payment_amount'] : 0;
    if ($payment_amount <= 0) fail('กรุณาระบุยอดชำระเงิน');

    $channel = trim($_POST['payment_channel'] ?? '');
    if ($channel === '') fail('กรุณาเลือกช่องทางการชำระ');
    $channel_other = trim($_POST['payment_channel_other'] ?? '');
    if ($channel === 'อื่นๆ') {
        if ($channel_other === '') fail('กรุณาระบุช่องทางการชำระอื่นๆ');
        $channel = $channel_other;
    }

    foreach ($records as $existing) {
        if (($existing['status'] ?? '') !== 'active') continue;
        if (($existing['transaction_type'] ?? '') === 'payment'
            && ($existing['store'] ?? '') === $store
            && ($existing['accounting_month'] ?? '') === $month) {
            fail('ไม่สามารถบันทึกได้: ร้าน "' . $store . '" รอบบัญชี ' . $month . ' ได้บันทึกการชำระเงินไปแล้ว');
        }
    }

    $slip_path = null;
    if ($channel === 'รับเงินโอน (แนบสลิป)') {
        if (empty($_FILES['transfer_slip']['name'])) fail('กรุณาแนบสลิปการโอนเงิน');
        $slip_path = handle_upload($_FILES['transfer_slip']);
        if ($slip_path === false) fail('อัปโหลดสลิปไม่สำเร็จ (รองรับ jpg/png/gif/webp/pdf ขนาดไม่เกิน 5 MB)');
    }

    $newId = next_id($records);
    $records[] = array(
        'id' => $newId,
        'batch_id' => $newId,
        'transaction_type' => 'payment',
        'district' => $district,
        'store' => $store,
        'accounting_month' => $month,
        'product_type' => null,
        'delivery_qty' => null,
        'delivery_amount' => null,
        'collect_qty' => null,
        'collect_amount' => null,
        'payment_amount' => $payment_amount,
        'payment_channel' => $channel,
        'payment_channel_other' => null,
        'transfer_slip' => $slip_path,
        'salesperson' => $salesperson,
        'salesperson_other' => null,
        'record_date' => $record_date,
        'comment' => $comment,
        'status' => 'active',
        'created_by' => current_user()['email'] ?? '',
        'created_at' => date('Y-m-d H:i:s'),
    );
    save_records($records);

    $_SESSION['form_success'] = 'บันทึกรายการชำระเงินสำเร็จ';
}

header('Location: records.php');
exit;
