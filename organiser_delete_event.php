<?php
require_once "auth_guard.php";
require_role('organiser');
require_once "db_connection.php";

$organiser_id = (int)($_SESSION['user_id'] ?? 0);
$event_id     = (int)($_GET['id'] ?? 0);

if ($event_id <= 0) {
    header("Location: organiser_dashboard.php?err=Invalid event ID");
    exit();
}

// 只允许删除自己的活动
$stmt = $conn->prepare("DELETE FROM events WHERE id=? AND organiser_id=?");
$stmt->bind_param("ii", $event_id, $organiser_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    header("Location: organiser_dashboard.php?msg=Event deleted");
} else {
    header("Location: organiser_dashboard.php?err=Event not found or no permission");
}
exit();
