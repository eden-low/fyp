<?php
session_start();
require_once "db_connection.php";

// 告诉浏览器我们返回的是 JSON 数据
header('Content-Type: application/json');

// 简单的安全检查：必须是 POST 请求且已登录
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    
    $reg_id = isset($_POST['reg_id']) ? (int)$_POST['reg_id'] : 0;
    
    if ($reg_id > 0) {
        // 更新数据库，标记为已到场 (is_present = 1)
        $sql = "UPDATE event_registrations SET is_present = 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $reg_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid Registration ID']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
}
$conn->close();
?>