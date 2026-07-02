<?php
require_once "auth_guard.php";
require_role('staff');
require_once "db_connection.php";

$msg = '';
$err = '';

// 处理老师的 Archive (归档) 操作
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['event_id'])) {
    $event_id = (int)$_POST['event_id'];
    
    if ($_POST['action'] === 'archive') {
        $sql = "UPDATE events SET status = 'completed', updated_at = NOW() WHERE id = ? AND status = 'approved'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $event_id);
        if ($stmt->execute()) {
            $msg = "Event successfully archived (taken down from public view).";
        } else {
            $err = "Failed to archive event.";
        }
        $stmt->close();
    }
}

// 获取所有 已批准 (approved) 和 已归档 (completed) 的活动
$sql = "SELECT e.id, e.event_name, e.start_date, e.end_date, e.event_location, e.status, u.full_name AS organiser
        FROM events e
        JOIN users u ON e.organiser_id = u.id
        WHERE e.status IN ('approved', 'completed')
        ORDER BY FIELD(e.status, 'approved', 'completed'), e.start_date DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage All Events - Staff Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/bootstrap.css">
  <link rel="stylesheet" href="Mstyle.css?v=4"> <style>
    /* 🌟 黑金专属表格样式 */
    .ep-glass-table-wrapper {
        background: rgba(10, 31, 28, 0.6);
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        border: 1px solid rgba(197, 160, 89, 0.3);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.5);
    }
    
    .ep-table { width: 100%; border-collapse: collapse; text-align: left; }
    
    .ep-table thead {
        background: rgba(255, 255, 255, 0.05);
        border-bottom: 2px solid rgba(197, 160, 89, 0.3);
    }
    
    .ep-table th {
        padding: 18px 20px;
        color: var(--accent-gold);
        font-weight: 800;
        font-size: 0.95rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .ep-table td {
        padding: 16px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        color: rgba(255, 255, 255, 0.8);
        vertical-align: middle;
    }

    .ep-table tr:last-child td { border-bottom: none; }
    
    .ep-table tr:hover { background: rgba(255, 255, 255, 0.03); }

    /* 黑金风状态徽章 */
    .badge-active { background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); padding: 6px 12px; border-radius: 8px; font-weight: 800; font-size: 0.8rem; display: inline-block;}
    .badge-archived { background: rgba(255, 255, 255, 0.05); color: rgba(255, 255, 255, 0.4); border: 1px solid rgba(255, 255, 255, 0.1); padding: 6px 12px; border-radius: 8px; font-weight: 800; font-size: 0.8rem; display: inline-block;}
    
    /* 高级按钮 */
    .btn-archive { background: transparent; color: #fbbf24; padding: 8px 16px; border-radius: 8px; border: 1px solid #fbbf24; font-weight: bold; cursor: pointer; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px;}
    .btn-archive:hover { background: rgba(245, 158, 11, 0.1); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2);}
  </style>
</head>
<body class="page-dashboard">

  <header class="ep-navbar" role="banner">
    <div class="ep-container ep-nav-inner">
      <a class="ep-brand" href="staff_dashboard.php">
        <span class="ep-brand-dot" aria-hidden="true"></span> Staff Workspace
      </a>
      <nav class="ep-nav-links" aria-label="Primary">
        <a class="ep-btn-outline" href="staff_dashboard.php" style="border-radius: 20px; padding: 6px 20px;">&laquo; Back to Dashboard</a>
        <a class="ep-btn-outline" href="logout.php" style="border-radius: 20px; padding: 6px 20px; color: #f87171 !important; border-color: #f87171 !important;">Logout</a>
      </nav>
    </div>
  </header>

  <main class="ep-main" role="main">
    <div class="ep-container py-4">
        
        <section class="ep-hero" style="padding-bottom: 30px;">
            <h1 class="ep-hero-title">Manage Active & Past Events</h1>
            <p class="ep-hero-sub">Archive old events to remove them from the public dashboard.</p>
            
            <?php if ($msg): ?><div class="ep-alert ep-alert-success mt-4"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="ep-alert ep-alert-danger mt-4"><?= htmlspecialchars($err) ?></div><?php endif; ?>
        </section>

        <div class="ep-glass-table-wrapper">
            <table class="ep-table">
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Organiser</th>
                        <th>Date & Venue</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr style="<?= $row['status'] === 'completed' ? 'opacity: 0.5; background: rgba(0,0,0,0.2);' : '' ?>">
                                <td>
                                    <strong style="color: #fff; font-size: 1.1rem;"><?= htmlspecialchars($row['event_name']) ?></strong>
                                </td>
                                <td>
                                    <span style="color: rgba(255,255,255,0.7);">👤 <?= htmlspecialchars($row['organiser']) ?></span>
                                </td>
                                <td>
                                    <div style="color: rgba(255,255,255,0.7); font-size: 0.9rem; line-height: 1.6;">
                                        📅 <?= htmlspecialchars($row['start_date']) ?> <br>
                                        📍 <?= htmlspecialchars($row['event_location']) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'approved'): ?>
                                        <span class="badge-active">🟢 ACTIVE</span>
                                    <?php else: ?>
                                        <span class="badge-archived">📁 ARCHIVED</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'approved'): ?>
                                        <form method="POST" style="margin: 0;" onsubmit="return confirm('Are you sure you want to archive this event? It will be removed from public view.');">
                                            <input type="hidden" name="event_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="action" value="archive">
                                            <button type="submit" class="btn-archive">📦 Archive Event</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: rgba(255,255,255,0.3); font-size: 0.85rem; font-weight: bold; padding: 8px 0; display: inline-block;">✔ Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; padding: 60px 20px; color: rgba(255,255,255,0.5); font-size: 1.1rem;">📭 No active or past events found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
  </main>
  
  <footer class="ep-footer">
      <div class="ep-container">
          <p>&copy; 2026 UTAR Event Planning Management System · Designed by <strong>Low Fang Jun</strong></p>
      </div>
  </footer>
</body>
</html>