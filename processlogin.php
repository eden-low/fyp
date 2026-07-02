<?php
session_start();
require_once("db_connection.php"); 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // 1. 防呆检查
    if (empty($username) || empty($password)) {
        header("Location: login.php?err=" . urlencode("Please enter both username and password."));
        exit();
    }

    // 2. 查询数据库
    $sql = "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();

        // 3. 验证密码
        if (password_verify($password, $user['password'])) {
            
            // 4. 封号拦截系统
            if (isset($user['status']) && $user['status'] == 0) {
                header("Location: login.php?err=" . urlencode("Your account has been disabled. Please contact UTAR Staff."));
                exit();
            }

            // 5. 设置 Session
            session_regenerate_id(true); 
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // 🌟 6. 智能角色分流
            if ($user['role'] == 'staff') {
                header("Location: staff_dashboard.php");
            } elseif ($user['role'] == 'organiser') {
                header("Location: organiser_dashboard.php");
            } elseif ($user['role'] == 'participant') {
                
                // 🌟 核心侦测：检查他是不是被 Assign 的 Committee？
                $chk_com = $conn->prepare("SELECT id FROM event_committees WHERE user_id = ? LIMIT 1");
                $chk_com->bind_param("i", $user['id']);
                $chk_com->execute();
                
                if ($chk_com->get_result()->num_rows > 0) {
                    // 他是 Committee！带他去专属后台
                    header("Location: committee_dashboard.php");
                } else {
                    // 普通学生，去普通的 Participant 页面
                    header("Location: participant_dashboard.php");
                }
                $chk_com->close();

            } else {
                header("Location: index.php");
            }
            exit();

        } else {
            header("Location: login.php?err=" . urlencode("Invalid password."));
            exit();
        }
    } else {
        header("Location: login.php?err=" . urlencode("User not found."));
        exit();
    }
} else {
    header("Location: login.php");
    exit();
}
?>