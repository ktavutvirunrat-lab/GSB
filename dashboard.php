<?php
require 'config.php';

$all = load_records(current_user()['email'] ?? null);

$all_stores = array();
foreach ($all as $r) {
    if (($r['status'] ?? '') !== 'active') continue;
    $s = $r['store'] ?? '';
    if ($s !== '' && !in_array($s, $all_stores)) $all_stores[] = $s;
}
sort($all_stores);

$years = array();
foreach ($all as $r) {
    $rd = $r['record_date'] ?? '';
    if (preg_match('/^(\d{4})/', $rd, $m)) {
        $y = (int)$m[1];
        if (!in_array($y, $years)) $years[] = $y;
    }
}
rsort($years);
if (empty($years)) $years = array((int)date('Y'));

$f_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$f_month = $_GET['month'] ?? '';
$f_store = $_GET['store'] ?? '';

$filtered = array();
foreach ($all as $r) {
    if (($r['status'] ?? '') !== 'active') continue;
    $rd = $r['record_date'] ?? '';
    if (preg_match('/^(\d{4})/', $rd, $m)) {
        if ((int)$m[1] !== $f_year) continue;
    } else {
        continue;
    }
    if ($f_month !== '' && ($r['accounting_month'] ?? '') !== $f_month) continue;
    if ($f_store !== '' && ($r['store'] ?? '') !== $f_store) continue;
    $filtered[] = $r;
}

$total_delivery = 0;
$total_collect = 0;
$total_payment = 0;
$total_dq = 0;
$total_cq = 0;
$deliver_count = 0;
$payment_count = 0;
$stores_with_sales = array();
$product_sales = array();

foreach ($filtered as $r) {
    $da = (float)($r['delivery_amount'] ?? 0);
    $ca = (float)($r['collect_amount'] ?? 0);
    $pa = (float)($r['payment_amount'] ?? 0);
    $dq = (int)($r['delivery_qty'] ?? 0);
    $cq = (int)($r['collect_qty'] ?? 0);
    $total_delivery += $da;
    $total_collect += $ca;
    $total_payment += $pa;
    $total_dq += $dq;
    $total_cq += $cq;

    $store = $r['store'] ?? '';
    if ($store !== '' && !in_array($store, $stores_with_sales)) {
        $stores_with_sales[] = $store;
    }

    if (($r['transaction_type'] ?? '') === 'deliver_collect') {
        $deliver_count++;
        $pt = $r['product_type'] ?? '';
        if ($pt !== '') {
            if (!isset($product_sales[$pt])) {
                $product_sales[$pt] = array('name' => $pt, 'qty' => 0, 'amount' => 0);
            }
            $product_sales[$pt]['qty'] += $dq;
            $product_sales[$pt]['amount'] += $da;
        }
    } else {
        $payment_count++;
    }
}

$total_outstanding = $total_delivery - $total_payment;
if ($total_outstanding < 0) $total_outstanding = 0;

$month_abbr = array(
    'มกราคม' => 'ม.ค.', 'กุมภาพันธ์' => 'ก.พ.', 'มีนาคม' => 'มี.ค.',
    'เมษายน' => 'เม.ย.', 'พฤษภาคม' => 'พ.ค.', 'มิถุนายน' => 'มิ.ย.',
    'กรกฎาคม' => 'ก.ค.', 'สิงหาคม' => 'ส.ค.', 'กันยายน' => 'ก.ย.',
    'ตุลาคม' => 'ต.ค.', 'พฤศจิกายน' => 'พ.ย.', 'ธันวาคม' => 'ธ.ค.',
);

$monthly_data = array();
foreach ($months as $mi => $mn) {
    $monthly_data[$mn] = array('delivery' => 0, 'payment' => 0, 'count' => 0);
}
foreach ($filtered as $r) {
    $mn = $r['accounting_month'] ?? '';
    if (isset($monthly_data[$mn])) {
        $monthly_data[$mn]['delivery'] += (float)($r['delivery_amount'] ?? 0);
        $monthly_data[$mn]['payment'] += (float)($r['payment_amount'] ?? 0);
        $monthly_data[$mn]['count']++;
    }
}

$store_summary = array();
foreach ($filtered as $r) {
    $store = $r['store'] ?? '';
    if ($store === '') continue;
    if (!isset($store_summary[$store])) {
        $store_summary[$store] = array(
            'count' => 0, 'products' => array(), 'delivery' => 0, 'payment' => 0
        );
    }
    $store_summary[$store]['count']++;
    $store_summary[$store]['delivery'] += (float)($r['delivery_amount'] ?? 0);
    $store_summary[$store]['payment'] += (float)($r['payment_amount'] ?? 0);
    $pt = $r['product_type'] ?? '';
    if ($pt !== '' && !in_array($pt, $store_summary[$store]['products'])) {
        $store_summary[$store]['products'][] = $pt;
    }
}
uasort($store_summary, function ($a, $b) {
    return $b['delivery'] <=> $a['delivery'];
});

usort($product_sales, function ($a, $b) {
    return $b['amount'] <=> $a['amount'];
});
$top_products = array_slice($product_sales, 0, 10);

$chart_product_labels = array();
$chart_product_values = array();
$chart_product_names = array();
foreach ($top_products as $tp) {
    $chart_product_names[] = $tp['name'];
    $chart_product_labels[] = $tp['qty'] . ' ชิ้น';
    $chart_product_values[] = $tp['amount'];
}

$chart_monthly_labels = array();
$chart_monthly_delivery = array();
$chart_monthly_count = array();
foreach ($months as $mn) {
    $chart_monthly_labels[] = $month_abbr[$mn] ?? $mn;
    $chart_monthly_delivery[] = $monthly_data[$mn]['delivery'];
    $chart_monthly_count[] = $monthly_data[$mn]['count'];
}

$chart_store_labels = array();
$chart_store_values = array();
foreach ($store_summary as $sname => $sdata) {
    $chart_store_labels[] = $sname;
    $chart_store_values[] = $sdata['delivery'];
}

$chart_product_labels = array();
$chart_product_values = array();
foreach ($top_products as $tp) {
    $chart_product_labels[] = $tp['qty'] . ' ชิ้น';
    $chart_product_values[] = $tp['amount'];
}
$chart_product_names = array_column($top_products, null);
$chart_product_names = array_map(function ($p) { return $p['amount']; }, $top_products);
$chart_product_raw = $top_products;
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - ระบบบันทึกการขายหน้าร้าน</title>
<link rel="stylesheet" href="assets/style.css">
<style>
.db-filters{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin-bottom:18px}
.db-filters .field{min-width:150px}
.db-filters select{padding:6px 10px;border:1px solid #ccc;border-radius:6px;font-size:14px;width:100%}
.db-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:18px}
.db-card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px 16px;text-align:center}
.db-card .dc-val{font-size:22px;font-weight:700;color:#0e6e56;line-height:1.2}
.db-card .dc-label{font-size:12px;color:#666;margin-top:2px}
.db-card.danger .dc-val{color:#dc2626}
.db-section{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:16px;margin-bottom:16px}
.db-section h2{margin:0 0 12px;font-size:16px;color:#333}
.db-chart-row{display:flex;gap:16px;flex-wrap:wrap}
.db-chart-half{flex:1;min-width:300px}
.db-chart-half canvas{max-height:240px}
.db-table{width:100%;border-collapse:collapse;font-size:14px}
.db-table th{text-align:left;padding:8px 10px;border-bottom:2px solid #ddd;font-weight:600;font-size:13px;color:#555}
.db-table td{padding:8px 10px;border-bottom:1px solid #eee}
.db-table tr:hover{background:#f9fafb}
.db-table .num{text-align:right;font-variant-numeric:tabular-nums}
.db-table .tot{font-weight:700;border-top:2px solid #333}
.db-empty{text-align:center;padding:30px;color:#999}
@media(max-width:768px){.db-filters{flex-direction:column}.db-filters .field{min-width:unset;width:100%}.db-cards{grid-template-columns:1fr 1fr}.db-chart-half{min-width:unset;flex:1 1 100%}.db-table{font-size:12px}.db-table th,.db-table td{padding:6px 8px}}
@media(max-width:480px){.db-cards{grid-template-columns:1fr}.db-card .dc-val{font-size:18px}}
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
    <section class="card">
        <h2>Dashboard วิเคราะห์ยอดขาย</h2>

        <form method="get" class="db-filters" id="dbForm">
            <div class="field">
                <label>ปี</label>
                <select name="year" id="fYear">
                    <?php foreach ($years as $y): ?>
                        <option value="<?php echo $y; ?>" <?php if ($f_year === $y) echo 'selected'; ?>><?php echo $y + 543; ?> (<?php echo $y; ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>เดือน</label>
                <select name="month" id="fMonth">
                    <option value="">ทุกเดือน</option>
                    <?php foreach ($months as $m): ?>
                        <option value="<?php echo e($m); ?>" <?php if ($f_month === $m) echo 'selected'; ?>><?php echo e($m); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>ร้านค้า</label>
                <select name="store" id="fStore">
                    <option value="">ทุกร้านค้า</option>
                    <?php foreach ($all_stores as $s): ?>
                        <option value="<?php echo e($s); ?>" <?php if ($f_store === $s) echo 'selected'; ?>><?php echo e($s); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <button type="submit" class="btn btn-primary">แสดงข้อมูล</button>
            </div>
        </form>

        <div class="db-cards">
            <div class="db-card">
                <div class="dc-val"><?php echo money($total_delivery); ?></div>
                <div class="dc-label">ยอดส่งสินค้ารวม (บาท)</div>
            </div>
            <div class="db-card">
                <div class="dc-val"><?php echo number_format($deliver_count + $payment_count); ?></div>
                <div class="dc-label">จำนวนรายการทั้งหมด</div>
            </div>
            <div class="db-card">
                <div class="dc-val"><?php echo number_format($total_dq); ?></div>
                <div class="dc-label">จำนวนสินค้าส่ง (ชิ้น)</div>
            </div>
            <div class="db-card">
                <div class="dc-val"><?php echo money($total_payment); ?></div>
                <div class="dc-label">ยอดชำระเงินรวม (บาท)</div>
            </div>
            <div class="db-card danger">
                <div class="dc-val"><?php echo money($total_outstanding); ?></div>
                <div class="dc-label">ยอดค้างชำระ (บาท)</div>
            </div>
            <div class="db-card">
                <div class="dc-val"><?php echo number_format(count($stores_with_sales)); ?></div>
                <div class="dc-label">ร้านค้าที่มีรายการขาย</div>
            </div>
        </div>
    </section>

    <div class="db-chart-row">
        <section class="card db-chart-half">
            <h2>📈 ยอดขายรายเดือน <?php echo $f_year + 543; ?></h2>
            <canvas id="chartMonthly" style="max-height:240px"></canvas>
        </section>
        <section class="card db-chart-half">
            <h2>🍩 สัดส่วนยอดขายแต่ละร้าน</h2>
            <canvas id="chartDonut" style="max-height:240px"></canvas>
        </section>
    </div>

    <div class="db-chart-row">
        <section class="card db-chart-half">
            <h2>📊 ยอดขายแต่ละร้าน</h2>
            <canvas id="chartStore" style="max-height:280px"></canvas>
        </section>
        <section class="card db-chart-half">
            <h2>🏆 สินค้าขายดี Top 10</h2>
            <canvas id="chartProduct" style="max-height:280px"></canvas>
        </section>
    </div>

    <section class="card">
        <h2>📋 สรุปยอดขายแต่ละร้าน</h2>
        <?php if (empty($store_summary)): ?>
            <div class="db-empty">ไม่มีข้อมูลในช่วงที่เลือก</div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="db-table">
                    <thead>
                        <tr>
                            <th>ลำดับ</th>
                            <th>ร้านค้า</th>
                            <th class="num">รายการ</th>
                            <th class="num">จำนวนสินค้า</th>
                            <th class="num">ยอดส่ง (บาท)</th>
                            <th class="num">ยอดชำระ (บาท)</th>
                            <th class="num">ค้างชำระ (บาท)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 0;
                        $t_count = 0;
                        $t_products = 0;
                        $t_delivery = 0;
                        $t_payment = 0;
                        foreach ($store_summary as $sname => $sdata):
                            $i++;
                            $t_count += $sdata['count'];
                            $t_products += count($sdata['products']);
                            $t_delivery += $sdata['delivery'];
                            $t_payment += $sdata['payment'];
                            $outstanding = $sdata['delivery'] - $sdata['payment'];
                            if ($outstanding < 0) $outstanding = 0;
                        ?>
                            <tr>
                                <td><?php echo $i; ?></td>
                                <td><?php echo e($sname); ?></td>
                                <td class="num"><?php echo number_format($sdata['count']); ?></td>
                                <td class="num"><?php echo number_format(count($sdata['products'])); ?></td>
                                <td class="num"><?php echo money($sdata['delivery']); ?></td>
                                <td class="num"><?php echo money($sdata['payment']); ?></td>
                                <td class="num"><?php echo money($outstanding); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="tot">
                            <td colspan="2">รวมทั้งหมด</td>
                            <td class="num"><?php echo number_format($t_count); ?></td>
                            <td class="num"><?php echo number_format($t_products); ?></td>
                            <td class="num"><?php echo money($t_delivery); ?></td>
                            <td class="num"><?php echo money($t_payment); ?></td>
                            <td class="num"><?php echo money($t_delivery - $t_payment > 0 ? $t_delivery - $t_payment : 0); ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<footer class="footer">
    <div class="container">ระบบบันทึกการขายหน้าร้าน - Dashboard</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
(function () {
    var labels_m = <?php echo json_encode($chart_monthly_labels, JSON_UNESCAPED_UNICODE); ?>;
    var data_m_d = <?php echo json_encode($chart_monthly_delivery, JSON_UNESCAPED_UNICODE); ?>;
    var data_m_c = <?php echo json_encode($chart_monthly_count, JSON_UNESCAPED_UNICODE); ?>;

    new Chart(document.getElementById('chartMonthly'), {
        type: 'bar',
        data: {
            labels: labels_m,
            datasets: [{
                label: 'ยอดส่งสินค้า (บาท)',
                data: data_m_d,
                backgroundColor: '#2563eb',
                borderRadius: 4,
                yAxisID: 'y'
            }, {
                label: 'จำนวนรายการ',
                data: data_m_c,
                type: 'line',
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245,158,11,0.1)',
                fill: true,
                tension: 0.3,
                pointRadius: 3,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } },
            scales: {
                y: { beginAtZero: true, position: 'left', title: { display: true, text: 'บาท' } },
                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'รายการ' } }
            }
        }
    });

    var labels_d = <?php echo json_encode($chart_store_labels, JSON_UNESCAPED_UNICODE); ?>;
    var data_d = <?php echo json_encode($chart_store_values, JSON_UNESCAPED_UNICODE); ?>;
    var colors_d = labels_d.map(function (_, i) {
        var c = ['#2563eb','#dc2626','#16a34a','#f59e0b','#8b5cf6','#ec4899','#06b6d4','#84cc16','#f97316','#6366f1','#14b8a6','#e11d48','#0ea5e9','#a855f7','#eab308'];
        return c[i % c.length];
    });

    new Chart(document.getElementById('chartDonut'), {
        type: 'doughnut',
        data: {
            labels: labels_d,
            datasets: [{ data: data_d, backgroundColor: colors_d, borderWidth: 2, borderColor: '#fff' }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'right', labels: { font: { size: 11 }, padding: 8 } },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            var total = ctx.dataset.data.reduce(function(a,b){return a+b;},0);
                            var pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                            return ctx.label + ': ' + ctx.parsed.toLocaleString() + ' บาท (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });

    var labels_s = <?php echo json_encode($chart_store_labels, JSON_UNESCAPED_UNICODE); ?>;
    var data_s = <?php echo json_encode($chart_store_values, JSON_UNESCAPED_UNICODE); ?>;
    var colors_s = labels_s.map(function (_, i) {
        var c = ['#2563eb','#dc2626','#16a34a','#f59e0b','#8b5cf6','#ec4899','#06b6d4','#84cc16','#f97316','#6366f1','#14b8a6','#e11d48','#0ea5e9','#a855f7','#eab308'];
        return c[i % c.length];
    });

    new Chart(document.getElementById('chartStore'), {
        type: 'bar',
        data: {
            labels: labels_s,
            datasets: [{ label: 'ยอดส่งสินค้า (บาท)', data: data_s, backgroundColor: colors_s, borderRadius: 4 }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true } }
        }
    });

    var name_p = <?php echo json_encode($chart_product_names, JSON_UNESCAPED_UNICODE); ?>;
    var data_p = <?php echo json_encode($chart_product_values, JSON_UNESCAPED_UNICODE); ?>;
    var pc = ['#16a34a','#2563eb','#f59e0b','#dc2626','#8b5cf6','#ec4899','#06b6d4','#84cc16','#f97316','#6366f1'];

    new Chart(document.getElementById('chartProduct'), {
        type: 'bar',
        data: {
            labels: name_p,
            datasets: [{ label: 'ยอดขาย (บาท)', data: data_p, backgroundColor: pc, borderRadius: 4 }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true } }
        }
    });
})();
</script>

</body>
</html>
