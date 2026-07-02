<?php
session_start();
require_once "db_connection.php";

// 辅助函数：判断字符串结尾 (兼容低版本 PHP)
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        $length = strlen($needle);
        if (!$length) return true;
        return substr($haystack, -$length) === $needle;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name        = trim($_POST['full_name'] ?? '');
    $username         = trim($_POST['username'] ?? '');
    $utar_id          = trim($_POST['utar_id'] ?? ''); 
    $email            = trim($_POST['email'] ?? '');
    $contact_number   = trim($_POST['contact_number'] ?? ''); 
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // 1. 基础防呆：检查是否有漏填
    if (!$full_name || !$username || !$utar_id || !$email || !$contact_number || !$password || !$confirm_password) {
        header("Location: register.php?err=" . urlencode("All fields are required."));
        exit();
    }

    // 2. 密码一致性检查
    if ($password !== $confirm_password) {
        header("Location: register.php?err=" . urlencode("Passwords do not match!"));
        exit();
    }

    // 3. 智能身份识别
    $role = 'participant'; 
    if (str_ends_with(strtolower($email), '@utar.edu.my')) {
        $role = 'staff';   
    }

    // 4. 检查 Username 和 ID 是否已经被注册过了
    $check_sql = "SELECT id FROM users WHERE username = ? OR utar_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ss", $username, $utar_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        header("Location: register.php?err=" . urlencode("Username or UTAR ID / IC is already registered!"));
        exit();
    }
    $stmt->close();

    // 🌟 新增：5. 处理头像上传逻辑 🌟
    $profile_photo_path = null; // 默认没有头像
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'images/profiles/';
        
        // 如果文件夹不存在，自动创建它
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_tmp = $_FILES['profile_pic']['tmp_name'];
        $file_name = $_FILES['profile_pic']['name'];
        $file_size = $_FILES['profile_pic']['size'];
        
        // 限制只允许图片格式
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($file_ext, $allowed_exts)) {
            if ($file_size < 5000000) { // 限制 5MB 以下
                // 生成唯一文件名，防止覆盖
                $new_file_name = uniqid('user_') . '.' . $file_ext;
                $dest_path = $upload_dir . $new_file_name;
                
                // 移动文件到目标文件夹
                if (move_uploaded_file($file_tmp, $dest_path)) {
                    $profile_photo_path = $dest_path; // 保存进数据库的路径
                }
            } else {
                header("Location: register.php?err=" . urlencode("Profile picture is too large. Max 5MB."));
                exit();
            }
        } else {
            header("Location: register.php?err=" . urlencode("Invalid file format. Only JPG, PNG, WEBP allowed."));
            exit();
        }
    }

    // 6. 密码加密并写入数据库 (将 profile_photo_path 加入 INSERT 语句)
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $insert_sql = "INSERT INTO users (full_name, username, utar_id, email, contact_number, password, role, status, profile_photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, '1', ?)";
    $stmt = $conn->prepare($insert_sql);
    
    // 注意：bind_param 变成了 ssssssss (8个s)，并且最后多绑了一个 $profile_photo_path
    $stmt->bind_param("ssssssss", $full_name, $username, $utar_id, $email, $contact_number, $hashed_password, $role, $profile_photo_path);
    
    if ($stmt->execute()) {
        header("Location: register.php?msg=" . urlencode("Account created successfully! You can login now."));
    } else {
        header("Location: register.php?err=" . urlencode("System error. Please try again."));
    }
    
    $stmt->close();
    $conn->close();
} else {
    header("Location: register.php");
    exit();
}
?>