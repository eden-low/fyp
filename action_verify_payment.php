<?php
session_start();
require_once "db_connection.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reg_id = (int)($_POST['reg_id'] ?? 0);
    $action = $_POST['action'] ?? ''; // 'verify' 或 'reject'

    if ($reg_id <= 0 || !in_array($action, ['verify', 'reject'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters.']);
        exit();
    }

    $new_status = ($action === 'verify') ? 'verified' : 'rejected';

    $sql = "UPDATE event_registrations SET payment_status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $new_status, $reg_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'new_status' => $new_status]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error.']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
$conn->close();
?>