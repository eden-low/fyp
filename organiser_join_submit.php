<?php
session_start();
require_once "auth_guard.php";
require_role('organiser'); // 🌟 门禁：只允许 Organiser 提交
require_once "db_connection.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $event_id = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;
    $organiser_id = (int)$_SESSION['user_id'];
    
    // 获取表单的所有字段
    $full_name      = trim($_POST['full_name'] ?? '');
    $utar_email     = trim($_POST['utar_email'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $student_id     = trim($_POST['student_id'] ?? '');
    $gender         = trim($_POST['gender'] ?? '');
    $faculty        = trim($_POST['faculty'] ?? '');
    $year_trimester = trim($_POST['year_trimester'] ?? '');
    $programme      = trim($_POST['programme'] ?? '');

    // 基础防呆
    if ($event_id <= 0 || empty($full_name) || empty($contact_number) || empty($student_id)) {
        header("Location: organiser_dashboard.php?err=" . urlencode("Please fill in all required fields."));
        exit();
    }

    // 再次检查是否重复报名
    $check_sql = "SELECT id FROM event_registrations WHERE event_id = ? AND participant_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $event_id, $organiser_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        header("Location: organiser_dashboard.php?err=" . urlencode("You have already registered for this event."));
        exit();
    }
    $stmt->close();

    // 🌟 核心修复点：去掉了 registration_date，完全匹配你原有的数据库表结构！
    $insert_sql = "INSERT INTO event_registrations 
                   (event_id, participant_id, full_name, utar_email, contact_number, student_id, gender, faculty, year_trimester, programme) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                   
    $stmt = $conn->prepare($insert_sql);
    
    // 绑定参数: 2个 integer (ii), 8个 string (ssssssss)
    $stmt->bind_param("iissssssss", 
        $event_id, 
        $organiser_id, 
        $full_name, 
        $utar_email, 
        $contact_number, 
        $student_id, 
        $gender, 
        $faculty, 
        $year_trimester, 
        $programme
    );
    
    if ($stmt->execute()) {
        // 报名成功！带着绿色横幅跳回 Organiser Dashboard
        header("Location: organiser_dashboard.php?msg=" . urlencode("🎉 Successfully registered for the event!"));
    } else {
        header("Location: organiser_dashboard.php?err=" . urlencode("Database error. Please try again."));
    }
    $stmt->close();
} else {
    header("Location: organiser_dashboard.php");
}
$conn->close();
?>