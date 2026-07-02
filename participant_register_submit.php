<?php
require_once "auth_guard.php";
require_role('participant');
require_once "db_connection.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: participant_dashboard.php");
    exit();
}

$participant_id = (int)$_SESSION['user_id'];
$event_id       = (int)($_POST['event_id'] ?? 0);

$full_name      = trim($_POST['full_name'] ?? '');
$gender         = trim($_POST['gender'] ?? '');
$student_id     = trim($_POST['student_id'] ?? '');
$contact_number = trim($_POST['contact_number'] ?? '');
$utar_email     = trim($_POST['utar_email'] ?? '');
$faculty        = trim($_POST['faculty'] ?? '');
$programme      = trim($_POST['programme'] ?? '');
$year_trimester = trim($_POST['year_trimester'] ?? '');

if (!$event_id || !$full_name || !$gender || !$student_id || !$contact_number || !$utar_email || !$faculty || !$programme || !$year_trimester) {
    header("Location: participant_register_form.php?event_id=$event_id&err=" . urlencode("All fields are required."));
    exit();
}

$check = $conn->prepare("SELECT id FROM event_registrations WHERE event_id = ? AND participant_id = ?");
$check->bind_param("ii", $event_id, $participant_id);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    $check->close();
    header("Location: participant_dashboard.php?feedback=error&msg=" . urlencode("You have already registered for this event."));
    exit();
}
$check->close();

// 🌟 核心升级：去查这个活动到底要不要给钱（防止黑客修改前端）
$ev_stmt = $conn->prepare("SELECT is_paid FROM events WHERE id = ?");
$ev_stmt->bind_param("i", $event_id);
$ev_stmt->execute();
$ev_data = $ev_stmt->get_result()->fetch_assoc();
$ev_stmt->close();

$is_paid = $ev_data['is_paid'] ?? 0;
$payment_receipt_path = null;
$payment_status = 'not_required'; // 默认是免费的

// 🌟 处理上传的转账记录 (如果是收费的)
if ($is_paid == 1) {
    if (!isset($_FILES['payment_receipt']) || $_FILES['payment_receipt']['error'] !== UPLOAD_ERR_OK) {
        header("Location: participant_register_form.php?event_id=$event_id&err=" . urlencode("Please upload your payment receipt."));
        exit();
    }

    $uploadDir = __DIR__ . '/uploads/receipts/';
    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

    $fileName = $_FILES['payment_receipt']['name'];
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    // 只允许图片或PDF
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'])) {
        header("Location: participant_register_form.php?event_id=$event_id&err=" . urlencode("Invalid file format. Only JPG, PNG, or PDF allowed."));
        exit();
    }

    $newName = 'receipt_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $uploadDir . $newName;

    if (move_uploaded_file($_FILES['payment_receipt']['tmp_name'], $dest)) {
        $payment_receipt_path = 'uploads/receipts/' . $newName;
        $payment_status = 'pending'; // 🌟 标记为 pending，等 Committee 审核
    } else {
        header("Location: participant_register_form.php?event_id=$event_id&err=" . urlencode("Failed to upload receipt."));
        exit();
    }
}

// ✅ 升级版 Insert 语句，加入了 payment_receipt_path 和 payment_status
$sql = "INSERT INTO event_registrations
        (event_id, participant_id, full_name, gender, student_id, contact_number, utar_email, faculty, programme, year_trimester, payment_receipt_path, payment_status, registered_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($sql);

// 参数类型: "iissssssssss" (2个INT, 10个STRING)
$stmt->bind_param(
    "iissssssssss", 
    $event_id, 
    $participant_id, 
    $full_name, 
    $gender, 
    $student_id, 
    $contact_number, 
    $utar_email, 
    $faculty, 
    $programme, 
    $year_trimester,
    $payment_receipt_path,
    $payment_status
);

if ($stmt->execute()) {
    header("Location: participant_dashboard.php?msg=" . urlencode("Registration successful! Your payment is pending verification."));
} else {
    header("Location: participant_register_form.php?event_id=$event_id&err=" . urlencode("Registration failed: " . $conn->error));
}
$stmt->close();
?>