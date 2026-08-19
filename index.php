<?php
require 'config.php';

$flash_error = $_SESSION['form_error'] ?? '';
unset($_SESSION['form_error']);
$today = date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ระบบบันทึกการขายหน้าร้าน</title>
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
    <?php if ($flash_error !== ''): ?>
        <div class="alert alert-error"><?php echo e($flash_error); ?></div>
    <?php endif; ?>

    <div class="notice">
        <strong>ข้อควรทราบ:</strong> เมื่อกดส่งแบบฟอร์มแล้ว จะไม่สามารถแก้ไขข้อมูลได้ หากต้องการยกเลิกรายการ
        ให้ติดต่อฝ่ายบัญชีเพื่อยกเลิก แล้วจึงบันทึกรายการขาย / ชำระเงินใหม่
    </div>

    <form id="saleForm" method="post" action="submit.php" enctype="multipart/form-data" novalidate>

        <section class="card">
            <h2>1. ประเภทการทำรายการ <span class="req">*</span></h2>
            <div class="type-cards">
                <label class="type-card">
                    <input type="radio" name="transaction_type" value="payment" checked>
                    <span class="tc-title">ชำระเงิน</span>
                    <span class="tc-desc">ตรวจสอบยอดขายงวดก่อน แล้วบันทึกยอดชำระเงิน</span>
                </label>
                <label class="type-card">
                    <input type="radio" name="transaction_type" value="deliver_collect">
                    <span class="tc-title">ส่งสินค้าหน้าร้าน และเก็บสินค้ากลับ</span>

                </label>
            </div>
        </section>

        <section class="card">
            <h2>2. ข้อมูลร้านค้า</h2>
            <div class="grid-2">
                <div class="field">
                    <label for="district">เขตการขาย / อำเภอ <span class="req">*</span></label>
                    <select name="district" id="district" required>
                        <option value="">-- เลือกเขตการขาย --</option>
                        <?php foreach ($districts as $d => $stores): ?>
                            <option value="<?php echo e($d); ?>"><?php echo e($d); ?></option>
                        <?php endforeach; ?>
                        <option value="__other__">อื่นๆ</option>
                    </select>
                    <input type="text" name="district_other" id="district_other" class="other-input hidden" placeholder="โปรดระบุชื่อเขตการขายใหม่">
                </div>
                <div class="field">
                    <label for="store">ร้านค้า <span class="req">*</span></label>
                    <select name="store" id="store" required disabled>
                        <option value="">-- เลือกอำเภอก่อน --</option>
                    </select>
                    <input type="text" name="store_other" id="store_other" class="other-input hidden" placeholder="โปรดระบุชื่อร้านค้า">
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="accounting_month">รอบบัญชี (งวดบัญชี) <span class="req">*</span></label>
                    <select name="accounting_month" id="accounting_month" required>
                        <option value="">-- เลือกรอบบัญชี --</option>
                        <?php foreach ($months as $m): ?>
                            <option value="<?php echo e($m); ?>"><?php echo e($m); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="record_date">วัน เดือน ปี <span class="req">*</span></label>
                    <input type="text" name="record_date" id="record_date" value="<?php echo $today; ?>" readonly>
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label>ยอดส่งสินค้างวดบัญชีก่อนหน้า (สำหรับตรวจสอบก่อนชำระ)</label>
                    <div id="prevSummary" class="prev-summary">-- เลือกอำเภอ / ร้านค้า / รอบบัญชี เพื่อดูยอดงวดก่อน --</div>
                </div>
            </div>
        </section>

        <section class="card" id="deliverSection" style="display:none">
            <h2>3. รายการสินค้า (ส่งสินค้าหน้าร้าน และเก็บสินค้ากลับ) <span class="req">*</span></h2>
            <p class="hint">หากสินค้าชนิดใดมีเฉพาะยอดวางขายหน้าร้าน ไม่มียอดเก็บกลับ ให้เว้นว่างไว้ (ข้าม) ได้</p>
            <div class="table-wrap">
                <table class="product-table">
                    <thead>
                        <tr>
                            <th>ลำดับ</th>
                            <th>ชนิดสินค้า <span class="req">*</span></th>
                            <th>จำนวนส่ง</th>
                            <th>ยอดส่ง (บาท)</th>
                            <th>จำนวนเก็บกลับ</th>
                            <th>ยอดเก็บกลับ (บาท)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="productRows"></tbody>
                </table>
            </div>
            <button type="button" id="addRow" class="btn btn-secondary">+ เพิ่มรายการสินค้า</button>
            <div class="row-total">
                รวมยอดส่ง: <strong id="sumDelivery">0.00</strong> บาท &nbsp;&nbsp;|&nbsp;&nbsp;
                รวมยอดเก็บกลับ: <strong id="sumCollect">0.00</strong> บาท
            </div>
        </section>

        <section class="card" id="paymentSection">
            <h2>3. บันทึกการชำระเงิน <span class="req">*</span></h2>
            <div class="grid-2">
                <div class="field">
                    <label for="payment_amount">ยอดชำระเงิน (บาท) <span class="req">*</span></label>
                    <input type="number" name="payment_amount" id="payment_amount" min="0" step="0.01" placeholder="0.00">
                </div>
                <div class="field">
                    <label>ช่องทางการชำระสินค้า <span class="req">*</span></label>
                    <div class="radio-group">
                        <label class="radio-item"><input type="radio" name="payment_channel" value="รับเงินสด" checked> รับเงินสด</label>
                        <label class="radio-item"><input type="radio" name="payment_channel" value="รับเงินโอน (แนบสลิป)"> รับเงินโอน (แนบสลิป)</label>
                        <label class="radio-item"><input type="radio" name="payment_channel" value="อื่นๆ"> อื่นๆ</label>
                    </div>
                    <input type="text" name="payment_channel_other" id="payment_channel_other" class="other-input hidden" placeholder="โปรดระบุช่องทางอื่นๆ">
                </div>
            </div>
            <div class="field" id="slipField" style="display:none">
                <label for="transfer_slip">แนบหลักฐานการโอนเงินชำระสินค้า <span class="req">*</span></label>
                <input type="file" name="transfer_slip" id="transfer_slip" accept="image/*,.pdf">
                <span class="hint">รองรับไฟล์รูปภาพหรือ PDF ขนาดไม่เกิน 5 MB</span>
            </div>
        </section>

        <section class="card">
            <h2>4. อื่นๆ / ข้อเสนอแนะ (ถ้ามี)</h2>
            <textarea name="comment" id="comment" rows="3" placeholder="โปรดระบุรายละเอียดเพิ่มเติม..."></textarea>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-big">ส่งแบบฟอร์ม</button>
            <button type="reset" class="btn btn-light">ล้างข้อมูล</button>
        </div>
    </form>
</main>

<footer class="footer">
    <div class="container">ระบบบันทึกการขายหน้าร้าน - ติดต่อฝ่ายบัญชีเพื่อยกเลิกรายการ</div>
</footer>

<script>
var STORES = <?php echo json_encode($districts, JSON_UNESCAPED_UNICODE); ?>;
var PRODUCTS = <?php echo json_encode($products, JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="assets/script.js"></script>

</body>
</html>
