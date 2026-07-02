<?php
require_once "auth_guard.php";
require_role('staff');
require_once "db_connection.php";

$msg = '';
$err = '';

// 处理 Staff 的操作请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target_user_id = (int)$_POST['user_id'];
    $action = $_POST['action'];

    if ($target_user_id > 0 && !empty($action)) {
        if ($action === 'promote') {
            $sql = "UPDATE users SET role = 'organiser' WHERE id = ? AND role = 'participant'";
            $success_msg = "User successfully promoted to Organiser.";
        } elseif ($action === 'demote') {
            $sql = "UPDATE users SET role = 'participant' WHERE id = ? AND role = 'organiser'";
            $success_msg = "User successfully demoted to Participant.";
        } elseif ($action === 'suspend') { // 🌟 改成了 suspend
            $sql = "UPDATE users SET status = '0' WHERE id = ? AND role != 'staff'";
            $success_msg = "User account has been suspended.";
        } elseif ($action === 'activate') { // 🌟 改成了 activate
            $sql = "UPDATE users SET status = '1' WHERE id = ?";
            $success_msg = "User account has been reactivated.";
        }

        if (isset($sql)) {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $target_user_id);
            if ($stmt->execute()) {
                $msg = $success_msg;
            } else {
                $err = "Failed to update user. Please try again.";
            }
            $stmt->close();
        }
    }
}

// 获取所有非 Staff 的用户
$sql = "SELECT id, full_name, username, utar_id, email, role, status, created_at 
        FROM users 
        WHERE role IN ('participant', 'organiser') 
        ORDER BY role DESC, created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Users - Staff Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="Mstyle.css">
</head>
<body class="page-dashboard ep-app-bg">

  <header class="ep-navbar" role="banner">
    <div class="ep-container ep-nav-inner">
      <a class="ep-brand" href="staff_dashboard.php">
        <span class="ep-brand-dot" aria-hidden="true"></span> Staff Workspace
      </a>
      <nav class="ep-nav-links" aria-label="Primary">
        <a class="ep-link" href="staff_dashboard.php">Back to Dashboard</a>
        <span style="color:var(--text-muted); margin-left: 10px;">Hi, <?= htmlspecialchars($_SESSION['username'] ?? 'Staff') ?></span>
        <a class="ep-link ep-link-danger" href="logout.php">Logout</a>
      </nav>
    </div>
  </header>

  <main class="ep-main" role="main">
    <div class="ep-container">
        
        <section class="ep-hero" style="padding-bottom: 10px;">
            <h1 class="ep-hero-title">Manage Students & Users</h1>
            <p class="ep-hero-sub">Promote students to Organisers, demote them, or manage account access.</p>
            
            <?php if ($msg): ?>
                <div class="ep-alert ep-alert-success mt-3"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="ep-alert ep-alert-danger mt-3"><?= htmlspecialchars($err) ?></div>
            <?php endif; ?>
        </section>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="ep-list-container">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <article class="ep-row-card" style="align-items: center; padding: 16px 20px;">
                        
                        <div style="width: 60px; height: 60px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0;">
                            <?= strtoupper(substr($row['full_name'], 0, 1)) ?>
                        </div>

                        <div class="ep-row-body" style="justify-content: center;">
                            <div class="ep-row-header" style="margin-bottom: 4px;">
                                <h3 class="ep-row-title" style="font-size: 1.15rem;"><?= htmlspecialchars($row['full_name']) ?></h3>
                                <div>
                                    <?php if ($row['role'] === 'organiser'): ?>
                                        <span class="ep-badge badge-pending">Organiser</span>
                                    <?php else: ?>
                                        <span class="ep-badge" style="background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0;">Participant</span>
                                    <?php endif; ?>

                                    <?php if ($row['status'] == 0): ?>
                                        <span class="ep-badge badge-rejected" style="margin-left: 4px;">Suspended</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="ep-row-meta" style="margin-bottom: 0; gap: 12px; font-size: 0.85rem;">
                                <span>📧 <strong><?= htmlspecialchars($row['email']) ?></strong></span>
                                <span>🆔 <strong><?= htmlspecialchars($row['utar_id'] ?: 'N/A') ?></strong></span>
                            </div>
                        </div>

                        <div style="display: flex; gap: 10px; flex-shrink: 0;">
                            
                            <?php if ($row['role'] === 'participant'): ?>
                                <form method="POST" style="margin: 0;">
                                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="action" value="promote">
                                    <button type="submit" class="ep-btn-organiser ep-btn-primary" style="height: 32px; font-size: 0.8rem;" onclick="return confirm('Promote this student to Organiser?');">⬆️ Promote</button>
                                </form>
                            <?php elseif ($row['role'] === 'organiser'): ?>
                                <form method="POST" style="margin: 0;">
                                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="action" value="demote">
                                    <button type="submit" class="ep-btn-organiser ep-btn-edit-outline" style="height: 32px; font-size: 0.8rem;" onclick="return confirm('Demote this Organiser back to Participant?');">⬇️ Demote</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($row['status'] == 1): ?>
                                <form method="POST" style="margin: 0;">
                                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="action" value="suspend">
                                    <button type="submit" class="ep-btn-organiser ep-btn-delete-outline" style="height: 32px; font-size: 0.8rem;" onclick="return confirm('Are you sure you want to SUSPEND this account? The user will not be able to log in.');">⏸️ Suspend</button>
                                </form>
                            <?php else: ?>
                                <form method="POST" style="margin: 0;">
                                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="action" value="activate">
                                    <button type="submit" class="ep-btn-organiser ep-btn-ghost" style="height: 32px; font-size: 0.8rem; border-color: #22c55e; color: #16a34a;" onclick="return confirm('Reactivate this account?');">✅ Activate</button>
                                </form>
                            <?php endif; ?>

                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="ep-empty">
                <div class="ep-empty-inner">
                    <h3>No users found</h3>
                </div>
            </div>
        <?php endif; ?>

    </div>
  </main>

</body>
</html>