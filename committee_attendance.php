<?php
session_start();
require_once "db_connection.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;
$current_user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'];

if ($event_id <= 0) {
    echo "Invalid Event ID.";
    exit();
}

// 门禁系统
$is_authorized = false;
if ($role === 'staff') {
    $is_authorized = true; 
} elseif ($role === 'organiser') {
    $check_org = $conn->prepare("SELECT id FROM events WHERE id = ? AND organiser_id = ?");
    $check_org->bind_param("ii", $event_id, $current_user_id);
    $check_org->execute();
    if ($check_org->get_result()->num_rows > 0) $is_authorized = true;
}

if (!$is_authorized) {
    $check_com = $conn->prepare("SELECT id FROM event_committees WHERE event_id = ? AND user_id = ?");
    $check_com->bind_param("ii", $event_id, $current_user_id);
    $check_com->execute();
    if ($check_com->get_result()->num_rows > 0) $is_authorized = true;
}

if (!$is_authorized) die("Access Denied! You are not an appointed committee member for this event.");

$back_url = "index.php"; 
if ($role === 'staff') $back_url = "staff_dashboard.php";
elseif ($role === 'organiser') $back_url = "organiser_dashboard.php";
else $back_url = "committee_dashboard.php";

$ev_sql = "SELECT event_name FROM events WHERE id = ?";
$stmt = $conn->prepare($ev_sql);
$stmt->bind_param("i", $event_id);
$stmt->execute();
$event_name = ($row = $stmt->get_result()->fetch_assoc()) ? $row['event_name'] : "Unknown Event";
$stmt->close();

// 🌟 核心升级：抓取 payment_receipt_path 和 payment_status
// 排序逻辑：先把 pending（需要审核的）排在最前面，然后是没签到的，最后是已签到的
$sql = "SELECT id, full_name, student_id, utar_email, is_present, payment_receipt_path, payment_status 
        FROM event_registrations 
        WHERE event_id = ? 
        ORDER BY 
            CASE WHEN payment_status = 'pending' THEN 0 ELSE 1 END,
            is_present ASC, 
            full_name ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $event_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance - <?= htmlspecialchars($event_name) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="Mstyle.css?v=8"> <style>
        /* 🌟 黑金专属高亮逻辑 */
        .participant-card { transition: 0.3s; background: rgba(10, 31, 28, 0.6) !important; border: 1px solid rgba(197, 160, 89, 0.3) !important; }
        
        .attended-row { border-left: 5px solid #10b981 !important; background: rgba(16, 185, 129, 0.05) !important; opacity: 0.7;}
        .pending-row { border-left: 5px solid #fbbf24 !important; background: rgba(245, 158, 11, 0.08) !important; box-shadow: 0 0 15px rgba(245, 158, 11, 0.1) !important;}
        
        .attendance-btn { padding: 8px 16px; font-size: 0.9rem; font-weight: 800; border-radius: 8px; border: none; cursor: pointer; transition: 0.2s; white-space: nowrap; }
        
        /* 检查按钮 (绿色) */
        .btn-mark { background: #10b981; color: white; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3); }
        .btn-mark:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(16, 185, 129, 0.4); }
        
        /* 验证按钮 (金色) */
        .btn-verify { background: rgba(197, 160, 89, 0.1); border: 1px solid var(--accent-gold); color: var(--accent-gold); }
        .btn-verify:hover { background: rgba(197, 160, 89, 0.2); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(197, 160, 89, 0.2); }
        
        /* 被封锁按钮 */
        .btn-blocked { background: rgba(255, 255, 255, 0.05) !important; color: rgba(255, 255, 255, 0.3) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; cursor: not-allowed; box-shadow: none !important;}
        
        /* 状态徽章 */
        .badge-success { background: rgba(16, 185, 129, 0.15); color: #34d399; padding: 4px 10px; border-radius: 8px; font-weight: 800; font-size: 0.8rem; border: 1px solid rgba(16, 185, 129, 0.4); display: inline-block; }
        .badge-warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; padding: 4px 10px; border-radius: 8px; font-weight: 800; font-size: 0.8rem; border: 1px solid rgba(245, 158, 11, 0.4); display: inline-block; }
        .badge-danger { background: rgba(239, 68, 68, 0.15); color: #f87171; padding: 4px 10px; border-radius: 8px; font-weight: 800; font-size: 0.8rem; border: 1px solid rgba(239, 68, 68, 0.4); display: inline-block; }
        
        /* 搜索框深色化 */
        .search-container { position: sticky; top: 0; background: var(--dark-green); padding: 15px 0; z-index: 10; margin-bottom: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .search-input { width: 100%; padding: 14px 20px; border-radius: 12px; border: 1px solid rgba(255, 255, 255, 0.2); font-size: 1rem; outline: none; background: rgba(255, 255, 255, 0.05); color: #fff; transition: 0.3s; }
        .search-input:focus { border-color: var(--accent-gold); box-shadow: 0 0 15px rgba(197, 160, 89, 0.2); background: rgba(255, 255, 255, 0.1); }
        .search-input::placeholder { color: rgba(255, 255, 255, 0.4); }

        /* 模态框玻璃化 */
        .glass-modal {
            background: #0f1715 !important;
            border: 1px solid var(--accent-gold) !important;
            color: #fff !important;
            box-shadow: 0 20px 50px rgba(0,0,0,0.8) !important;
        }
    </style>
</head>
<body class="page-dashboard">

    <header class="ep-navbar" role="banner">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="<?= $back_url ?>">
                <span class="ep-brand-dot" aria-hidden="true"></span> EPMS Attendance System
            </a>
            <nav class="ep-nav-links">
                <a class="ep-btn-outline" href="<?= $back_url ?>" style="border-radius: 8px; padding: 6px 15px;">&laquo; Exit Attendance System</a>
            </nav>
        </div>
    </header>

    <main class="ep-container py-4">
        <div style="max-width: 800px; margin: 0 auto;">
            
            <section class="ep-hero" style="padding-bottom: 15px; text-align: left;">
                <h1 class="ep-hero-title" style="color: #fff; font-size: 2.2rem; font-weight: 900; margin-bottom: 5px;">Attendance System</h1>
                <p class="ep-hero-sub" style="margin: 0; font-size: 1.1rem; color: rgba(255,255,255,0.7);">Event: <strong style="color: var(--accent-gold);"><?= htmlspecialchars($event_name) ?></strong></p>
            </section>

            <div class="ep-list-container">
                <?php if ($result->num_rows > 0): ?>
                    
                    <div class="search-container">
                        <input type="text" id="searchInput" class="search-input" placeholder="🔍 Search by Name, Student ID, or Email..." onkeyup="filterParticipants()">
                    </div>

                    <div id="participant-list">
                        <?php while($row = $result->fetch_assoc()): 
                            // 判断行的高亮颜色
                            $rowClass = '';
                            if ($row['is_present']) $rowClass = 'attended-row';
                            elseif ($row['payment_status'] === 'pending') $rowClass = 'pending-row';
                        ?>
                            <article class="ep-row-card participant-card <?= $rowClass ?>" id="row-<?= $row['id'] ?>" style="padding: 20px; align-items: center; flex-direction: row; justify-content: space-between; gap: 15px;">
                                <div>
                                    <h3 class="participant-name" style="margin: 0 0 6px 0; font-size: 1.2rem; color: #fff; font-weight: 800;">
                                        <?= htmlspecialchars($row['full_name']) ?>
                                    </h3>
                                    <div class="participant-info" style="font-size: 0.9rem; color: rgba(255,255,255,0.6); margin-bottom: 10px;">
                                        <span style="color: var(--accent-gold);">🆔</span> <?= htmlspecialchars($row['student_id']) ?> &nbsp;|&nbsp; <span style="color: var(--accent-gold);">✉️</span> <?= htmlspecialchars($row['utar_email']) ?>
                                    </div>
                                    
                                    <div id="payment-badge-<?= $row['id'] ?>">
                                        <?php if ($row['payment_status'] === 'pending'): ?>
                                            <span class="badge-warning">⏳ Payment Pending Verification</span>
                                        <?php elseif ($row['payment_status'] === 'verified'): ?>
                                            <span class="badge-success">💳 Payment Verified</span>
                                        <?php elseif ($row['payment_status'] === 'rejected'): ?>
                                            <span class="badge-danger">❌ Payment Rejected</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div id="action-box-<?= $row['id'] ?>" style="display: flex; gap: 10px; flex-shrink: 0;">
                                    <?php if ($row['is_present']): ?>
                                        <span class="badge-success" style="padding: 10px 16px; font-size: 0.95rem; border: none; background: transparent;"><span style="font-size: 1.2rem;">✅</span> Checked-in</span>
                                    <?php else: ?>
                                        
                                        <?php if ($row['payment_status'] === 'pending'): ?>
                                            <button class="attendance-btn btn-verify" onclick="openReceiptModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['payment_receipt_path']) ?>', '<?= addslashes(htmlspecialchars($row['full_name'])) ?>')">📄 View Receipt</button>
                                        
                                        <?php elseif ($row['payment_status'] === 'rejected'): ?>
                                            <button class="attendance-btn btn-blocked" disabled>🔒 Blocked</button>
                                        
                                        <?php else: ?>
                                            <button class="attendance-btn btn-mark" onclick="markAttendance(<?= $row['id'] ?>)">Check-in Now</button>
                                        <?php endif; ?>

                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endwhile; ?>
                    </div>
                    
                    <div id="no-result-msg" style="display: none; background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.1); text-align: center; color: rgba(255,255,255,0.5); padding: 40px; border-radius: 12px; margin-top: 20px;">
                        <span style="font-size: 2rem; display: block; margin-bottom: 10px;">🔍</span> No participants match your search.
                    </div>

                <?php else: ?>
                    <div style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.1); text-align: center; color: rgba(255,255,255,0.5); padding: 50px; border-radius: 12px; margin-top: 20px;">
                        <span style="font-size: 2.5rem; display: block; margin-bottom: 10px; opacity: 0.8;">📭</span>
                        <h4 style="color: #fff; font-weight: bold;">No participants registered yet.</h4>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <div class="ep-modal-overlay" id="receiptModal" onclick="closeReceiptModal(event)">
        <div class="ep-modal-box glass-modal" style="max-width: 500px; text-align: center;">
            <button class="ep-modal-close" onclick="closeReceiptModal(event, true)" style="background: rgba(197, 160, 89, 0.2); color: var(--accent-gold); border: none;">&times;</button>
            <div class="ep-modal-body" style="padding: 40px 30px;">
                <h3 style="color: var(--accent-gold); margin-bottom: 8px; font-weight: 900; font-size: 1.6rem;">Payment Verification</h3>
                <p style="color: rgba(255,255,255,0.6); margin-bottom: 25px; font-size: 1.05rem;">Participant: <strong id="modal-participant-name" style="color: #fff;">Name</strong></p>
                
                <div style="background: rgba(255,255,255,0.02); padding: 15px; border-radius: 12px; border: 1px dashed rgba(197, 160, 89, 0.4); margin-bottom: 30px;">
                    <img id="modal-receipt-img" src="" alt="Receipt" style="max-width: 100%; max-height: 45vh; border-radius: 8px; border: 2px solid rgba(255,255,255,0.1);">
                </div>
                
                <div style="display: flex; gap: 15px;">
                    <button class="attendance-btn" style="flex: 1; background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.4); color: #f87171; height: 48px;" onclick="verifyPayment('reject')">❌ Reject</button>
                    <button class="attendance-btn" style="flex: 1; background: #10b981; border: none; color: #fff; height: 48px; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);" onclick="verifyPayment('verify')">✅ Approve</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    let currentVerifyRegId = null;

    // 搜索过滤逻辑
    function filterParticipants() {
        let input = document.getElementById('searchInput');
        let filter = input.value.toLowerCase();
        let cards = document.querySelectorAll('.participant-card');
        let visibleCount = 0;

        cards.forEach(card => {
            let textContent = card.innerText.toLowerCase();
            if (textContent.includes(filter)) {
                card.style.display = "flex"; 
                visibleCount++;
            } else {
                card.style.display = "none";
            }
        });

        document.getElementById('no-result-msg').style.display = (visibleCount === 0 && cards.length > 0) ? "block" : "none";
    }

    // 签到逻辑
    function markAttendance(regId) {
        if(!confirm("Confirm check-in for this participant?")) return;

        fetch('action_mark_attendance.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'reg_id=' + regId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                let actionBox = document.getElementById('action-box-' + regId);
                actionBox.innerHTML = '<span class="badge-success" style="padding: 10px 16px; font-size: 0.95rem; border: none; background: transparent;"><span style="font-size: 1.2rem;">✅</span> Checked-in</span>';
                
                let row = document.getElementById('row-' + regId);
                row.classList.remove('pending-row');
                row.classList.add('attended-row');
                
                document.getElementById('searchInput').value = '';
                filterParticipants(); 
            } else {
                alert("Error: " + data.message);
            }
        })
        .catch(error => { console.error('Error:', error); });
    }

    // 🌟 财务审核弹窗逻辑
    function openReceiptModal(regId, imgPath, participantName) {
        currentVerifyRegId = regId;
        document.getElementById('modal-participant-name').innerText = participantName;
        
        let imgTag = document.getElementById('modal-receipt-img');
        if (imgPath.endsWith('.pdf')) {
            imgTag.outerHTML = `<a id="modal-receipt-img" href="${imgPath}" target="_blank" style="display:block; padding: 25px; font-weight:800; color: var(--accent-gold); border: 1px solid var(--accent-gold); border-radius: 8px; text-decoration: none;">📄 Click here to view PDF receipt</a>`;
        } else {
            imgTag.src = imgPath;
        }

        document.body.style.overflow = 'hidden'; 
        document.getElementById('receiptModal').classList.add('show');
    }

    function closeReceiptModal(event, force = false) {
        if (force || event.target.id === 'receiptModal') {
            document.getElementById('receiptModal').classList.remove('show');
            document.body.style.overflow = 'auto'; 
            currentVerifyRegId = null;
        }
    }

    function verifyPayment(action) {
        if (!currentVerifyRegId) return;
        if (!confirm(`Are you sure you want to ${action.toUpperCase()} this payment?`)) return;

        fetch('action_verify_payment.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `reg_id=${currentVerifyRegId}&action=${action}`
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                let badgeBox = document.getElementById('payment-badge-' + currentVerifyRegId);
                let actionBox = document.getElementById('action-box-' + currentVerifyRegId);
                let row = document.getElementById('row-' + currentVerifyRegId);
                
                if (data.new_status === 'verified') {
                    // 审核通过，解封 Check-in 按钮！
                    badgeBox.innerHTML = '<span class="badge-success">💳 Payment Verified</span>';
                    actionBox.innerHTML = `<button class="attendance-btn btn-mark" onclick="markAttendance(${currentVerifyRegId})">Check-in Now</button>`;
                    row.classList.remove('pending-row');
                } else {
                    // 审核拒绝，死锁！
                    badgeBox.innerHTML = '<span class="badge-danger">❌ Payment Rejected</span>';
                    actionBox.innerHTML = '<button class="attendance-btn btn-blocked" disabled>🔒 Blocked</button>';
                    row.classList.remove('pending-row');
                }
                
                closeReceiptModal(null, true);
            } else {
                alert("Error: " + data.message);
            }
        })
        .catch(error => { console.error('Error:', error); });
    }
    </script>
</body>
</html>