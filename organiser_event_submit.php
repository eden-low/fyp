<?php
session_start();
require_once "db_connection.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'organiser') {
    header("Location: login.php");
    exit();
}

function back_with($key, $val, $page = 'organiser_register_event.php') {
    header('Location: ' . $page . '?' . $key . '=' . urlencode($val));
    exit();
}

$organiser_id     = $_SESSION['user_id'] ?? 0;
$event_name       = trim($_POST['event_name'] ?? '');
$chairperson      = trim($_POST['chairperson'] ?? '');
$vice_chairperson = trim($_POST['vice_chairperson'] ?? '');
$event_location   = trim($_POST['event_location'] ?? '');
$event_capacity   = isset($_POST['event_capacity']) && $_POST['event_capacity'] !== '' ? (int)$_POST['event_capacity'] : null;
$event_info       = trim($_POST['event_info'] ?? '');
$start_date       = $_POST['start_date'] ?? null;
$end_date         = $_POST['end_date'] ?? null;

$is_paid          = isset($_POST['is_paid']) ? (int)$_POST['is_paid'] : 0;
$ticket_price     = isset($_POST['ticket_price']) ? (float)$_POST['ticket_price'] : 0.00;

if ($event_name === '' || $chairperson === '' || $event_location === '' || $event_capacity < 1 || $event_info === '') {
    back_with('err', 'Please fill in required fields (name, chairperson, venue, capacity, info).');
}

$event_date = !empty($start_date) ? $start_date : null;

$uploadDir = __DIR__ . '/uploads/events/';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

function save_file($fileKey, $prefix, $allowedExts = ['jpg','jpeg','png','gif']) {
    global $uploadDir;
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) return null;
    
    $fileName = $_FILES[$fileKey]['name'];
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    if (!empty($allowedExts) && !in_array($ext, $allowedExts)) return null;

    $name = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $uploadDir . $name;
    
    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $dest)) {
        return 'uploads/events/' . $name; 
    }
    return null;
}

// 1. 存基础图片和文件
$logo_path = save_file('event_logo', 'logo');
$proposal_path = save_file('event_proposal', 'proposal', ['doc', 'docx', 'pdf']);
$sponsor_letter_path = save_file('sponsor_letter', 'sponsor', ['doc', 'docx', 'pdf']);

// 🌟 修改：不仅 Proposal 必填，Sponsor Letter 现在也是必填的！
if (empty($proposal_path)) {
    back_with('err', 'Please upload a valid Event Proposal file (Word or PDF).');
}
if (empty($sponsor_letter_path)) {
    back_with('err', 'Please upload a valid Sponsor Letter file (Word or PDF).');
}

// 🌟 2. 处理收费相关的收款码上传
$payment_qr_path = null;
if ($is_paid === 1) {
    $payment_qr_path = save_file('payment_qr', 'payment_qr', ['jpg', 'jpeg', 'png']);
    // 如果是收费活动，但没传收款码，退回报错！
    if (empty($payment_qr_path)) {
        back_with('err', 'Paid events require a valid TnG or Bank QR code image to be uploaded.');
    }
} else {
    // 免费活动强制清零
    $ticket_price = 0.00;
}

$status = 'pending';
$empty_val = "";

// 🌟 核心修改：现在有 19 个字段了！(加入了 payment_qr_path)
$sql = "INSERT INTO events 
    (organiser_id, event_name, chairperson, vice_chairperson, event_date, start_date, end_date, 
     event_location, event_capacity, is_paid, ticket_price, payment_qr_path, event_info, event_proposal_path, sponsor_letter_path,
     event_logo_path, event_qr_path, registration_link, status, created_at, updated_at) 
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, NOW(), NOW())";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    back_with('err', 'Prepare failed: ' . $conn->error);
}

// 参数类型绑定: i(1) s(7) i(2) d(1) s(8) = isssssssiids sssssss
$stmt->bind_param(
    "isssssssiidssssssss",
    $organiser_id,
    $event_name,
    $chairperson,
    $vice_chairperson,
    $event_date,
    $start_date,
    $end_date,
    $event_location,
    $event_capacity,
    $is_paid,
    $ticket_price,
    $payment_qr_path, // 新增的 QR Code 路径
    $event_info,
    $proposal_path,
    $sponsor_letter_path,
    $logo_path,
    $empty_val, 
    $empty_val, 
    $status
);

if ($stmt->execute()) {
    back_with('msg', 'Event submitted successfully. Waiting for Staff approval.', 'organiser_dashboard.php');
} else {
    back_with('err', $conn->error ?: 'Failed to submit event.');
}
?>