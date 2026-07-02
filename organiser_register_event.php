<?php
require_once "auth_guard.php";
require_role('organiser');
require_once "db_connection.php";

$msg = isset($_GET['msg']) ? urldecode($_GET['msg']) : '';
$err = isset($_GET['err']) ? urldecode($_GET['err']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register Event - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="Mstyle.css?v=10"> 
    <style>
        /* 🌟 黑金专属表单调优 */
        .req { color: #f87171; font-weight: bold; }
        
        /* 强制覆盖原本的白底，改用高级毛玻璃 */
        .form-glass-container {
            background: rgba(10, 31, 28, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(197, 160, 89, 0.3);
            border-radius: 16px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.6);
            padding: 40px;
            max-width: 900px;
            margin: 0 auto;
        }

        /* 标签文字强制显眼 */
        .form-label {
            color: rgba(255,255,255,0.9) !important;
            font-weight: 700;
            margin-bottom: 6px;
        }

        /* 小提示文字 */
        .form-text {
            color: rgba(255,255,255,0.5) !important;
            font-size: 0.85rem;
        }
        .form-text.text-danger {
            color: #fca5a5 !important; /* 柔和的警告红 */
        }

        /* 段落标题金黄化 */
        .section-header {
            color: var(--accent-gold);
            font-weight: 800;
            font-size: 1.3rem;
            border-bottom: 1px solid rgba(197, 160, 89, 0.3);
            padding-bottom: 10px;
            margin-bottom: 20px;
            margin-top: 30px;
        }

        /* 雷达系统黑金重塑 */
        .radar-box { 
            background: rgba(255, 255, 255, 0.03); 
            border: 1px dashed rgba(197, 160, 89, 0.5); 
            border-radius: 12px; 
            padding: 20px; 
            margin-top: 15px; 
            margin-bottom: 20px; 
        }
        .radar-title { color: var(--accent-gold); font-weight: 800; font-size: 1.1rem;}
        .radar-desc { color: rgba(255,255,255,0.6); font-size: 0.85rem; margin-bottom: 0; }
        
        /* 动态输入框动画 */
        .dynamic-field { display: none; animation: fadeIn 0.3s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-5px); } to { opacity: 1; transform: translateY(0); } }

        /* 🌟 修复：覆盖 Bootstrap 的按钮和输入框样式以防冲突，完美定制下拉箭头 */
        input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(1); cursor: pointer;}
        select.form-select { 
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23c5a059' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important; 
            background-repeat: no-repeat !important;
            background-position: right 15px center !important;
            background-size: 16px 12px !important;
            padding-right: 40px !important;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }
    </style>
</head>
<body class="page-dashboard">
    
    <header class="ep-navbar" role="banner">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="organiser_dashboard.php">
                <span class="ep-brand-dot"></span> Event Proposal
            </a>
            <nav class="ep-nav-links">
                <a class="ep-btn-outline" href="organiser_dashboard.php" style="border-radius: 8px; padding: 6px 16px;">&laquo; Back to Dashboard</a>
            </nav>
        </div>
    </header>

    <main class="ep-container py-5">
        <div class="form-glass-container">
            <h2 class="mb-4" style="color: #fff; font-weight: 900; font-size: 2.2rem; letter-spacing: -0.5px;">Organizer – <span style="color: var(--accent-gold);">Register Event</span></h2>

            <?php if ($msg): ?><div class="ep-alert ep-alert-success mb-4"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="ep-alert ep-alert-danger mb-4"><?= htmlspecialchars($err) ?></div><?php endif; ?>

            <form action="organiser_event_submit.php" method="post" enctype="multipart/form-data">
                
                <div class="section-header" style="margin-top: 0;">1. Event & Committee Details</div>
                
                <div class="row g-4">
                    <div class="col-md-12">
                        <label class="form-label">Event Name <span class="req">*</span></label>
                        <input type="text" name="event_name" class="form-control" placeholder="e.g. UTAR Cultural Night 2026" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Chairperson Name <span class="req">*</span></label>
                        <input type="text" name="chairperson" class="form-control" placeholder="e.g. John Doe" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Vice Chairperson Name(s)</label>
                        <input type="text" name="vice_chairperson" class="form-control" placeholder="e.g. Jane Smith">
                    </div>

                    <div class="col-md-8">
                        <label class="form-label">Venue (Location) <span class="req">*</span></label>
                        <input type="text" name="event_location" id="venue_input" class="form-control" placeholder="e.g. Dewan Tun Dr. Ling Liong Sik" required oninput="resetRadar()">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Targeted Participants <span class="req">*</span></label>
                        <input type="number" name="event_capacity" class="form-control" placeholder="e.g. 500" min="1" required>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Event Type (Ticketing) <span class="req">*</span></label>
                        <select name="is_paid" id="is_paid" class="form-select" required onchange="togglePaymentFields()">
                            <option value="0" style="color:#000;">🆓 Free Event</option>
                            <option value="1" style="color:#000;">💰 Paid Event (Requires Ticket / Fee)</option>
                        </select>
                    </div>

                    <div class="col-md-4 dynamic-field" id="price_container">
                        <label class="form-label">Ticket Price (RM) <span class="req">*</span></label>
                        <input type="number" name="ticket_price" id="ticket_price" class="form-control" placeholder="e.g. 15.00" step="0.01" min="0.01">
                    </div>
                    <div class="col-md-8 dynamic-field" id="qr_container">
                        <label class="form-label">Upload TnG/Bank QR Code (Image) <span class="req">*</span></label>
                        <input type="file" name="payment_qr" id="payment_qr" class="form-control" accept="image/*" style="padding: 9px 15px;">
                        <div class="form-text">Participants will scan this to pay via the system.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" id="start_date" class="form-control" required onchange="resetRadar()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" id="end_date" class="form-control" required onchange="resetRadar()">
                    </div>

                    <div class="col-12">
                        <div class="radar-box">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div>
                                    <div class="radar-title">📡 Venue Availability Radar</div>
                                    <p class="radar-desc">Check if the venue is free before submitting to avoid rejection.</p>
                                </div>
                                <button type="button" class="ep-btn-outline" style="border-radius: 8px; padding: 6px 16px;" onclick="checkVenueAvailability()">🔍 Check Availability</button>
                            </div>
                            <div id="radar_result" class="mt-3" style="font-weight: 700; font-size: 1rem;"></div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Event Info / Introduction <span class="req">*</span></label>
                        <textarea name="event_info" rows="5" class="form-control" required placeholder="Briefly introduce the event objectives, highlights, and rules..."></textarea>
                    </div>
                </div>

                <div class="section-header">2. Official Documents</div>
                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="form-label">Event Proposal (Word/PDF) <span class="req">*</span></label>
                        <input type="file" name="event_proposal" class="form-control" accept=".doc,.docx,.pdf" required style="padding: 9px 15px;">
                        <div class="form-text text-danger">Required for Staff Approval.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Sponsor Letter (Word/PDF) <span class="req">*</span></label>
                        <input type="file" name="sponsor_letter" class="form-control" accept=".doc,.docx,.pdf" required style="padding: 9px 15px;">
                        <div class="form-text text-danger">Staff will review and return this to you for fund-raising.</div>
                    </div>
                </div>

                <div class="section-header">3. Media</div>
                <div class="row g-4 mb-4">
                    <div class="col-md-12">
                        <label class="form-label">Event Cover / Banner Image</label>
                        <input type="file" name="event_logo" class="form-control" accept="image/*" style="padding: 9px 15px;">
                        <div class="form-text">This will be displayed in the Event Gallery. (Recommended aspect ratio 16:9)</div>
                    </div>
                </div>

                <div class="d-flex mt-5 border-top pt-4" style="border-color: rgba(255,255,255,0.1) !important;">
                    <button type="submit" id="submit-btn" class="ep-btn-gold w-100 py-3" style="font-size: 1.15rem; border-radius: 12px; height: auto;">✅ Submit for Approval</button>
                </div>
            </form>
        </div>
    </main>

<script>
function togglePaymentFields() {
    let isPaid = document.getElementById('is_paid').value;
    let priceContainer = document.getElementById('price_container');
    let qrContainer = document.getElementById('qr_container');
    
    let priceInput = document.getElementById('ticket_price');
    let qrInput = document.getElementById('payment_qr');

    if (isPaid === '1') {
        priceContainer.style.display = 'block';
        qrContainer.style.display = 'block';
        priceInput.required = true;
        qrInput.required = true; 
    } else {
        priceContainer.style.display = 'none';
        qrContainer.style.display = 'none';
        priceInput.required = false;
        qrInput.required = false;
        priceInput.value = ''; 
        qrInput.value = ''; 
    }
}

function resetRadar() {
    document.getElementById('radar_result').innerHTML = '';
    let btn = document.getElementById('submit-btn');
    btn.disabled = false;
    btn.innerHTML = '✅ Submit for Approval';
    btn.className = 'ep-btn-gold w-100 py-3'; 
    btn.style.cursor = 'pointer';
}

function checkVenueAvailability() {
    let venue = document.getElementById('venue_input').value;
    let startDate = document.getElementById('start_date').value;
    let endDate = document.getElementById('end_date').value;
    let resultBox = document.getElementById('radar_result');
    let submitBtn = document.getElementById('submit-btn');

    if (!venue || !startDate || !endDate) return;

    if (endDate < startDate) {
        resultBox.innerHTML = '<span style="color: #f87171;">⚠️ End Date cannot be earlier than Start Date.</span>';
        submitBtn.disabled = true;
        return;
    }

    resultBox.innerHTML = '<span style="color: #60a5fa;">⏳ Scanning database...</span>';

    fetch('action_check_venue.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `venue=${encodeURIComponent(venue)}&start_date=${encodeURIComponent(startDate)}&end_date=${encodeURIComponent(endDate)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'clear') {
            resultBox.innerHTML = `<span style="color: #34d399;">✅ ${data.message}</span>`;
            submitBtn.disabled = false;
            submitBtn.innerHTML = '✅ Submit for Approval';
            submitBtn.className = 'ep-btn-gold w-100 py-3';
            submitBtn.style.cursor = 'pointer';
        } else if (data.status === 'warning') {
            resultBox.innerHTML = `<span style="color: #fbbf24;">⚠️ ${data.message}</span>`;
            submitBtn.disabled = false; 
            submitBtn.innerHTML = '⚡ Submit anyway (Compete for Venue)';
            submitBtn.style.background = '#fbbf24';
            submitBtn.style.color = '#000';
            submitBtn.style.cursor = 'pointer';
        } else if (data.status === 'locked') {
            resultBox.innerHTML = `<span style="color: #f87171;">🚫 ${data.message}</span>`;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '🔒 Locked (Venue Clash Detected)';
            submitBtn.style.background = 'rgba(255,255,255,0.1)';
            submitBtn.style.color = 'rgba(255,255,255,0.3)';
            submitBtn.style.cursor = 'not-allowed';
        }
    });
}
</script>
</body>
</html>