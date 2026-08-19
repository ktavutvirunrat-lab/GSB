<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array('ok' => false));
    exit;
}

$store = trim($_POST['store'] ?? '');
$month = trim($_POST['month'] ?? '');

if ($store === '' || !in_array($month, $months)) {
    echo json_encode(array('ok' => false));
    exit;
}

$prev = previous_month($month);
$records = load_records(current_user()['email'] ?? null);

$rows = array();
foreach ($records as $r) {
    if (($r['transaction_type'] ?? '') === 'deliver_collect'
        && ($r['status'] ?? '') === 'active'
        && ($r['store'] ?? '') === $store
        && ($r['accounting_month'] ?? '') === $prev) {
        $rows[] = $r;
    }
}
usort($rows, function ($a, $b) {
    return (int)($a['id'] ?? 0) - (int)($b['id'] ?? 0);
});

$td = 0;
$tc = 0;
foreach ($rows as $r) {
    $td += (float)$r['delivery_amount'];
    $tc += (float)$r['collect_amount'];
}

echo json_encode(array(
    'ok' => true,
    'prev_month' => $prev,
    'rows' => $rows,
    'total_delivery' => $td,
    'total_collect' => $tc,
), JSON_UNESCAPED_UNICODE);
