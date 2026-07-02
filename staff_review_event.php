<?php
require_once "auth_guard.php";
require_role('staff');
require_once "db_connection.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    $id = (int)$_POST['id'];
    $action = ($_POST['action'] === 'approve') ? 'approved' : 'rejected';

    if ($action === 'approved') {
        // 1. 防撞期双重检查
        $check_req = $conn->prepare("SELECT event_location, start_date, end_date FROM events WHERE id = ?");
        $check_req->bind_param("i", $id);
        $check_req->execute();
        $req_data = $check_req->get_result()->fetch_assoc();
        
        if ($req_data) {
            $clash_sql = "SELECT id FROM events 
                          WHERE LOWER(TRIM(event_location)) = LOWER(TRIM(?))
                          AND status = 'approved' AND start_date <= ? AND end_date >= ? AND id != ? LIMIT 1";
            $clash_stmt = $conn->prepare($clash_sql);
            $clash_stmt->bind_param("sssi", $req_data['event_location'], $req_data['end_date'], $req_data['start_date'], $id);
            $clash_stmt->execute();
            if ($clash_stmt->get_result()->num_rows > 0) {
                header("Location: staff_review_event.php?err=" . urlencode("Approval Failed: Venue clash detected."));
                exit();
            }
        }

        // 🌟 2. 强制要求上传签名后的赞助信！
        if (!isset($_FILES['signed_letter']) || $_FILES['signed_letter']['error'] !== UPLOAD_ERR_OK) {
            header("Location: staff_review_event.php?err=" . urlencode("Approval Failed: You MUST upload the Signed Sponsor Letter before approving."));
            exit();
        }

        // 🌟 3. 保存老师签名的信件
        $uploadDir = __DIR__ . '/uploads/events/';
        if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }
        
        $ext = strtolower(pathinfo($_FILES['signed_letter']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'doc', 'docx'])) {
            header("Location: staff_review_event.php?err=" . urlencode("Invalid file format for Signed Letter."));
            exit();
        }

        $newName = 'signed_sponsor_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        move_uploaded_file($_FILES['signed_letter']['tmp_name'], $uploadDir . $newName);
        $signed_path = 'uploads/events/' . $newName;

        // 🌟 4. 更新数据库，把签名信加进去
        $sql = "UPDATE events SET status = ?, signed_sponsor_letter_path = ?, updated_at = NOW() WHERE id = ? AND status='pending'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $action, $signed_path, $id);
        $stmt->execute();

    } else {
        // 如果是 Reject，就不需要上传签名信
        $sql = "UPDATE events SET status = ?, updated_at = NOW() WHERE id = ? AND status='pending'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $action, $id);
        $stmt->execute();
    }

    header("Location: staff_review_event.php?msg=" . urlencode("Event $action successfully."));
    exit();
}

$sql = "SELECT e.id, e.event_name, e.event_date, e.start_date, e.end_date, e.event_location, e.event_proposal_path, e.sponsor_letter_path, u.full_name AS organiser,
        (SELECT COUNT(*) FROM events e2 
         WHERE LOWER(TRIM(e2.event_location)) = LOWER(TRIM(e.event_location))
         AND e2.status = 'approved' AND e2.start_date <= e.end_date AND e2.end_date >= e.start_date AND e2.id != e.id) AS clash_count
        FROM events e
        JOIN users u ON e.organiser_id = u.id
        WHERE e.status = 'pending'
        ORDER BY e.created_at DESC";
$result = $conn->query($sql);

$err = isset($_GET['err']) ? urldecode($_GET['err']) : '';
$msg = isset($_GET['msg']) ? urldecode($_GET['msg']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Pending Approvals - Staff</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- 🌟 加了 ?v=9 强制刷新缓存 -->
  <link rel="stylesheet" href="Mstyle.css?v=9">
  <style>
    /* 🌟 黑金专属表格 */
    .ep-glass-table-wrapper {
        background: rgba(10, 31, 28, 0.6);
        backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px);
        border: 1px solid rgba(197, 160, 89, 0.3); border-radius: 16px;
        overflow-x: auto; box-shadow: 0 10px 30px rgba(0,0,0,0.5); margin-top: 20px;
    }
    
    .ep-table { width: 100%; border-collapse: collapse; text-align: left; color: #fff; }
    .ep-table th { padding: 18px 20px; background: rgba(255, 255, 255, 0.05); color: var(--accent-gold); font-weight: 800; border-bottom: 2px solid rgba(197, 160, 89, 0.3); text-transform: uppercase; font-size: 0.9rem; }
    .ep-table td { padding: 18px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); vertical-align: top; }
    .ep-table tr:hover { background: rgba(255, 255, 255, 0.03); }

    .action-container { display: flex; flex-direction: column; gap: 8px; align-items: flex-start; }
    
    /* 🌟 高定徽章 */
    .status-badge { padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: 800; margin-top: 8px; display: inline-block; border: 1px solid transparent;}
    .badge-free { background: rgba(16, 185, 129, 0.15); color: #34d399; border-color: rgba(16, 185, 129, 0.4); }
    .badge-clash { background: rgba(239, 68, 68, 0.15); color: #f87171; border-color: rgba(239, 68, 68, 0.4); }
    
    /* 🌟 上传区黑金化 */
    .upload-box { 
        background: rgba(255,255,255,0.02); 
        border: 1px dashed rgba(197, 160, 89, 0.5); 
        padding: 15px; border-radius: 12px; margin-bottom: 10px; 
        transition: 0.3s;
    }
    .upload-box:hover { border-color: var(--accent-gold); background: rgba(255,255,255,0.05); }

    /* 文件选择按钮美化 */
    input[type="file"] {
        color: rgba(255,255,255,0.7);
        font-size: 0.85rem;
    }
    input[type="file"]::file-selector-button {
        background: rgba(197, 160, 89, 0.1);
        border: 1px solid rgba(197, 160, 89, 0.4);
        color: var(--accent-gold);
        padding: 4px 12px;
        border-radius: 6px;
        font-weight: bold;
        cursor: pointer;
        transition: 0.2s;
        margin-right: 10px;
    }
    input[type="file"]::file-selector-button:hover { background: rgba(197, 160, 89, 0.2); }

    /* 新式按钮 */
    .btn-approve { background: #10b981; color: white !important; padding: 8px 16px; border-radius: 8px; font-weight: 800; border: none; cursor: pointer; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3); transition: 0.2s;}
    .btn-approve:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(16, 185, 129, 0.4); }
    
    .btn-reject { background: rgba(239, 68, 68, 0.1); color: #f87171 !important; border: 1px solid rgba(239, 68, 68, 0.4); padding: 8px 16px; border-radius: 8px; font-weight: 800; cursor: pointer; transition: 0.2s; }
    .btn-reject:hover { background: rgba(239, 68, 68, 0.2); transform: translateY(-2px); box-shadow: 0 4px 10px rgba(239, 68, 68, 0.2); }
  </style>
</head>
<body class="page-dashboard">
  <header class="ep-navbar" role="banner">
    <div class="ep-container ep-nav-inner">
      <a class="ep-brand" href="staff_dashboard.php">
        <span class="ep-brand-dot" aria-hidden="true"></span> Staff Workspace
      </a>
      <nav class="ep-nav-links" aria-label="Primary">
        <a class="ep-btn-outline" href="staff_dashboard.php" style="border-radius: 8px; padding: 6px 16px;">&laquo; Back to Dashboard</a>
      </nav>
    </div>
  </header>

  <main class="ep-main" role="main">
    <div class="ep-container py-4">
      
      <section class="ep-hero" style="padding-bottom: 20px;">
        <h1 class="ep-hero-title">Pending Event Approvals</h1>
        <p class="ep-hero-sub">Review proposals, download sponsor letters, and upload the signed version before approving.</p>
        <?php if ($err): ?><div class="ep-alert ep-alert-danger mt-3"><?= htmlspecialchars($err) ?></div><?php endif; ?>
        <?php if ($msg): ?><div class="ep-alert ep-alert-success mt-3"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
      </section>

      <?php if ($result->num_rows > 0): ?>
        <div class="ep-glass-table-wrapper">
          <table class="ep-table">
            <thead>
              <tr>
                <th>Event Name</th>
                <th>Organiser</th>
                <th>Date & Venue</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $result->fetch_assoc()): $has_clash = (int)$row['clash_count'] > 0; ?>
                <tr>
                  <td><strong style="color: #fff; font-size: 1.1rem;"><?= htmlspecialchars($row['event_name']) ?></strong></td>
                  <td style="color: rgba(255,255,255,0.7);">👤 <?= htmlspecialchars($row['organiser']) ?></td>
                  <td>
                    <div style="font-size: 0.95rem; margin-bottom: 8px; color: rgba(255,255,255,0.8); line-height: 1.6;">
                      <span style="color: var(--accent-gold);">📅</span> <?= htmlspecialchars($row['start_date']) ?> <br>
                      <span style="color: var(--accent-gold);">📍</span> <?= htmlspecialchars($row['event_location']) ?>
                    </div>
                    <?php if ($has_clash): ?>
                        <span class="status-badge badge-clash">🚫 Venue Clash Detected</span>
                    <?php else: ?>
                        <span class="status-badge badge-free">✅ Venue Free</span>
                    <?php endif; ?>
                  </td>
                  
                  <td class="action-container" style="min-width: 350px;">
                    <div style="display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap;">
                        <?php if ($row['event_proposal_path']): ?>
                          <a href="<?= htmlspecialchars($row['event_proposal_path']) ?>" target="_blank" class="ep-btn-outline" style="padding: 6px 12px; font-size: 0.85rem; border-radius: 6px;" onclick="unlockReviewButtons(<?= $row['id'] ?>)">📄 View Proposal</a>
                        <?php endif; ?>
                        <?php if ($row['sponsor_letter_path']): ?>
                          <a href="<?= htmlspecialchars($row['sponsor_letter_path']) ?>" target="_blank" class="ep-btn-outline" style="padding: 6px 12px; font-size: 0.85rem; border-radius: 6px;" onclick="unlockReviewButtons(<?= $row['id'] ?>)">📄 View Sponsor Letter</a>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="staff_review_event.php" enctype="multipart/form-data" class="ep-inline-form" id="review-form-<?= $row['id'] ?>" style="display: none; width: 100%;">
                      <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                      
                      <?php if ($has_clash): ?>
                          <div style="display: flex; gap: 10px;">
                              <button type="button" class="btn-approve" style="background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.3) !important; cursor: not-allowed; box-shadow: none;" disabled>🔒 Approve (Clash)</button>
                              <button type="submit" name="action" value="reject" class="btn-reject" onclick="return confirm('Reject this event due to Venue Clash?');">❌ Reject</button>
                          </div>
                      <?php else: ?>
                          <div class="upload-box">
                              <label style="font-size: 0.85rem; font-weight: bold; color: var(--accent-gold); display: block; margin-bottom: 8px;">Upload SIGNED Sponsor Letter (Required)</label>
                              <input type="file" name="signed_letter" accept=".pdf,.doc,.docx" style="width: 100%; margin-bottom: 15px;">
                              <div style="display: flex; gap: 10px;">
                                  <button type="submit" name="action" value="approve" class="btn-approve" onclick="return confirm('Are you sure you have uploaded the signed letter and want to APPROVE?');">✅ Approve</button>
                                  <button type="submit" name="action" value="reject" class="btn-reject" onclick="return confirm('Are you sure you want to REJECT this event?');">❌ Reject</button>
                              </div>
                          </div>
                      <?php endif; ?>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div style="text-align: center; padding: 60px 20px; background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.1); border-radius: 12px; margin-top: 20px;">
            <div style="font-size: 3rem; margin-bottom: 10px; opacity: 0.8;">📭</div>
            <h3 style="color: #fff; font-weight: bold;">No pending events</h3>
            <p style="color: rgba(255,255,255,0.5);">All proposals have been reviewed. Great job!</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <script>
    function unlockReviewButtons(eventId) {
      const form = document.getElementById('review-form-' + eventId);
      if (form) form.style.display = 'block';
    }
  </script>
</body>
</html>