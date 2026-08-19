<?php
session_start();
date_default_timezone_set('Asia/Bangkok');

define('CANCEL_PASSWORD', '1234');
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('UPLOAD_URL', 'uploads');
define('DATA_FILE', __DIR__ . '/data.json');
define('SETTINGS_FILE', __DIR__ . '/settings.json');
define('LOGO_DIR', __DIR__ . '/uploads/logo');
define('LOGO_URL', 'uploads/logo');
define('CUSTOM_DATA_FILE', __DIR__ . '/custom_data.json');
define('USERS_FILE', __DIR__ . '/users.json');

function load_custom_data() {
    if (!file_exists(CUSTOM_DATA_FILE)) {
        return array('districts' => array(), 'salespersons' => array());
    }
    $data = json_decode(file_get_contents(CUSTOM_DATA_FILE), true);
    if (!is_array($data)) {
        return array('districts' => array(), 'salespersons' => array());
    }
    if (!isset($data['districts']) || !is_array($data['districts'])) {
        $data['districts'] = array();
    }
    if (!isset($data['salespersons']) || !is_array($data['salespersons'])) {
        $data['salespersons'] = array();
    }
    return $data;
}

function save_custom_data($data) {
    if (!is_array($data)) {
        $data = array('districts' => array(), 'salespersons' => array());
    }
    if (!isset($data['districts']) || !is_array($data['districts'])) {
        $data['districts'] = array();
    }
    if (!isset($data['salespersons']) || !is_array($data['salespersons'])) {
        $data['salespersons'] = array();
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $tmp = CUSTOM_DATA_FILE . '.tmp';
    file_put_contents($tmp, $json, LOCK_EX);
    rename($tmp, CUSTOM_DATA_FILE);
}

function add_custom_district($district_name) {
    $cd = load_custom_data();
    $district_name = trim($district_name);
    if ($district_name === '' || isset($cd['districts'][$district_name])) return;
    $cd['districts'][$district_name] = array();
    save_custom_data($cd);
}

function add_custom_store($district_name, $store_name) {
    $cd = load_custom_data();
    $district_name = trim($district_name);
    $store_name = trim($store_name);
    if ($district_name === '' || $store_name === '') return;
    if (!isset($cd['districts'][$district_name])) {
        $cd['districts'][$district_name] = array();
    }
    if (!in_array($store_name, $cd['districts'][$district_name])) {
        $cd['districts'][$district_name][] = $store_name;
    }
    save_custom_data($cd);
}

function add_custom_salesperson($name) {
    $cd = load_custom_data();
    $name = trim($name);
    if ($name === '') return;
    if (!isset($cd['salespersons'])) {
        $cd['salespersons'] = array();
    }
    if (!in_array($name, $cd['salespersons'])) {
        $cd['salespersons'][] = $name;
    }
    save_custom_data($cd);
}

function add_custom_product($name) {
    global $products;
    $cd = load_custom_data();
    $name = trim($name);
    if ($name === '') return '';
    if (!isset($cd['products'])) {
        $cd['products'] = array();
    }
    $existing_names = array_merge($products, $cd['products']);
    $max_num = 0;
    foreach ($existing_names as $ep) {
        if (preg_match('/^\((\d+)\)/', $ep, $m)) {
            $n = (int)$m[1];
            if ($n > $max_num) $max_num = $n;
        }
    }
    $num = $max_num + 1;
    $full_name = '(' . $num . ') ' . $name;
    if (!in_array($full_name, $cd['products'])) {
        $cd['products'][] = $full_name;
        save_custom_data($cd);
    }
    if (!in_array($full_name, $products)) {
        $products[] = $full_name;
    }
    return $full_name;
}

function get_deleted_products() {
    $cd = load_custom_data();
    return $cd['deleted_products'] ?? array();
}

function add_deleted_product($name) {
    $cd = load_custom_data();
    if (!isset($cd['deleted_products'])) {
        $cd['deleted_products'] = array();
    }
    if (!in_array($name, $cd['deleted_products'])) {
        $cd['deleted_products'][] = $name;
        save_custom_data($cd);
    }
}

function remove_deleted_product($name) {
    $cd = load_custom_data();
    $idx = array_search($name, $cd['deleted_products'] ?? array());
    if ($idx !== false) {
        array_splice($cd['deleted_products'], $idx, 1);
        save_custom_data($cd);
    }
}

function load_settings() {
    if (!file_exists(SETTINGS_FILE)) {
        return array('logo' => null);
    }
    $data = json_decode(file_get_contents(SETTINGS_FILE), true);
    return is_array($data) ? $data : array('logo' => null);
}

function save_settings($settings) {
    if (!is_array($settings)) {
        $settings = array();
    }
    $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $tmp = SETTINGS_FILE . '.tmp';
    file_put_contents($tmp, $json, LOCK_EX);
    rename($tmp, SETTINGS_FILE);
}

function get_logo() {
    $s = load_settings();
    return (isset($s['logo']) && $s['logo'] !== '' && $s['logo'] !== null) ? $s['logo'] : null;
}

function data_path() {
    return DATA_FILE;
}

function load_records($filter_email = null) {
    if (!file_exists(data_path())) {
        return array();
    }
    $content = file_get_contents(data_path());
    $data = json_decode($content, true);
    if (!is_array($data) || !isset($data['records']) || !is_array($data['records'])) {
        return array();
    }
    if ($filter_email !== null) {
        $email_lower = strtolower($filter_email);
        $filtered = array();
        foreach ($data['records'] as $r) {
            $owner = strtolower($r['created_by'] ?? '');
            if ($owner === $email_lower || $owner === '') {
                $filtered[] = $r;
            }
        }
        return $filtered;
    }
    return $data['records'];
}

function save_records($records) {
    if (!is_array($records)) {
        $records = array();
    }
    $json = json_encode(array('records' => $records), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $tmp = data_path() . '.tmp';
    file_put_contents($tmp, $json, LOCK_EX);
    rename($tmp, data_path());
}

function next_id($records) {
    $max = 0;
    foreach ($records as $r) {
        if ((int)($r['id'] ?? 0) > $max) {
            $max = (int)$r['id'];
        }
    }
    return $max + 1;
}

$transaction_types = array(
    'deliver_collect' => 'ส่งสินค้าหน้าร้าน และเก็บสินค้ากลับ',
    'payment'         => 'ชำระเงิน',
);

$months = array(
    'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
    'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม',
);

$products = array(
    '(1) ดุกร้า ใหญ่',
    '(2) ดุกร้า เล็ก',
    '(3) ปลาส้ม',
    '(4) ข้าวคั่ว',
    '(5) ทรงเครื่อง กป',
    '(6) ทรงเครื่อง ถุง',
    '(7) น้ำพริกดุกร้า ใหญ่',
    '(8) น้ำพริกปลาส้มใหญ่',
    '(9) น้ำพริกดุกร้าเล็ก',
    '(10) น้ำพริกปลาส้มเล็ก',
);

$payment_channels = array('รับเงินสด', 'รับเงินโอน (แนบสลิป)', 'อื่นๆ');

$salespersons = array();

$districts = array(
    'พระแสง' => array(
        'ร้านใบเตย', 'ร้านจินตนา', 'ร้านป้านวย', 'ร้านพี่บ่าวยูนิค', 'ร้านพี่กุ้ง',
        'ร้านพี่เล็ก', 'ร้านป้าปุ๊ก', 'ร้านดาวพาณิชย์', 'ร้านพี่ดำ', 'ร้านพี่นก',
        'ร้านน้องอาย', 'ร้านน้องแอน', 'ร้านพี่ทอง', 'ร้านน้องมุก', 'ร้านศักดิ์ชัย',
        'ร้านลุงบัติ', 'ร้านพี่กระแส',
    ),
    'เคียนซา' => array(
        'ร้านถาวรการค้า', 'ร้านพี่ทิพย์', 'ร้านใบเตย-ต้นน้ำ', 'ร้านน้องทราย', 'ร้านขวัญข้าว',
        'ร้านพี่สาว', 'ร้านน้องจรร', 'ร้านน้องบุตร', 'ร้านพี่ทราย', 'ร้านเคียนพิง',
        'ร้านน้องแตง', 'ร้านป้าเขียว', 'ร้านพี่อ้อย', 'ร้านน้องบ่าว', 'ร้านน้องกี้',
        'ร้านป้าเอียด', 'ปั๊มลุงไข่ฤกษ์ดี', 'ร้านปูนปั้น',
    ),
    'ชัยบุรี' => array(
        'ร้านพี่กระแส', 'ร้านน้องอั๋น', 'ร้านประสิทธิ์', 'ร้านเพชรรุ่งเรือง', 'ร้านชำนาญ',
        'ร้านบางตา', 'ร้านน้องมุกน้องมาย', 'ร้านพี่เล็ก', 'ร้านพี่เขียว', 'ร้านน้องพัฒน์',
        'ร้านน้องทรายการค้า', 'ร้านน้องเลิศ', 'ร้านพี่หลุย', 'ร้านพี่จิตร', 'ร้านพี่ก้อย',
        'ร้านนิวตั้น/ธนกฤต', 'ร้านน้องดาว', 'ร้านเจริญภัทรพาณิชย์', 'ร้านพี่หลา', 'ร้านสุนิศา',
    ),
    'บ้านนาสาร' => array(
        'ร้านน้องแป้ง', 'ร้านพี่รินทร์', 'ร้านป้าคุ้ม', 'ร้านพี่ประเสริฐ', 'ร้านพี่กุ้ง',
        'ร้านน้องนิว', 'ร้านน้องนำ', 'ร้านพี่มล', 'ร้านหนูวัง', 'ร้านควนศรีซุปเปอร์',
        'ร้านกัญญารัตน์', 'ร้านเบญจา', 'ร้านพี่เขียว', 'ร้านป้าเอียด', 'ร้านป้าเล็ก',
    ),
    'วิภาวดี' => array(
        'ร้านพี่ฟองคำ', 'ร้านพี่ติ่ว', 'ร้านน้องกวาง', 'ร้านเจ๊เล็ก', 'ร้านพี่เพ็ญ',
        'ร้านพี่วรรณ', 'ร้านพี่นุช', 'ร้านป้าสุนัน', 'ร้านน้องแต', 'ร้านพี่ศักดิ์',
        'ร้านป้าเจือ', 'ร้านพี่เมย์', 'ร้านกรรนิกาการค้า',
    ),
    'ท่าชนะ' => array(
        'ร้านป้าสาคร', 'ร้านลุงเอ็น', 'ร้านพี่สาว', 'ร้านเชาวณีย์', 'ร้านพี่ยา',
        'ร้านน้องผา', 'ร้านน้องอ้อ', 'ร้านวาสนา1', 'ร้านน้องแบงค์', 'ร้านอ่าวไทย',
        'ร้านบ้านเกียรติยศ', 'ร้านวาสนา2', 'ร้านสำรวย', 'ร้านป้าณีย์', 'ร้านพี่ก้อย',
        'ร้านโกสิทธิ์', 'ร้านน้องเติ้ล',
    ),
    'คีรีรัฐนิคม' => array(
        'ร้านป้าอู๊ด', 'ร้านพี่เล็ก', 'ร้านพี่ติ่ง', 'ร้านพี่สาวของชำ', 'ร้านมิตซู',
        'ร้านโกแกะ', 'ร้านพี่ทิพย์การค้า', 'ร้านน้องแม็ค', 'ร้านกรรนิกา', 'ร้านน้องแบม',
        'ร้านพี่นิ', 'ร้านพี่อ้อ', 'ร้านป้าทรัพย์', 'ร้านป้ามุ้ย', 'ร้านพี่จิ้งของชำ',
        'ร้านพี่สมหมาย', 'ร้านพี่กั้ง',
    ),
    'ไชยา' => array(
        'ร้านแม่วันดี', 'ร้านเชิงชางฟู่', 'ร้านเจริญทรัพย์', 'ร้านเพิ่มทรัพย์', 'ร้านพี่โสภา',
        'ร้านป้าดา-น้องกร', 'ร้านน้องมล', 'ร้านตารอง', 'ร้านป้าเหมีย', 'ร้านกิ้มเจริญพาณิชย์',
        'ร้านศรีไพศาลการค้า', 'ร้านพี่ทิพย์การค้า', 'ร้านไกรสิทธิ์', 'ร้านพี่เล็ก', 'ร้านน้องเมย์',
        'ร้านป้าภา', 'ร้านป้าแดง', 'ร้านพี่แอน', 'ร้านป้าเขียว', 'ร้านป้ายา',
    ),
    'กาญจนดิษฐ์1' => array(
        'ร้านพี่พิษ', 'ร้านจันทรา', 'ร้านพรพระบาท', 'ร้านน้องนิด', 'ร้านน้องเต็ม',
        'ร้านน้องปิ๋ว', 'ร้านน้องบัส', 'ร้านลุงดำ-ป้าทา', 'ร้านวันดี', 'ร้านน้องสาว',
        'ร้านน้องจอย', 'ร้านพี่นกมินิมาร์ท', 'ร้านน้องแอ๊ป', 'ร้านป้าคร', 'ร้านนาคปลา',
        'ร้านพี่รี', 'ร้านป้าหญิง', 'ร้านลุงระ',
    ),
    'กาญจนดิษฐ์2' => array(
        'ร้านพี่อวย', 'ร้านพี่สาวนุ้ย', 'ร้านออมสินซุปเปอร์', 'ร้านใสในมินิมาร์ท', 'ร้านน้องจอย',
        'ร้านป้าพิษ', 'ร้านป้าแฉ', 'ร้านน้องมัส', 'ร้านต้นไทร', 'ร้านน้องแมน',
        'ร้านน้องเป็นปลื้ม', 'ร้านน้องพอใจ', 'ร้านโกต๋อง', 'ร้านผู้ใหญ่สมมาตร',
    ),
    'พนม1' => array(
        'ร้านสังข์เพชร', 'ร้านออมทอง', 'ร้านน้องวิทย์', 'ร้านน้องปุ้ม', 'ร้านไพศาล',
        'ร้านน้องจ๊า', 'ร้านน้องจิ๊ว', 'ร้านพี่อุไร', 'ร้านพี่เพ็ญเขาเขียว', 'ร้านพี่แอน',
        'ร้านพี่ปุ๋ม', 'ร้านน้องแหม่ม', 'ร้านจิตต์พัฒน์', 'ร้านชาติสยามพาณิชย์', 'ร้านตู้กับข้าวยางหอย',
        'ร้านพี่ออย-พี่ใจ', 'ร้านมณีพร',
    ),
    'พนม2' => array(
        'ร้านพี่ยา', 'ร้านพี่แดง', 'ร้านน้องอร', 'ร้านพี่พร(89)', 'ร้านเขาสกมินิมาร์ท',
        'ร้านอรุณรัตน์', 'ร้านป้ามวล', 'ร้านพี่แอ๋ว', 'ร้านH&Pพักยายผิน', 'ร้านป้าหมุน',
        'ร้านน้องบี', 'ร้านพี่สุรินทร์', 'ร้านน้องจิ๋ม', 'ร้านกรุณา', 'ร้านน้องใหม่',
        'ร้านน้องมะนาว', 'ร้านป้าพร',
    ),
    'พุนพิน' => array(
        'ร้านวิสิทธิ์', 'ร้านน้องนิว', 'ร้านน้องแอร์กะทิสด', 'ร้านน้องแตง', 'ร้านนนทชิต',
        'ร้านพี่เล็ก', 'ร้านพี่ราตรี', 'ร้านแม่บุญเรือน', 'ร้านผู้ใหญ่สันต์', 'ร้านบ้านแสงแก้ว',
        'ร้านพี่ปู', 'ร้านป้าหนุ่ย(ศรีวิชัย)', 'ร้านบางโพ', 'ร้านป้าเพียร', 'ร้านแยกคลองไทร',
        'ร้านป้าหนุ่ย(ท่าฉาง)', 'ร้านท่าฉางมินิมาร์ท', 'ร้านจานิต', 'ร้านพี่สมพงษ์', 'ร้านพี่สาว',
    ),
    'ร้านขายของฝากทุ่งสง' => array(
        'ปตท.บ้านนาเดิม', 'ร้านพี่น้อง', 'ร้านน้องปู', 'ร้านศิริลักษณ์', 'ร้านครูนัท-ครูแนน',
        'เซเว่นบ้านนาเดิม', 'ร้านของฝากธนาสิทธิ์', 'ร้านขายฝากปักใต้', 'ร้านของฝากวังกุ้ง(ทุ่งสง)',
        'ร้านติดไม้ติดมือ (ปั๊มผาทอง)',
    ),
    'ร้านขายของฝากชุมพร' => array(
        'ครัวไชยา', 'ร้านน้ำฝน ปตท.จิงโจ้', 'ร้านหนึ่งแก้ว', 'สวนนายดำ', 'สถานีของฝากฉวี',
        'ร้านแม่ฟ้าภิญโย', 'ร้านของฝากปั๊ม ปตท.', 'ร้านของฝากป๊อกๆ', 'คุณสาหร่าย', 'เกษมสุข', 'คุณต้น',
    ),
    'ร้านขายของฝากสุราษฎร์ธานี' => array(
        'ร้านคุณกุ๊ก ดิโอวาเล่ย์', 'สโมสร บริษัท นทีชัย จำกัด', 'สุดา OTOP 1', 'สุดา OTOP 2', 'สุดา OTOP 3',
        'ร้านพี่จุ๋ม ปตท.กองบิน7', 'ร้านแม่จิตร', 'วังกุ้ง', 'ครัวไม้แกน', 'ร้านพี่ทุม',
        'สนง.ขาย สุรีรัตน์', 'กนกวรรณฟาร์ม', 'ราชินีไข่เค็ม (ดำรงศักดิ์)', 'ราชินีไข่เค็ม (ฟาง)', 'จั๊ว ปตท.ช้าง',
        'อรวรรณ ปตท.ช้าง', 'ราชินีไข่เค็ม (ปตท.ช้าง)', 'สุรีรัตน์ (พี่เอ๋) ปตท.ช้าง', 'แม่กิมเจี๊ย', 'ฟาร์มแสงเดช',
    ),
);

$custom = load_custom_data();
if (!empty($custom['districts'])) {
    foreach ($custom['districts'] as $cd_name => $cd_stores) {
        if (isset($districts[$cd_name])) {
            foreach ($cd_stores as $cs) {
                if (!in_array($cs, $districts[$cd_name])) {
                    $districts[$cd_name][] = $cs;
                }
            }
        } else {
            $districts[$cd_name] = $cd_stores;
        }
    }
}
if (!empty($custom['salespersons'])) {
    foreach ($custom['salespersons'] as $cs_name) {
        if (!in_array($cs_name, $salespersons)) {
            $salespersons[] = $cs_name;
        }
    }
}
if (!empty($custom['products'])) {
    foreach ($custom['products'] as $cp_name) {
        if (!in_array($cp_name, $products)) {
            $products[] = $cp_name;
        }
    }
}
$deleted = get_deleted_products();
if (!empty($deleted)) {
    $products = array_values(array_filter($products, function ($p) use ($deleted) {
        return !in_array($p, $deleted);
    }));
}

function month_index($month_name) {
    global $months;
    foreach ($months as $i => $m) {
        if ($m === $month_name) return $i;
    }
    return -1;
}

function previous_month($month_name) {
    global $months;
    $i = month_index($month_name);
    if ($i < 0) return $month_name;
    return $months[($i - 1 + 12) % 12];
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function money($num) {
    return number_format((float)$num, 2);
}

function handle_upload($file) {
    $allowed_ext = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf');
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_ext)) return false;
    if ((int)$file['size'] > 5 * 1024 * 1024) return false;
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
    $name = 'slip_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return false;
    return UPLOAD_URL . '/' . $name;
}

function load_users() {
    if (!file_exists(USERS_FILE)) {
        return array();
    }
    $data = json_decode(file_get_contents(USERS_FILE), true);
    if (!is_array($data) || !isset($data['users']) || !is_array($data['users'])) {
        return array();
    }
    return $data['users'];
}

function save_users($users) {
    $json = json_encode(array('users' => $users), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $tmp = USERS_FILE . '.tmp';
    file_put_contents($tmp, $json, LOCK_EX);
    rename($tmp, USERS_FILE);
}

function create_user($email, $password, $name = '') {
    $users = load_users();
    $email = strtolower(trim($email));
    foreach ($users as $u) {
        if ($u['email'] === $email) return false;
    }
    $users[] = array(
        'id' => count($users) > 0 ? max(array_column($users, 'id')) + 1 : 1,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'name' => $name !== '' ? $name : $email,
        'created_at' => date('Y-m-d H:i:s'),
    );
    save_users($users);
    return true;
}

function authenticate_user($email, $password) {
    $users = load_users();
    $email = strtolower(trim($email));
    foreach ($users as $u) {
        if ($u['email'] === $email && password_verify($password, $u['password_hash'])) {
            return $u;
        }
    }
    return null;
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function current_user() {
    if (!is_logged_in()) return null;
    $users = load_users();
    foreach ($users as $u) {
        if ($u['id'] == $_SESSION['user_id']) return $u;
    }
    return null;
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

if (!defined('AUTH_SKIP') && !is_logged_in()) {
    header('Location: login.php');
    exit;
}
