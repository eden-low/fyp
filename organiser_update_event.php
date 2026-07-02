<?php
require_once "auth_guard.php";
require_role('organiser');
require_once "db_connection.php";

function back_with($key, $val, $page) {
    header('Location: ' . $page . (str_contains($page,'?') ? '&' : '?') . $key . '=' . urlencode($val));
    exit();
}

$organiser_id = (int)($_SESSION['user_id'] ?? 0);
$event_id     = (int)($_POST['id'] ?? 0);

// 先取原始记录与权限检查
$stmt = $conn->prepare("SELECT * FROM events WHERE id=? AND organiser_id=?");
$stmt->bind_param("ii", $event_id, $organiser_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    back_with('err', "Event not found or no permission.", "organiser_dashboard.php");
}

// （可调整）默认：不允许编辑已批准的活动
if (strtolower($event['status']) === 'approved') {
    back_with('err', "Approved events cannot be edited.", "organiser_edit_event.php?id=".$event_id);
}

// 接收所有字段
$event_name       = trim($_POST['event_name'] ?? '');
$chairperson      = trim($_POST['chairperson'] ?? '');
$vice_chairperson = trim($_POST['vice_chairperson'] ?? '');
$event_location   = trim($_POST['event_location'] ?? '');
$event_capacity   = isset($_POST['event_capacity']) && $_POST['event_capacity'] !== '' ? (int)$_POST['event_capacity'] : null;
$event_info       = trim($_POST['event_info'] ?? '');
$start_date_raw   = $_POST['start_date'] ?? null;
$end_date_raw     = $_POST['end_date'] ?? null;

// 把空字符串当作 NULL
$start_date = ($start_date_raw === '' ? null : $start_date_raw);
$end_date   = ($end_date_raw === ''   ? null : $end_date_raw);

// 处理 Sessions
$sd = $_POST['session_date']  ?? [];
$ss = $_POST['session_start'] ?? [];
$se = $_POST['session_end']   ?? [];
$sessions = [];
if (is_array($sd) && is_array($ss) && is_array($se)) {
    for ($i=0; $i<count($sd); $i++){
        $d = trim($sd[$i] ?? '');
        $s = trim($ss[$i] ?? '');
        $e = trim($se[$i] ?? '');
        if ($d !== '' && $s !== '' && $e !== '') {
            $sessions[] = ['date'=>$d, 'start'=>$s, 'end'=>$e];
        }
    }
}

// 如果编辑表单没传 sessions，就沿用原值
if (empty($sessions) && !empty($event['event_sessions'])) {
    $sessions = json_decode($event['event_sessions'], true) ?: [];
}
$sessions_json = $sessions ? json_encode($sessions, JSON_UNESCAPED_UNICODE) : null;

// event_date 策略：优先 start_date；否则取 sessions[0].date
if (!empty($start_date)) {
    $event_date = $start_date;
} elseif (!empty($sessions)) {
    $event_date = $sessions[0]['date'] ?? null;
} else {
    $event_date = (!empty($event['event_date']) && $event['event_date'] !== '0000-00-00') ? $event['event_date'] : null;
}

// 必填校验
if ($event_name === '' || $chairperson === '' || $event_location === '' || $event_capacity < 1) {
    back_with('err', 'Please fill in required fields (name, chairperson, venue, capacity).', "organiser_edit_event.php?id=".$event_id);
}

// 处理文件上传
$uploadDir = __DIR__.'/uploads/events/';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

function saveUpload($field, $prefix){
    global $uploadDir;
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    $ext  = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    
    // 区分文档与图片
    $allowedDocs = ['doc', 'docx', 'pdf'];
    $allowedImgs = ['jpg', 'jpeg', 'png', 'gif'];
    $isDoc = in_array($prefix, ['proposal', 'sponsor']);
    $allowed = $isDoc ? $allowedDocs : $allowedImgs;

    if (!in_array($ext, $allowed)) return null;

    $name = $prefix.'_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
    $dest = $uploadDir.$name;
    if (move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) {
        return 'uploads/events/'.$name; // 相对路径
    }
    return null;
}

$new_logo_path     = saveUpload('event_logo', 'logo');
$new_photo_path    = saveUpload('event_photo', 'photo');
$new_proposal_path = saveUpload('event_proposal', 'proposal');
$new_sponsor_path  = saveUpload('sponsor_letter', 'sponsor');

// 目标值：如果没有新传，就保留原值
$final_logo_path     = $new_logo_path     ?: $event['event_logo_path'];
$final_photo_path    = $new_photo_path    ?: $event['event_photo_path'];
$final_proposal_path = $new_proposal_path ?: $event['event_proposal_path'];
$final_sponsor_path  = $new_sponsor_path  ?: $event['event_sponsor_path'];

// 我们将这两个旧字段手动设为空字符串，清理数据库
$empty_val = "";

// ✅ SQL UPDATE: 包含 16 个待更新字段
$sql = "UPDATE events SET
            event_name=?,
            chairperson=?,
            vice_chairperson=?,
            event_date=?,
            start_date=?,
            end_date=?,
            event_location=?,
            event_capacity=?,
            event_info=?,
            event_sessions=?,
            event_proposal_path=?,
            sponsor_letter_path=?,
            event_logo_path=?,
            event_photo_path=?,
            event_qr_path=?,
            registration_link=?,
            updated_at=NOW()
        WHERE id=? AND organiser_id=?";

$stmt = $conn->prepare($sql);

// ✅ 参数类型：7个s + 1个i + 8个s + 2个i = 18 个参数 (sssssssissssssssii)
$stmt->bind_param(
    "sssssssissssssssii",
    $event_name,
    $chairperson,
    $vice_chairperson,
    $event_date,
    $start_date,
    $end_date,
    $event_location,
    $event_capacity,
    $event_info,
    $sessions_json,
    $final_proposal_path,
    $final_sponsor_path,
    $final_logo_path,
    $final_photo_path,
    $empty_val, // 强制清空 event_qr_path
    $empty_val, // 强制清空 registration_link
    $event_id,
    $organiser_id
);

if ($stmt->execute()) {
    header("Location: organiser_dashboard.php?msg=Event updated successfully");
    exit();
} else {
    back_with('err', $stmt->error ?: 'Failed to update event.', "organiser_edit_event.php?id=".$event_id);
}