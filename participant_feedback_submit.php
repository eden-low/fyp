<?php
session_start();
require_once "db_connection.php";

// 仅允许 participant 提交（若要允许未登录提交，可注释本段并改用访客逻辑）
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'participant') {
    header("Location: login.php");
    exit();
}

$participant_id = (int)($_SESSION['user_id'] ?? 0);

// 基本过滤
$event_id = (int)($_POST['event_id'] ?? 0);
$rating   = (int)($_POST['rating'] ?? 0);
$message  = trim($_POST['message'] ?? "");

// 服务器端校验
$errors = [];
if ($event_id <= 0) $errors[] = "Invalid event.";
if ($rating < 1 || $rating > 5) $errors[] = "Invalid rating.";
if ($message === "") $errors[] = "Message is required.";
if (mb_strlen($message) > 2000) $errors[] = "Message too long (max 2000 chars).";

// 确认活动存在且已批准
if (!$errors) {
    $stmt = $conn->prepare("SELECT id FROM events WHERE id=? AND status='approved' LIMIT 1");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res || $res->num_rows === 0) {
        $errors[] = "Event is not available.";
    }
    $stmt->close();
}

if ($errors) {
    // 简单回传错误（生产可改为 session flash 或更精细的错误展示）
    $msg = urlencode(implode(" ", $errors));
    header("Location: participant_dashboard.php?feedback=error&msg={$msg}");
    exit();
}

// 写入 feedback 表
$stmt = $conn->prepare("
    INSERT INTO event_feedback (event_id, participant_id, rating, message, created_at)
    VALUES (?, ?, ?, ?, NOW())
");
$stmt->bind_param("iiis", $event_id, $participant_id, $rating, $message);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    header("Location: participant_dashboard.php?feedback=ok");
    exit();
} else {
    header("Location: participant_dashboard.php?feedback=error&msg=" . urlencode("Failed to submit feedback."));
    exit();
}
