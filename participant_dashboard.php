<?php
require_once "auth_guard.php";
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
require_once "db_connection.php";

$current_role = $_SESSION['role'] ?? 'participant';
$user_id = (int)$_SESSION['user_id'];
$is_committee = false;

$user_sql = "SELECT username, profile_photo_path FROM users WHERE id = ?";
$u_stmt = $conn->prepare($user_sql);
$u_stmt->bind_param("i", $user_id);
$u_stmt->execute();
$user_info = $u_stmt->get_result()->fetch_assoc();
$u_stmt->close();

$profile_pic = !empty($user_info['profile_photo_path']) ? $user_info['profile_photo_path'] : 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iI2M1YTA1OSI+PHBhdGggZD0iTTEyIDEyYzIuNzYxIDAgNS0yLjY4NiA1LTZzLTIuMjM5LTYtNS02LTUgMi42ODYtNSA2IDIuMjM5IDYgNSA2em0wIDJjLTQuNDE4IDAtOCAzLjEzNC04IDd2MWgxNnYtMWMwLTMuODY2LTMuNTgyLTctOC03eiIvPjwvc3ZnPg==';
$display_username = htmlspecialchars($user_info['username'] ?? 'User');

if ($current_role === 'participant') {
    $check_com = $conn->prepare("SELECT id FROM event_committees WHERE user_id = ? LIMIT 1");
    $check_com->bind_param("i", $user_id);
    $check_com->execute();
    if ($check_com->get_result()->num_rows > 0) $is_committee = true;
    $check_com->close();
}
$display_role = $current_role === 'staff' ? 'Staff' : ($current_role === 'organiser' ? 'Organiser' : ($is_committee ? 'Committee' : 'Participant'));

$reminder_sql = "SELECT e.event_name, e.event_location FROM event_registrations r JOIN events e ON r.event_id = e.id WHERE r.participant_id = ? AND e.start_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND r.payment_status IN ('not_required', 'verified')";
$stmt_rem = $conn->prepare($reminder_sql);
$stmt_rem->bind_param("i", $user_id);
$stmt_rem->execute();
$reminders = $stmt_rem->get_result();
$stmt_rem->close();

$sql = "SELECT e.*, u.full_name AS organiser, u.contact_number AS org_contact FROM events e JOIN users u ON e.organiser_id = u.id WHERE e.status = 'approved' ORDER BY e.start_date DESC";
$result = $conn->query($sql);
$all_events = [];
if ($result) { while ($row = $result->fetch_assoc()) { $all_events[] = $row; } }

function date_range_text($row) {
    $start = !empty($row['start_date']) && $row['start_date'] !== '0000-00-00' ? $row['start_date'] : '';
    $end = !empty($row['end_date']) && $row['end_date'] !== '0000-00-00' ? $row['end_date'] : '';
    return ($start && $end) ? "$start ~ $end" : ($start ?: "TBA");
}
function format_wa($phone) {
    $clean = preg_replace('/[^0-9]/', '', $phone);
    return (strpos($clean, '0') === 0) ? '6' . $clean : $clean;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Discover Events - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="Mstyle.css?v=5">
    <style>
        /* 专属组件样式 */
        .search-container { max-width: 800px; margin: 30px auto; position: relative; }
        .search-bar { width: 100%; background: rgba(255,255,255,0.05); border: 1px solid rgba(197,160,89,0.3); color: white; border-radius: 50px; padding: 15px 25px 15px 50px; outline: none; transition: 0.3s; font-size: 1.1rem; }
        .search-bar:focus { border-color: var(--accent-gold); background: rgba(255,255,255,0.1); box-shadow: 0 0 20px rgba(197,160,89,0.2); }
        .search-icon { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: var(--accent-gold); font-size: 1.2rem; }
        
        .reminder-card { background: rgba(197,160,89,0.1); border: 1px solid var(--accent-gold); max-width: 800px; margin: 0 auto 30px; padding: 15px 20px; display: flex; gap: 15px; align-items: center; border-radius: 12px; }
        @keyframes shake { 0%, 100% { transform: rotate(0deg); } 25% { transform: rotate(-15deg); } 50% { transform: rotate(15deg); } 75% { transform: rotate(-15deg); } }
        
        .ep-profile-dropdown-container { position: relative; display: inline-block; margin-left: 10px; }
        .ep-profile-dropdown { display: none; position: absolute; right: 0; top: 40px; width: 220px; border-radius: 12px; z-index: 100; padding: 15px 0; }
        .ep-profile-dropdown.show { display: flex; flex-direction: column; }
        
        .fb-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.8); z-index: 9998; backdrop-filter: blur(5px); }
        .fb-panel { display: none; position: fixed; top: 0; right: -400px; bottom: 0; width: 100%; max-width: 400px; z-index: 9999; padding: 30px; transition: right 0.3s; overflow-y: auto; }
        .fb-panel.show { right: 0; display: block; }
        .fb-overlay.show { display: block; }
        .star-rating-group { display: flex; flex-direction: row-reverse; justify-content: flex-end; font-size: 2.5rem; }
        .star-rating-group input { display: none; }
        .star-rating-group label { color: rgba(255,255,255,0.2); cursor: pointer; }
        .star-rating-group label:hover, .star-rating-group label:hover ~ label, .star-rating-group input:checked ~ label { color: var(--accent-gold); }

        /* 🌟 为弹窗 (Modal) 量身定制的高级按钮系统 */
        .modal-btn-group {
            display: flex; flex-wrap: wrap; gap: 12px; 
            margin-top: 30px; padding-top: 25px; 
            border-top: 1px dashed rgba(255,255,255,0.15);
        }
        .btn-modal {
            flex: 1; min-width: 140px; height: 48px; /* 强制统一高度 */
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 10px; font-size: 0.95rem; font-weight: 800;
            text-decoration: none; cursor: pointer; transition: all 0.2s ease;
            border: 1px solid transparent; white-space: nowrap;
        }
        .btn-reg { background: var(--accent-gold); color: #000 !important; box-shadow: 0 4px 15px rgba(197, 160, 89, 0.3); }
        .btn-reg:hover { background: #d4b572; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(197, 160, 89, 0.4); }
        
        .btn-fb { background: rgba(197, 160, 89, 0.1); color: var(--accent-gold) !important; border-color: rgba(197, 160, 89, 0.3); }
        .btn-fb:hover { background: rgba(197, 160, 89, 0.2); transform: translateY(-2px); }
        
        .btn-wa { background: #25D366; color: #fff !important; box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3); }
        .btn-wa:hover { background: #20b858; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(37, 211, 102, 0.4); }
    </style>
</head>
<body class="page-dashboard">

    <header class="ep-navbar">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="participant_dashboard.php"><span class="ep-brand-dot"></span> Participant Dashboard</a>
            <nav class="ep-nav-links">
                <?php if ($current_role === 'staff'): ?><a class="ep-link" href="staff_dashboard.php">Staff Space</a>
                <?php elseif ($current_role === 'organiser'): ?><a class="ep-link" href="organiser_dashboard.php">Organiser Space</a>
                <?php elseif ($is_committee): ?><a class="ep-link" href="committee_dashboard.php">Committee Space</a>
                <?php endif; ?>

                <div class="ep-profile-dropdown-container">
                    <button class="ep-btn-outline" onclick="toggleProfileDropdown(event)" style="padding:5px 15px; border-radius:20px; border:1px solid var(--accent-gold); color:var(--accent-gold); display:flex; align-items:center; gap:8px;">
                        <img src="<?= $profile_pic ?>" style="width:24px; height:24px; border-radius:50%; object-fit:cover;">
                        <?= $display_username ?> ▾
                    </button>
                    <div id="profileDropdown" class="ep-modal-box ep-profile-dropdown">
                        <div style="text-align:center; padding-bottom:15px; border-bottom:1px solid rgba(255,255,255,0.1);">
                            <img src="<?= $profile_pic ?>" style="width:60px; height:60px; border-radius:50%; margin-bottom:10px; border:2px solid var(--accent-gold); object-fit:cover;">
                            <div style="font-weight:bold; color:var(--accent-gold);"><?= $display_username ?></div>
                            <small style="color:rgba(255,255,255,0.5);"><?= $display_role ?></small>
                        </div>
                        <a href="user_profile.php" style="display:block; padding:10px 20px; text-decoration:none; color:#fff;">⚙️ Settings</a>
                        <a href="logout.php" style="display:block; padding:10px 20px; text-decoration:none; color:#f87171; border-top:1px solid rgba(255,255,255,0.1);">🚪 Sign out</a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <main class="ep-container py-4">
        <?php while($rem = $reminders->fetch_assoc()): ?>
            <div class="reminder-card">
                <div style="font-size:2rem; animation: shake 2s infinite;">🔔</div>
                <div><strong style="color: var(--accent-gold);">Reminder:</strong> Your event <u><?= htmlspecialchars($rem['event_name']) ?></u> is happening TOMORROW!</div>
            </div>
        <?php endwhile; ?>

        <div class="search-container">
            <span class="search-icon">🔍</span>
            <input type="text" id="searchInput" class="search-bar" placeholder="Search by event name, location or organiser..." onkeyup="filterEvents()">
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2" style="border-color: rgba(255,255,255,0.1)!important;">
            <h2 class="ep-hero-title m-0">Available <span style="color:var(--accent-gold);">Events</span></h2>
            <span id="res-count" style="color:rgba(255,255,255,0.5);">Showing all events</span>
        </div>

        <div class="ep-gallery-grid" id="gallery">
            <?php foreach ($all_events as $row): 
                $img = !empty($row['event_photo_path']) ? $row['event_photo_path'] : ($row['event_logo_path'] ?: 'images/placeholder.png');
                $wa_link = format_wa($row['org_contact']) ? "https://wa.me/".format_wa($row['org_contact'])."?text=".rawurlencode("Hi! I have questions about [".$row['event_name']."]") : "";
                $data = [
                    'id'=>$row['id'], 'name'=>$row['event_name'], 'org'=>$row['organiser'], 'img'=>$img,
                    'date'=>date_range_text($row), 'loc'=>$row['event_location'], 'cap'=>$row['event_capacity'].' Pax',
                    'info'=>nl2br(htmlspecialchars($row['event_info'])), 'wa'=>$wa_link
                ];
            ?>
                <article class="ep-gallery-card" data-search="<?= strtolower($row['event_name'].' '.$row['event_location'].' '.$row['organiser']) ?>" onclick='openModal(<?= json_encode($data) ?>)'>
                    <div class="ep-gallery-img-wrap"><img src="<?= $img ?>"></div>
                    <div class="ep-gallery-info">
                        <h3><?= htmlspecialchars($row['event_name']) ?></h3>
                        <p>👤 <?= htmlspecialchars($row['organiser']) ?> &nbsp;|&nbsp; 📍 <?= htmlspecialchars($row['event_location']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </main>

    <div class="ep-modal-overlay" id="eventModal" onclick="closeModal(event)">
        <div class="ep-modal-box">
            <button class="ep-modal-close" onclick="closeModal(event, true)" style="background: rgba(197, 160, 89, 0.2); color: var(--accent-gold); border: none;">&times;</button>
            <div class="ep-modal-hero"><img id="m-img" src=""></div>
            
            <div class="ep-modal-body" style="padding: 40px;">
                <h2 id="m-name" class="ep-modal-title" style="color: var(--accent-gold); font-size: 2.2rem; line-height: 1.2; margin-bottom: 5px;"></h2>
                <p id="m-org" style="color:rgba(255,255,255,0.6); margin-bottom: 25px; font-weight: 600; font-size: 1.05rem;"></p>
                
                <div class="ep-modal-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; background: rgba(255,255,255,0.03); padding: 20px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1); margin-bottom: 25px;">
                    <div>
                        <span style="color: var(--accent-gold); font-size: 0.8rem; text-transform: uppercase; font-weight: bold; margin-bottom: 4px; display: block;">📅 Date</span>
                        <strong id="m-date" style="color: #fff; font-size: 1.05rem;"></strong>
                    </div>
                    <div>
                        <span style="color: var(--accent-gold); font-size: 0.8rem; text-transform: uppercase; font-weight: bold; margin-bottom: 4px; display: block;">📍 Venue</span>
                        <strong id="m-loc" style="color: #fff; font-size: 1.05rem;"></strong>
                    </div>
                </div>
                
                <h3 style="color: #fff; font-size: 1.25rem; margin-bottom: 12px; font-weight: 800;">About the Event</h3>
                <p id="m-info" style="line-height:1.7; color:rgba(255,255,255,0.75); font-size: 0.95rem;"></p>
                
                <div class="modal-btn-group">
                    <a id="m-reg-btn" class="btn-modal btn-reg">📝 Register Now</a>
                    <button onclick="triggerFeedback()" class="btn-modal btn-fb">💡 Give Feedback</button>
                    <a id="m-wa-btn" target="_blank" class="btn-modal btn-wa" style="display:none;">💬 WhatsApp</a>
                </div>
            </div>
        </div>
    </div>

    <div class="fb-overlay" id="fb-overlay" onclick="closeFeedback()"></div>
    <div class="fb-panel" id="fb-panel">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="m-0">Submit Feedback</h3>
            <button onclick="closeFeedback()" style="background:none; border:none; color:var(--accent-gold); font-size:1.5rem; cursor:pointer;">&times;</button>
        </div>
        <p id="fb-event-name" style="color:var(--accent-gold); border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:10px;"></p>
        <form action="participant_feedback_submit.php" method="POST">
            <input type="hidden" name="event_id" id="fb-event-id">
            <label style="display:block; margin-bottom:10px; color:rgba(255,255,255,0.8);">Rating:</label>
            <div class="star-rating-group">
                <?php for($i=5;$i>=1;$i--): ?>
                    <input type="radio" id="s<?=$i?>" name="rating" value="<?=$i?>" required><label for="s<?=$i?>">★</label>
                <?php endfor; ?>
            </div>
            <textarea name="message" rows="5" style="width:100%; border-radius:10px; padding:15px; margin:20px 0; background:rgba(255,255,255,0.05); color:#fff; border:1px solid rgba(255,255,255,0.2); outline:none;" placeholder="What did you like?" required></textarea>
            <button type="submit" class="ep-btn-gold" style="width:100%; padding: 12px; border-radius: 10px;">Submit</button>
        </form>
    </div>

    <script>
        function filterEvents() {
            const query = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.ep-gallery-card');
            let count = 0;
            cards.forEach(c => {
                if(c.dataset.search.includes(query)) { c.style.display = 'block'; count++; }
                else { c.style.display = 'none'; }
            });
            document.getElementById('res-count').innerText = query ? `Found ${count} events` : "Showing all events";
        }

        function openModal(d) {
            document.getElementById('m-img').src = d.img;
            document.getElementById('m-name').innerText = d.name;
            document.getElementById('m-org').innerText = "By " + d.org;
            document.getElementById('m-date').innerText = d.date;
            document.getElementById('m-loc').innerText = d.loc;
            document.getElementById('m-info').innerHTML = d.info;
            document.getElementById('m-reg-btn').href = 'participant_register_form.php?event_id=' + d.id;
            
            const waBtn = document.getElementById('m-wa-btn');
            if(d.wa) { waBtn.href = d.wa; waBtn.style.display = 'inline-flex'; } 
            else { waBtn.style.display = 'none'; }

            document.getElementById('fb-event-id').value = d.id;
            document.getElementById('fb-event-name').innerText = d.name;
            document.getElementById('eventModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(e, force=false) {
            if(force || e.target.id==='eventModal') {
                document.getElementById('eventModal').classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        }

        function triggerFeedback() {
            document.getElementById('eventModal').classList.remove('show');
            document.getElementById('fb-overlay').classList.add('show');
            document.getElementById('fb-panel').classList.add('show');
        }

        function closeFeedback() {
            document.getElementById('fb-overlay').classList.remove('show');
            document.getElementById('fb-panel').classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        function toggleProfileDropdown(e) {
            e.stopPropagation();
            document.getElementById('profileDropdown').classList.toggle('show');
        }
        window.onclick = () => document.getElementById('profileDropdown').classList.remove('show');
    </script>
</body>
</html>