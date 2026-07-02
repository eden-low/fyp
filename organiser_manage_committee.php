<?php
session_start();
require_once "auth_guard.php";
require_role('organiser');
require_once "db_connection.php";

$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$organiser_id = (int)$_SESSION['user_id'];

// 确认这个活动真的是当前 Organiser 创建的，防止越权
$check_sql = "SELECT event_name FROM events WHERE id = ? AND organiser_id = ?";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("ii", $event_id, $organiser_id);
$stmt->execute();
$event_res = $stmt->get_result();
if ($event_res->num_rows === 0) {
    die("Unauthorized access or Event not found.");
}
$event_name = $event_res->fetch_assoc()['event_name'];
$stmt->close();

$msg = ''; $err = '';

// 处理表单提交 (添加或删除 Committee)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_utar_id'])) {
        $target_utar_id = trim($_POST['add_utar_id']);
        
        // 1. 根据 UTAR ID 查找这个学生
        $find_sql = "SELECT id FROM users WHERE utar_id = ?";
        $f_stmt = $conn->prepare($find_sql);
        $f_stmt->bind_param("s", $target_utar_id);
        $f_stmt->execute();
        $f_res = $f_stmt->get_result();
        
        if ($f_res->num_rows > 0) {
            $target_user_id = $f_res->fetch_assoc()['id'];
            
            // 2. 检查是否已经是 Committee 了
            $chk_com = $conn->prepare("SELECT id FROM event_committees WHERE event_id = ? AND user_id = ?");
            $chk_com->bind_param("ii", $event_id, $target_user_id);
            $chk_com->execute();
            if ($chk_com->get_result()->num_rows > 0) {
                $err = "This student is already assigned as a Committee member.";
            } else {
                // 3. 完美！插入权限表
                $ins_sql = "INSERT INTO event_committees (event_id, user_id) VALUES (?, ?)";
                $ins_stmt = $conn->prepare($ins_sql);
                $ins_stmt->bind_param("ii", $event_id, $target_user_id);
                if ($ins_stmt->execute()) {
                    $msg = "Successfully assigned student as HR/Committee!";
                } else {
                    $err = "Failed to assign. Please try again.";
                }
            }
        } else {
            $err = "User with UTAR ID '{$target_utar_id}' not found in the system.";
        }
    } elseif (isset($_POST['remove_id'])) {
        // 删除权限
        $remove_id = (int)$_POST['remove_id'];
        $del_sql = "DELETE FROM event_committees WHERE id = ? AND event_id = ?";
        $del_stmt = $conn->prepare($del_sql);
        $del_stmt->bind_param("ii", $remove_id, $event_id);
        if ($del_stmt->execute()) {
            $msg = "Committee member access revoked.";
        }
    }
}

// 获取当前的 Committee 列表
$list_sql = "SELECT c.id AS committee_id, u.full_name, u.utar_id, u.email 
             FROM event_committees c
             JOIN users u ON c.user_id = u.id
             WHERE c.event_id = ?";
$c_stmt = $conn->prepare($list_sql);
$c_stmt->bind_param("i", $event_id);
$c_stmt->execute();
$committees = $c_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign HR/Committee - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="Mstyle.css?v=8"> <style>
        /* 🌟 高级黑金容器 */
        .glass-container {
            background: rgba(10, 31, 28, 0.7);
            backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(197, 160, 89, 0.3); border-radius: 16px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.6); padding: 40px;
            max-width: 750px; margin: 50px auto; color: #fff;
        }

        /* 🌟 委派输入框区域 */
        .assign-box {
            background: rgba(255, 255, 255, 0.03);
            border: 1px dashed rgba(197, 160, 89, 0.5);
            border-radius: 12px; padding: 25px; margin-bottom: 40px;
        }

        .ep-input-gold {
            background: rgba(255,255,255,0.05) !important;
            border: 1px solid rgba(255,255,255,0.2) !important;
            color: #fff !important; padding: 12px 20px; border-radius: 8px;
        }
        .ep-input-gold:focus {
            border-color: var(--accent-gold) !important;
            box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.2) !important;
            background: rgba(255,255,255,0.1) !important;
            outline: none;
        }
        .ep-input-gold::placeholder { color: rgba(255,255,255,0.4); }

        /* 🌟 黑金列表项 */
        .committee-list { display: flex; flex-direction: column; gap: 15px; }
        .committee-item {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px; padding: 20px;
            display: flex; justify-content: space-between; align-items: center;
            transition: all 0.3s ease;
        }
        .committee-item:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: var(--accent-gold);
            transform: translateX(5px);
        }

        .btn-revoke {
            background: rgba(239, 68, 68, 0.1); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3);
            padding: 8px 16px; border-radius: 8px; font-weight: 700; cursor: pointer; transition: 0.2s;
        }
        .btn-revoke:hover {
            background: rgba(239, 68, 68, 0.2); transform: translateY(-2px); box-shadow: 0 4px 10px rgba(239, 68, 68, 0.2);
        }
    </style>
</head>
<body class="page-dashboard">

    <header class="ep-navbar">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="organiser_dashboard.php"><span class="ep-brand-dot"></span> Organiser Space</a>
            <nav class="ep-nav-links">
                <a class="ep-btn-outline" href="organiser_dashboard.php" style="border-radius: 8px; padding: 6px 16px;">&laquo; Back to Dashboard</a>
            </nav>
        </div>
    </header>

    <div class="ep-container">
        <div class="glass-container">
            
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="mb-0" style="color: var(--accent-gold); font-weight: 900; font-size: 2.2rem;">Assign HR/Committee</h2>
                <a href="organiser_dashboard.php" class="ep-btn-outline" style="border-radius: 8px; padding: 6px 15px;">&laquo; Back</a>
            </div>
            <p style="font-size: 1.1rem; color: rgba(255,255,255,0.7); margin-bottom: 30px;">Event: <strong style="color: #fff;"><?= htmlspecialchars($event_name) ?></strong></p>

            <?php if ($msg): ?><div class="ep-alert ep-alert-success mb-4"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="ep-alert ep-alert-danger mb-4"><?= htmlspecialchars($err) ?></div><?php endif; ?>

            <div class="assign-box">
                <h4 style="color: #fff; font-weight: 800; margin-bottom: 15px;">Grant Access to New Member</h4>
                <form method="POST" class="d-flex gap-3 flex-wrap">
                    <input type="text" name="add_utar_id" class="ep-input-gold flex-grow-1" placeholder="Enter student's UTAR ID (e.g. 23AAB12345)" required>
                    <button type="submit" class="ep-btn-gold" style="border-radius: 8px; border: none; padding: 0 25px; font-size: 1.05rem;">Grant Authority</button>
                </form>
                <small style="color: rgba(255,255,255,0.4); display: block; margin-top: 12px;">* The assigned student will gain access to the Committee Workspace to launch the Attendance System.</small>
            </div>

            <h4 style="color: var(--accent-gold); font-weight: 800; margin-bottom: 20px; border-bottom: 1px solid rgba(197, 160, 89, 0.3); padding-bottom: 10px;">Current Appointed Committee</h4>
            
            <div class="committee-list">
                <?php if ($committees->num_rows > 0): ?>
                    <?php while($row = $committees->fetch_assoc()): ?>
                        <div class="committee-item">
                            <div>
                                <h5 style="margin: 0 0 5px 0; color: #fff; font-weight: 800;"><?= htmlspecialchars($row['full_name']) ?></h5>
                                <div style="color: rgba(255,255,255,0.6); font-size: 0.9rem;">
                                    <span style="display: inline-block; width: 120px;"><strong>ID:</strong> <?= htmlspecialchars($row['utar_id']) ?></span> 
                                    <span><strong>✉️</strong> <?= htmlspecialchars($row['email']) ?></span>
                                </div>
                            </div>
                            <form method="POST" style="margin:0;" onsubmit="return confirm('Revoke access for this student? They will no longer be able to manage this event.');">
                                <input type="hidden" name="remove_id" value="<?= $row['committee_id'] ?>">
                                <button type="submit" class="btn-revoke">Revoke</button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px; background: rgba(255,255,255,0.02); border-radius: 12px; border: 1px dashed rgba(255,255,255,0.1);">
                        <div style="font-size: 3rem; margin-bottom: 15px; opacity: 0.8;">👤</div>
                        <h5 style="color: #fff; font-weight: bold; margin: 0;">No one assigned yet.</h5>
                        <p style="color: rgba(255,255,255,0.5); margin-top: 5px;">You are currently managing everything yourself!</p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</body>
</html>