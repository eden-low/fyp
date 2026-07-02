<?php
session_start();
require_once "db_connection.php";

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $venue = trim($_POST['venue'] ?? '');
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');

    if (empty($venue) || empty($start_date) || empty($end_date)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in Venue, Start Date, and End Date to check.']);
        exit;
    }

    // 🌟 核心升级：查找撞期的活动，优先把 'approved' 排在前面！
    $sql = "SELECT event_name, status FROM events 
            WHERE LOWER(TRIM(event_location)) = LOWER(TRIM(?))
            AND status IN ('approved', 'pending') 
            AND start_date <= ? 
            AND end_date >= ?
            ORDER BY FIELD(status, 'approved', 'pending') ASC 
            LIMIT 1";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $venue, $end_date, $start_date);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        if ($row['status'] === 'approved') {
            // 🔴 红灯：已经被老师批准了，彻底死心吧
            echo json_encode([
                'status' => 'locked', 
                'message' => "🚫 Locked! Venue is officially booked by '{$row['event_name']}'. Please change your dates."
            ]);
        } else {
            // 🟠 橙灯：有人申请了，但老师还没批！你可以竞争！
            echo json_encode([
                'status' => 'warning', 
                'message' => "⚡ Warning: '{$row['event_name']}' requested this venue (Pending). You can still apply and compete for Staff approval!"
            ]);
        }
    } else {
        // 🟢 绿灯：完全没人用
        echo json_encode([
            'status' => 'clear',
            'message' => "✅ Awesome! The venue is completely free on these dates."
        ]);
    }
    $stmt->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
}
$conn->close();
?>