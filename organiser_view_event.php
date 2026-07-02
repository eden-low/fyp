<?php
require_once "auth_guard.php";
require_role('organiser');
require_once "db_connection.php";

$event_id = (int)($_GET['id'] ?? 0);
$organiser_id = (int)$_SESSION['user_id'];

if ($event_id <= 0) {
    header("Location: organiser_dashboard.php?err=Invalid event");
    exit();
}

// 1. 获取活动详情
$sql = "SELECT * FROM events WHERE id=? AND organiser_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $event_id, $organiser_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    header("Location: organiser_dashboard.php?err=Event not found or no permission");
    exit();
}

// 2. 获取该活动的所有反馈 (Feedback)
$fb_sql = "SELECT f.*, u.full_name 
           FROM event_feedback f 
           LEFT JOIN users u ON f.participant_id = u.id 
           WHERE f.event_id = ? 
           ORDER BY f.created_at DESC";
$fb_stmt = $conn->prepare($fb_sql);
$fb_stmt->bind_param("i", $event_id);
$fb_stmt->execute();
$feedbacks = $fb_stmt->get_result();
$fb_stmt->close();

// 修复日期的辅助函数
function display_date($event) {
    $start = !empty($event['start_date']) && $event['start_date'] !== '0000-00-00' ? $event['start_date'] : '';
    $end = !empty($event['end_date']) && $event['end_date'] !== '0000-00-00' ? $event['end_date'] : '';
    
    if ($start && $end) return htmlspecialchars($start) . " ~ " . htmlspecialchars($end);
    if ($start) return htmlspecialchars($start);
    if (!empty($event['event_date']) && $event['event_date'] !== '0000-00-00') return htmlspecialchars($event['event_date']);
    
    if (!empty($event['event_sessions'])) {
        $sessions = json_decode($event['event_sessions'], true) ?: [];
        if (count($sessions) > 0) {
            $first = $sessions[0]['date'] ?? '';
            $last  = $sessions[count($sessions)-1]['date'] ?? '';
            if ($first && $last && $first !== $last) return htmlspecialchars($first) . " ~ " . htmlspecialchars($last);
            if ($first) return htmlspecialchars($first);
        }
    }
    return "TBA";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Event - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="Mstyle.css?v=6"> 
    <style>
        .view-container { max-width: 900px; margin: 40px auto; }
        
        /* 🌟 高级黑金信息展示框 */
        .ep-glass-box {
            background: rgba(10, 31, 28, 0.7);
            backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(197, 160, 89, 0.3);
            border-radius: 16px; padding: 30px; box-shadow: 0 15px 40px rgba(0,0,0,0.6);
            margin-bottom: 30px; color: #fff;
        }

        .info-row { margin-bottom: 12px; font-size: 1.05rem;}
        .info-label { font-weight: 800; color: var(--accent-gold); width: 130px; display: inline-block; }
        
        /* 🌟 反馈区样式 */
        .feedback-section { margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .fb-card { 
            background: rgba(255, 255, 255, 0.03); 
            border: 1px solid rgba(255,255,255,0.1); 
            border-radius: 12px; padding: 20px; margin-bottom: 15px; 
            transition: 0.3s;
        }
        .fb-card:hover { background: rgba(255, 255, 255, 0.06); border-color: var(--accent-gold); }
        .fb-rating { color: var(--accent-gold); font-size: 1.2rem; margin-bottom: 8px; letter-spacing: 2px;}
        
        /* 高级按钮覆盖 */
        .btn-modern {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 8px 20px; border-radius: 8px; font-size: 0.95rem; font-weight: 700;
            text-decoration: none; transition: all 0.2s ease; cursor: pointer; border: 1px solid transparent;
        }
        
        /* 🌟 打印时防白纸与隐藏元素 */
        @media print {
            .no-print { display: none !important; }
            html, body { height: auto !important; overflow: visible !important; background: white !important; color: black !important;}
            .ep-glass-box { background: white !important; border: 1px solid #ccc !important; color: black !important; box-shadow: none !important;}
            .info-label, .fb-rating { color: black !important; }
            .fb-card { border: 1px solid #ddd !important; background: white !important; page-break-inside: avoid !important; color: black !important;}
        }
    </style>
</head>
<body class="page-dashboard">
    <header class="ep-navbar no-print" role="banner">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="organiser_dashboard.php"><span class="ep-brand-dot"></span> Event Details</a>
            <nav class="ep-nav-links">
                <a class="ep-btn-outline" href="organiser_dashboard.php" style="border-radius: 8px; padding: 6px 16px;">&laquo; Back to Dashboard</a>
            </nav>
        </div>
    </header>

    <div class="ep-container view-container">
        
        <div class="d-flex justify-content-between align-items-center mb-4 no-print" style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <h2 style="margin: 0; color: #fff; font-weight: 900; font-size: 2.2rem;">Overview</h2>
            <div style="display:flex; gap:12px;">
                <a href="organiser_edit_event.php?id=<?= $event['id'] ?>" class="btn-modern ep-btn-outline">✏️ Edit Event</a>
                <a href="organiser_view_participants.php?event_id=<?= $event['id'] ?>" class="btn-modern ep-btn-gold">👥 View Participants</a>
            </div>
        </div>

        <div class="ep-glass-box">
            <div style="display:flex; gap:25px; align-items:center; margin-bottom:30px;">
                <img src="<?= htmlspecialchars($event['event_logo_path'] ?: 'images/placeholder.png') ?>" style="width:120px; height:120px; border-radius:12px; object-fit:cover; border:2px solid var(--accent-gold); box-shadow: 0 5px 15px rgba(0,0,0,0.5);">
                <div>
                    <h3 style="margin:0 0 10px 0; color:#fff; font-size: 1.8rem; font-weight: 800;"><?= htmlspecialchars($event['event_name']) ?></h3>
                    <span style="background: <?= $event['status']=='approved' ? 'rgba(16, 185, 129, 0.15)' : 'rgba(245, 158, 11, 0.15)' ?>; color: <?= $event['status']=='approved' ? '#34d399' : '#fbbf24' ?>; padding: 6px 14px; border-radius: 20px; font-weight: 800; font-size: 0.85rem; border: 1px solid <?= $event['status']=='approved' ? 'rgba(16, 185, 129, 0.4)' : 'rgba(245, 158, 11, 0.4)' ?>;">
                        Status: <?= strtoupper(htmlspecialchars($event['status'])) ?>
                    </span>
                </div>
            </div>

            <div class="info-row"><span class="info-label">Chairperson</span> <?= htmlspecialchars($event['chairperson'] ?? 'N/A') ?></div>
            <div class="info-row"><span class="info-label">Date</span> <?= display_date($event) ?></div>
            <div class="info-row"><span class="info-label">Venue</span> <?= htmlspecialchars($event['event_location']) ?></div>
            <div class="info-row"><span class="info-label">Capacity</span> <?= (int)$event['event_capacity'] ?> Participants</div>
            
            <div style="margin-top:25px; padding-top:25px; border-top:1px solid rgba(255,255,255,0.1);">
                <span class="info-label" style="display:block; margin-bottom:10px;">Event Info</span>
                <p style="white-space: pre-wrap; color:rgba(255,255,255,0.8); line-height:1.7; margin:0; font-size: 1rem;"><?= htmlspecialchars($event['event_info']) ?></p>
            </div>

            <div class="no-print" style="margin-top:25px; padding-top:25px; border-top:1px solid rgba(255,255,255,0.1);">
                <span class="info-label" style="display:block; margin-bottom:15px;">Official Documents</span>
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <?php if (!empty($event['event_proposal_path'])): ?>
                        <a href="<?= htmlspecialchars($event['event_proposal_path']) ?>" target="_blank" class="btn-modern ep-btn-outline" style="border-color: rgba(255,255,255,0.3); color: rgba(255,255,255,0.8);">📄 Original Proposal</a>
                    <?php endif; ?>
                    
                    <?php if (!empty($event['sponsor_letter_path'])): ?>
                        <a href="<?= htmlspecialchars($event['sponsor_letter_path']) ?>" target="_blank" class="btn-modern ep-btn-outline" style="border-color: rgba(255,255,255,0.3); color: rgba(255,255,255,0.8);">📄 Original Sponsor Letter</a>
                    <?php endif; ?>

                    <?php if (!empty($event['signed_sponsor_letter_path'])): ?>
                        <a href="<?= htmlspecialchars($event['signed_sponsor_letter_path']) ?>" target="_blank" class="btn-modern" style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4);">
                            ✅ Download SIGNED Sponsor Letter
                        </a>
                    <?php elseif ($event['status'] === 'pending'): ?>
                        <span style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; padding: 8px 16px; border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 8px; display: inline-flex; align-items: center; font-weight: bold; font-size: 0.9rem;">
                            ⏳ Staff is reviewing your letter
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="feedback-section">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 25px;">
                    <h3 style="margin:0; color:var(--accent-gold); font-weight: 800;">Participant Feedback</h3>
                    <button onclick="window.print()" class="btn-modern ep-btn-outline no-print">
                        🖨️ Print Report
                    </button>
                </div>

                <?php if ($feedbacks->num_rows > 0): ?>
                    <p style="color: rgba(255,255,255,0.5); margin-bottom: 20px;">Total feedback received: <strong style="color: #fff;"><?= $feedbacks->num_rows ?></strong></p>
                    
                    <?php while ($fb = $feedbacks->fetch_assoc()): ?>
                        <div class="fb-card">
                            <div style="display:flex; justify-content:space-between; align-items: center; margin-bottom: 5px;">
                                <strong style="color: #fff; font-size: 1.05rem;"><?= htmlspecialchars($fb['full_name'] ?? 'Anonymous Participant') ?></strong>
                                <span style="color:rgba(255,255,255,0.4); font-size:0.85rem;"><?= date('d M Y', strtotime($fb['created_at'])) ?></span>
                            </div>
                            <div class="fb-rating">
                                <?= str_repeat('★', (int)$fb['rating']) ?><span style="color: rgba(255,255,255,0.2);"><?= str_repeat('★', 5 - (int)$fb['rating']) ?></span>
                                <span style="color:rgba(255,255,255,0.5); font-size:0.9rem; margin-left: 5px;">(<?= (int)$fb['rating'] ?>/5)</span>
                            </div>
                            <p style="margin:0; color:rgba(255,255,255,0.8); line-height: 1.6; font-size: 0.95rem;"><?= nl2br(htmlspecialchars($fb['message'])) ?></p>
                        </div>
                    <?php endwhile; ?>
                    
                <?php else: ?>
                    <div style="padding:40px; text-align:center; background:rgba(255,255,255,0.02); border-radius:12px; border:1px dashed rgba(255,255,255,0.1);">
                        <span style="font-size:2.5rem; display: block; margin-bottom: 10px;">💬</span>
                        <p style="margin:0; color:rgba(255,255,255,0.5); font-size: 1.05rem;">No feedback has been submitted for this event yet.</p>
                    </div>
                <?php endif; ?>
            </div>
            
        </div>

    </div>
</body>
</html>