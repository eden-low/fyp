<?php
require_once "auth_guard.php";
// 🌟 只需要登录就能进，不需要特定角色
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once "db_connection.php";

$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'participant';
$username = $_SESSION['username'] ?? 'User';

// 智能探测退路：根据身份返回不同的 Dashboard
$back_url = "participant_dashboard.php"; 
if ($role === 'staff') $back_url = "staff_dashboard.php";
if ($role === 'organiser') $back_url = "organiser_dashboard.php";

$msg = '';
$err = '';

// 🌟 核心：处理修改密码的请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_pw = $_POST['current_password'] ?? '';
    $new_pw = $_POST['new_password'] ?? '';
    $confirm_pw = $_POST['confirm_password'] ?? '';

    if (!$current_pw || !$new_pw || !$confirm_pw) {
        $err = "All fields are required.";
    } elseif ($new_pw !== $confirm_pw) {
        $err = "New password and confirm password do not match!";
    } elseif (strlen($new_pw) < 6) {
        $err = "New password must be at least 6 characters long.";
    } else {
        // 去数据库查现在的密码对不对
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // 核对旧密码
            if (password_verify($current_pw, $row['password'])) {
                // 旧密码正确，开始加密新密码并更新
                $new_hashed = password_hash($new_pw, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_hashed, $user_id);
                
                if ($update_stmt->execute()) {
                    $msg = "Success! Your password has been updated.";
                } else {
                    $err = "Database error. Failed to update password.";
                }
                $update_stmt->close();
            } else {
                $err = "Incorrect current password.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="Mstyle.css">
</head>
<body class="page-dashboard ep-app-bg">

    <header class="ep-navbar" role="banner">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="<?= $back_url ?>">
                <span class="ep-brand-dot" aria-hidden="true"></span> UTAR EPMS
            </a>
            <nav class="ep-nav-links">
                <a class="ep-link" href="<?= $back_url ?>">&laquo; Back to Dashboard</a>
                <a class="ep-link ep-link-danger" href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main class="ep-main" role="main" style="display: flex; justify-content: center; align-items: center; min-height: 80vh;">
        
        <div class="ep-card" style="width: 100%; max-width: 450px; padding: 40px; border-radius: 16px;">
            <div style="text-align: center; margin-bottom: 30px;">
                <div style="font-size: 3rem; margin-bottom: 10px;">👤</div>
                <h2 style="color: #1e3a8a; margin: 0;">My Profile</h2>
                <p style="color: #64748b; margin-top: 5px;">Manage your account security</p>
            </div>

            <?php if ($msg): ?>
                <div class="ep-alert ep-alert-success mb-3 text-center" style="justify-content: center;">✅ <?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="ep-alert ep-alert-danger mb-3 text-center" style="justify-content: center;">⚠️ <?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <form action="user_profile.php" method="POST" style="display: flex; flex-direction: column; gap: 16px;">
                
                <div>
                    <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 6px;">Username</label>
                    <input type="text" value="<?= htmlspecialchars($username) ?>" disabled style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: rgba(241, 245, 249, 0.5); color: #94a3b8; cursor: not-allowed; outline: none;">
                    <small style="color: #94a3b8; display: block; margin-top: 4px;">Username cannot be changed.</small>
                </div>

                <hr style="border: none; border-top: 1px solid rgba(0,0,0,0.1); margin: 10px 0;">

                <div>
                    <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 6px;">Current Password</label>
                    <input type="password" name="current_password" required placeholder="Enter current password" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: rgba(255, 255, 255, 0.6); outline: none;">
                </div>

                <div>
                    <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 6px;">New Password</label>
                    <input type="password" name="new_password" required placeholder="At least 6 characters" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: rgba(255, 255, 255, 0.6); outline: none;">
                </div>

                <div>
                    <label style="display: block; font-weight: 600; color: #334155; margin-bottom: 6px;">Confirm New Password</label>
                    <input type="password" name="confirm_password" required placeholder="Type new password again" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid #cbd5e1; background: rgba(255, 255, 255, 0.6); outline: none;">
                </div>

                <button type="submit" class="ep-btn ep-btn-primary" style="margin-top: 10px; justify-content: center; font-size: 1.05rem; padding: 12px; border: none;">
                    🔒 Update Password
                </button>
            </form>
        </div>

    </main>
</body>
</html>