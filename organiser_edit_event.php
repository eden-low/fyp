<?php
require_once "auth_guard.php";
require_role('organiser');
require_once "db_connection.php";

$organiser_id = (int)($_SESSION['user_id'] ?? 0);
$event_id     = (int)($_GET['id'] ?? 0);

if ($event_id <= 0) {
    header("Location: organiser_dashboard.php?err=Invalid event");
    exit();
}

// 读取活动并校验权限
$sql  = "SELECT * FROM events WHERE id=? AND organiser_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $event_id, $organiser_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    header("Location: organiser_dashboard.php?err=Event not found or no permission");
    exit();
}

// 解析 sessions
$sessions = [];
if (!empty($event['event_sessions'])) {
    $parsed = json_decode($event['event_sessions'], true);
    if (is_array($parsed)) $sessions = $parsed;
}

// 是否已批准
$isApproved = (strtolower($event['status'] ?? '') === 'approved');

$msg = isset($_GET['msg']) ? urldecode($_GET['msg']) : '';
$err = isset($_GET['err']) ? urldecode($_GET['err']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Event - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="Mstyle.css?v=6">
    <style>
        /* 🌟 专属黑金表单容器 */
        .form-glass-container {
            background: rgba(10, 31, 28, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(197, 160, 89, 0.3);
            border-radius: 16px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.6);
            padding: 40px;
            max-width: 900px;
            margin: 40px auto;
            color: #fff;
        }

        .req { color: #f87171; font-weight: bold; }
        .form-label { color: rgba(255,255,255,0.9) !important; font-weight: 700; margin-bottom: 6px; }
        .form-text { color: rgba(255,255,255,0.5) !important; font-size: 0.85rem; }
        .form-text.text-danger { color: #fca5a5 !important; }

        .form-control, .form-select { background: rgba(255,255,255,0.05) !important; border: 1px solid rgba(255,255,255,0.2) !important; color: #fff !important; }
        .form-control:focus, .form-select:focus { border-color: var(--accent-gold) !important; box-shadow: 0 0 0 3px rgba(197,160,89,0.2) !important; background: rgba(255,255,255,0.1) !important;}
        .form-control:disabled { background: rgba(255,255,255,0.02) !important; color: rgba(255,255,255,0.4) !important; border-color: rgba(255,255,255,0.05) !important; cursor: not-allowed; }

        input[type="date"]::-webkit-calendar-picker-indicator, input[type="time"]::-webkit-calendar-picker-indicator { filter: invert(1); cursor: pointer;}
        
        /* 标题段落 */
        .section-header {
            color: var(--accent-gold);
            font-weight: 800;
            font-size: 1.3rem;
            border-bottom: 1px solid rgba(197, 160, 89, 0.3);
            padding-bottom: 10px;
            margin-bottom: 20px;
            margin-top: 30px;
        }

        /* 场次 (Sessions) 黑金框 */
        .session-row { 
            background: rgba(255,255,255,0.03); 
            border: 1px dashed rgba(197, 160, 89, 0.4); 
            padding: 20px; 
            border-radius: 12px; 
            margin-bottom: 15px; 
            transition: border 0.3s;
        }
        .session-row:hover { border-color: var(--accent-gold); background: rgba(255,255,255,0.05); }

        /* 图片预览框 */
        .img-preview { border: 1px solid var(--accent-gold); border-radius: 8px; margin-top: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.3); background: #000; padding: 2px;}
    </style>
</head>
<body class="page-dashboard">

    <header class="ep-navbar" role="banner">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="organiser_dashboard.php">
                <span class="ep-brand-dot"></span> Event Management
            </a>
            <nav class="ep-nav-links">
                <a class="ep-btn-outline" href="organiser_dashboard.php" style="border-radius: 8px; padding: 6px 16px;">&laquo; Back to Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="ep-container">
        <div class="form-glass-container">
            <h2 class="mb-4" style="color: #fff; font-weight: 900; font-size: 2.2rem; letter-spacing: -0.5px;">Organizer – <span style="color: var(--accent-gold);">Edit Event</span></h2>

            <?php if ($msg): ?><div class="ep-alert ep-alert-success mb-3"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="ep-alert ep-alert-danger mb-3"><?= htmlspecialchars($err) ?></div><?php endif; ?>

            <?php if ($isApproved): ?>
                <div class="ep-alert mb-4" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 1.5rem;">🔒</span>
                    <div>
                        <strong style="display: block; font-size: 1.05rem;">Approval Locked</strong>
                        <span style="font-size: 0.9rem; color: rgba(251, 191, 36, 0.8);">This event is officially approved. Critical details have been disabled to maintain data integrity.</span>
                    </div>
                </div>
            <?php endif; ?>

            <form action="organiser_update_event.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= (int)$event['id'] ?>">

                <div class="section-header" style="margin-top: 0;">1. Event & Committee Details</div>
                <div class="row g-4">
                    <div class="col-md-12">
                        <label class="form-label">Event Name <span class="req">*</span></label>
                        <input type="text" name="event_name" class="form-control" value="<?= htmlspecialchars($event['event_name']) ?>" required <?= $isApproved?'disabled':'' ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Chairperson Name <span class="req">*</span></label>
                        <input type="text" name="chairperson" class="form-control" value="<?= htmlspecialchars($event['chairperson'] ?? '') ?>" required <?= $isApproved?'disabled':'' ?>>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Vice Chairperson Name(s)</label>
                        <input type="text" name="vice_chairperson" class="form-control" value="<?= htmlspecialchars($event['vice_chairperson'] ?? '') ?>" <?= $isApproved?'disabled':'' ?>>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label">Venue (Location) <span class="req">*</span></label>
                        <input type="text" name="event_location" class="form-control" value="<?= htmlspecialchars($event['event_location']) ?>" required <?= $isApproved?'disabled':'' ?>>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Targeted Participants <span class="req">*</span></label>
                        <input type="number" name="event_capacity" class="form-control" min="1" value="<?= (int)$event['event_capacity'] ?>" required <?= $isApproved?'disabled':'' ?>>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($event['start_date'] ?? '') ?>" <?= $isApproved?'disabled':'' ?>>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($event['end_date'] ?? '') ?>" <?= $isApproved?'disabled':'' ?>>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Event Info / Introduction <span class="req">*</span></label>
                        <textarea name="event_info" rows="5" class="form-control" required <?= $isApproved?'disabled':'' ?>><?= htmlspecialchars($event['event_info']) ?></textarea>
                    </div>
                </div>

                <div class="section-header">2. Official Documents</div>
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label">Replace Event Proposal (Word/PDF)</label>
                        <input type="file" name="event_proposal" class="form-control" accept=".doc,.docx,.pdf" style="padding: 9px 15px;" <?= $isApproved?'disabled':'' ?>>
                        <?php if (!empty($event['event_proposal_path'])): ?>
                            <div class="mt-2"><a href="<?= htmlspecialchars($event['event_proposal_path']) ?>" target="_blank" class="ep-btn-outline" style="font-size: 0.8rem; padding: 4px 10px;">📄 View Current Proposal</a></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Replace Sponsor Letter (Word/PDF)</label>
                        <input type="file" name="sponsor_letter" class="form-control" accept=".doc,.docx,.pdf" style="padding: 9px 15px;" <?= $isApproved?'disabled':'' ?>>
                        <?php if (!empty($event['sponsor_letter_path'])): ?>
                            <div class="mt-2"><a href="<?= htmlspecialchars($event['sponsor_letter_path']) ?>" target="_blank" class="ep-btn-outline" style="font-size: 0.8rem; padding: 4px 10px;">📄 View Current Sponsor Letter</a></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="section-header">3. Event Sessions</div>
                <div class="mb-3">
                    <button type="button" id="addSession" class="ep-btn-outline" style="border-radius: 8px; padding: 6px 16px;" <?= $isApproved?'disabled':'' ?>>➕ Add Session</button>
                </div>
                <div id="sessions">
                    <?php if (!empty($sessions)): ?>
                        <?php foreach ($sessions as $s): ?>
                            <div class="session-row">
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-4">
                                        <label class="form-label">Date</label>
                                        <input type="date" name="session_date[]" class="form-control" value="<?= htmlspecialchars($s['date'] ?? '') ?>" required <?= $isApproved?'disabled':'' ?>>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Start</label>
                                        <input type="time" name="session_start[]" class="form-control" value="<?= htmlspecialchars($s['start'] ?? '') ?>" required <?= $isApproved?'disabled':'' ?>>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">End</label>
                                        <input type="time" name="session_end[]" class="form-control" value="<?= htmlspecialchars($s['end'] ?? '') ?>" required <?= $isApproved?'disabled':'' ?>>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <button type="button" class="ep-btn-delete-outline w-100 remove-session" style="height: 38px;" <?= $isApproved?'disabled':'' ?>>Remove</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="section-header">4. Media & Photos</div>
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label">Replace Event Logo</label>
                        <input type="file" name="event_logo" class="form-control" accept="image/*" style="padding: 9px 15px;" <?= $isApproved?'disabled':'' ?>>
                        <?php if (!empty($event['event_logo_path'])): ?>
                            <img src="<?= htmlspecialchars($event['event_logo_path']) ?>" alt="Logo" class="img-preview" style="height: 80px;">
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Upload/Replace Event Photo (Poster)</label>
                        <input type="file" name="event_photo" class="form-control" accept="image/*" style="padding: 9px 15px;">
                        <?php if (!empty($event['event_photo_path'])): ?>
                            <img src="<?= htmlspecialchars($event['event_photo_path']) ?>" alt="Event Photo" class="img-preview" style="height: 120px; aspect-ratio: 16/9; object-fit: cover;">
                        <?php else: ?>
                            <div class="form-text mt-2">No photo uploaded yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="d-flex mt-5 border-top pt-4" style="border-color: rgba(255,255,255,0.1) !important;">
                    <button type="submit" class="ep-btn-gold w-100 py-3" style="font-size: 1.15rem; border-radius: 12px; height: auto;" <?= $isApproved?'disabled style="background: rgba(255,255,255,0.1)!important; color: rgba(255,255,255,0.3)!important; cursor: not-allowed;"':'' ?>>
                        <?= $isApproved ? '🔒 Locked (Approved)' : '💾 Save Changes' ?>
                    </button>
                </div>
            </form>
        </div>
    </main>

<script>
(function(){
    const container = document.getElementById('sessions');
    const addBtn = document.getElementById('addSession');
    const readOnly = <?= $isApproved ? 'true' : 'false' ?>;

    function addSessionRow(){
        if(readOnly) return;
        const div = document.createElement('div');
        div.className = 'session-row dynamic-field';
        div.innerHTML = `
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Date</label>
                    <input type="date" name="session_date[]" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Start Time</label>
                    <input type="time" name="session_start[]" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Time</label>
                    <input type="time" name="session_end[]" class="form-control" required>
                </div>
                <div class="col-md-2 text-end">
                    <button type="button" class="ep-btn-delete-outline w-100 remove-session" style="height: 38px;">Remove</button>
                </div>
            </div>
        `;
        container.appendChild(div);
        div.querySelector('.remove-session').onclick = () => div.remove();
    }

    if(addBtn) addBtn.onclick = () => addSessionRow();

    // 绑定现有的 Remove 按钮
    document.querySelectorAll('.remove-session').forEach(btn => {
        if (!readOnly) {
            btn.onclick = function(){ this.closest('.session-row').remove(); };
        }
    });
})();
</script>
</body>
</html>