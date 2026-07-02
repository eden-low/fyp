<?php
require_once "auth_guard.php";
require_role('organiser');
require_once "db_connection.php";

$organiser_id = (int)$_SESSION['user_id'];

// 🌟 获取用户的个人信息和头像路径
$user_sql = "SELECT username, profile_photo_path FROM users WHERE id = ?";
$u_stmt = $conn->prepare($user_sql);
$u_stmt->bind_param("i", $organiser_id);
$u_stmt->execute();
$user_info = $u_stmt->get_result()->fetch_assoc();
$u_stmt->close();

$profile_pic = !empty($user_info['profile_photo_path']) ? $user_info['profile_photo_path'] : 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iI2M1YTA1OSI+PHBhdGggZD0iTTEyIDEyYzIuNzYxIDAgNS0yLjY4NiA1LTZzLTIuMjM5LTYtNS02LTUgMi42ODYtNSA2IDIuMjM5IDYgNSA2em0wIDJjLTQuNDE4IDAtOCAzLjEzNC04IDd2MWgxNnYtMWMwLTMuODY2LTMuNTgyLTctOC03eiIvPjwvc3ZnPg==';
$display_username = htmlspecialchars($user_info['username'] ?? 'User');

// 1. 获取【我自己的活动】
$sql_mine = "SELECT * FROM events WHERE organiser_id = ? ORDER BY created_at DESC";
$stmt_mine = $conn->prepare($sql_mine);
$stmt_mine->bind_param("i", $organiser_id);
$stmt_mine->execute();
$result_mine = $stmt_mine->get_result();

// 2. 获取【别人委派我做 Committee 的活动】
$sql_helping = "SELECT e.*, u.full_name AS lead_organiser 
                FROM event_committees c
                JOIN events e ON c.event_id = e.id
                JOIN users u ON e.organiser_id = u.id
                WHERE c.user_id = ? AND e.status = 'approved'
                ORDER BY e.start_date DESC";
$stmt_helping = $conn->prepare($sql_helping);
$stmt_helping->bind_param("i", $organiser_id);
$stmt_helping->execute();
$result_helping = $stmt_helping->get_result();

// 3. 获取【其他 Organiser 的活动 (Explore)】
$sql_others = "SELECT e.*, u.full_name AS organiser_name 
               FROM events e 
               JOIN users u ON e.organiser_id = u.id 
               WHERE e.status = 'approved' AND e.organiser_id != ? 
               ORDER BY e.start_date DESC, e.event_date DESC";
$stmt_others = $conn->prepare($sql_others);
$stmt_others->bind_param("i", $organiser_id);
$stmt_others->execute();
$result_others = $stmt_others->get_result();

function date_range_text($row) {
    $start = !empty($row['start_date']) && $row['start_date'] !== '0000-00-00' ? $row['start_date'] : '';
    $end = !empty($row['end_date']) && $row['end_date'] !== '0000-00-00' ? $row['end_date'] : '';
    if ($start && $end) return htmlspecialchars($start) . " ~ " . htmlspecialchars($end);
    if ($start) return htmlspecialchars($start); 
    if (!empty($row['event_date']) && $row['event_date'] !== '0000-00-00') return htmlspecialchars($row['event_date']);
    return "TBA";
}

function render_sessions($row) {
    if (empty($row['event_sessions'])) return "";
    $sessions = json_decode($row['event_sessions'], true);
    if (!$sessions || !is_array($sessions)) return "";
    $html = '<ul style="margin:0; padding-left:20px; color:var(--accent-gold);">';
    foreach ($sessions as $s) {
        $d = htmlspecialchars($s['date'] ?? '');
        $st= htmlspecialchars($s['start'] ?? '');
        $et= htmlspecialchars($s['end'] ?? '');
        if ($d || $st || $et) $html .= "<li><strong>$d</strong> &nbsp; $st &ndash; $et</li>";
    }
    $html .= '</ul>';
    return $html;
}

$msg = isset($_GET['msg']) ? urldecode($_GET['msg']) : '';
$err = isset($_GET['err']) ? urldecode($_GET['err']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Organiser Dashboard - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="Mstyle.css"> 
    <style>
        /* 🌟 专属部件：高级黑金按钮系统 */
        .action-group { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        
        /* 修复 Form 标签破坏 flex 布局的问题 */
        .action-group form { margin: 0; display: inline-flex; } 
        
        .btn-modern {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 8px 16px; border-radius: 8px; font-size: 0.85rem; font-weight: 700;
            text-decoration: none; transition: all 0.2s ease; cursor: pointer; border: 1px solid transparent;
            height: 36px;
        }
        
        /* 👁️ View - 金色透明 */
        .btn-view { background: rgba(197, 160, 89, 0.1); color: var(--accent-gold); border-color: rgba(197, 160, 89, 0.3); }
        .btn-view:hover { background: rgba(197, 160, 89, 0.2); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(197, 160, 89, 0.2); }
        
        /* ✏️ Edit - 琥珀色透明 */
        .btn-edit { background: rgba(245, 158, 11, 0.1); color: #fbbf24; border-color: rgba(245, 158, 11, 0.3); }
        .btn-edit:hover { background: rgba(245, 158, 11, 0.2); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2); }
        
        /* 🗑️ Delete - 红色透明 */
        .btn-delete { background: rgba(239, 68, 68, 0.1); color: #f87171; border-color: rgba(239, 68, 68, 0.3); }
        .btn-delete:hover { background: rgba(239, 68, 68, 0.2); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2); }
        
        /* 🔒 Disabled Delete - 暗灰 */
        .btn-disabled { background: rgba(255, 255, 255, 0.05); color: rgba(255, 255, 255, 0.3); border-color: rgba(255, 255, 255, 0.1); cursor: not-allowed; }
        
        /* 📋 考勤与分配 - 翠绿高亮 */
        .btn-green-solid { background: #10b981; color: #fff !important; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3); }
        .btn-green-solid:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 6px 15px rgba(16, 185, 129, 0.4); }
        .btn-green-outline { background: rgba(16, 185, 129, 0.1); color: #34d399 !important; border-color: rgba(16, 185, 129, 0.4); }
        .btn-green-outline:hover { background: rgba(16, 185, 129, 0.2); transform: translateY(-2px); }

        /* 解决头像下拉菜单的定位与层级 */
        .ep-profile-dropdown-container { position: relative; display: inline-block; }
        .ep-profile-dropdown { display: none; position: absolute; right: 0; top: 40px; width: 220px; border-radius: 12px; z-index: 100; padding: 15px 0; }
        .ep-profile-dropdown.show { display: flex; flex-direction: column; }
    </style>
</head>
<body class="page-dashboard">

    <header class="ep-navbar" role="banner">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="organiser_dashboard.php">
                <span class="ep-brand-dot"></span> Organiser Dashboard
            </a>
            
            <nav class="ep-nav-links">
                <a class="ep-btn-gold" href="organiser_register_event.php" style="padding: 8px 18px; border-radius: 20px; text-decoration: none;">➕ New Event</a>
                
                <div class="ep-profile-dropdown-container">
                    <button class="ep-profile-btn" onclick="toggleProfileDropdown(event)" style="background:transparent; border:1px solid rgba(197,160,89,0.3); color:var(--accent-gold); padding:5px 15px; border-radius:20px; font-weight:bold; cursor:pointer; display:flex; align-items:center; gap:8px;">
                        <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                        <?= $display_username ?> ▾
                    </button>
                    
                    <div class="ep-modal-box ep-profile-dropdown" id="profileDropdown">
                        <div class="ep-dropdown-header" style="text-align:center; padding-bottom:15px; border-bottom:1px solid rgba(255,255,255,0.1);">
                            <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile" style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; margin-bottom: 10px; border: 2px solid var(--accent-gold);">
                            <div style="font-weight:bold; color:var(--accent-gold);"><?= $display_username ?></div>
                            <small style="color:rgba(255,255,255,0.5);">Organiser Account</small>
                        </div>
                        <a href="user_profile.php" style="display:block; padding:10px 20px; text-decoration:none; color:#fff;">⚙️ Account Settings</a>
                        <a href="logout.php" class="danger-link" style="display:block; padding:10px 20px; text-decoration:none; color:#f87171; border-top:1px solid rgba(255,255,255,0.1);">🚪 Sign out</a>
                    </div>
                </div>

            </nav>
        </div>
    </header>

    <main class="ep-main">
        <div class="ep-container py-4">
            
            <section class="ep-hero" style="padding-bottom: 20px;">
                <h1 class="ep-hero-title">Organiser Workspace</h1>
                <p class="ep-hero-sub">Manage your events safely and explore what other organisers are planning.</p>
                
                <?php if ($msg): ?>
                    <div class="ep-alert ep-alert-success mt-3"><?= htmlspecialchars($msg) ?></div>
                <?php endif; ?>
                <?php if ($err): ?>
                    <div class="ep-alert ep-alert-danger mt-3"><?= htmlspecialchars($err) ?></div>
                <?php endif; ?>
            </section>

            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2" style="border-color: rgba(255,255,255,0.1)!important;">
                <h2 style="font-size: 1.6rem; color: var(--accent-gold); margin: 0; font-weight: 800;">📝 My Managed Events</h2>
            </div>

            <?php if ($result_mine && $result_mine->num_rows > 0): ?>
                <div class="ep-list-container">
                    <?php while ($row = $result_mine->fetch_assoc()): 
                        $display_img = !empty($row['event_photo_path']) ? $row['event_photo_path'] : ($row['event_logo_path'] ?: 'images/placeholder.png');
                    ?>
                        <article class="ep-row-card">
                            <div class="ep-row-img" style="width: 150px; height: 150px;"><img src="<?= htmlspecialchars($display_img) ?>" alt="Cover"></div>
                            
                            <div class="ep-row-body">
                                <div class="ep-row-header">
                                    <h3 class="ep-row-title"><?= htmlspecialchars($row['event_name']) ?></h3>
                                    <div>
                                        <?php if ($row['status'] === 'approved'): ?>
                                            <span class="ep-badge badge-approved">Approved</span>
                                        <?php elseif ($row['status'] === 'rejected'): ?>
                                            <span class="ep-badge badge-rejected">Rejected</span>
                                        <?php else: ?>
                                            <span class="ep-badge badge-pending">Pending</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="ep-row-meta mb-3">
                                    <span>📅 <strong><?= date_range_text($row) ?></strong></span>
                                    <span>📍 <strong><?= htmlspecialchars($row['event_location']) ?></strong></span>
                                </div>

                                <div class="action-group mb-3">
                                    <a class="btn-modern btn-view" href="organiser_view_event.php?id=<?= $row['id'] ?>">👁️ View Details</a>
                                    <a class="btn-modern btn-edit" href="organiser_edit_event.php?id=<?= $row['id'] ?>">✏️ Edit</a>
                                    
                                    <?php if ($row['status'] !== 'approved'): ?>
                                        <form action="organiser_delete_event.php" method="POST" onsubmit="return confirm('Are you sure you want to delete this event? This action cannot be undone.');">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn-modern btn-delete">🗑️ Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="btn-modern btn-disabled" title="Approved events cannot be deleted.">🔒 Delete</button>
                                    <?php endif; ?>
                                </div>

                                <?php if ($row['status'] === 'approved'): ?>
                                    <div class="action-group" style="padding-top: 15px; border-top: 1px dashed rgba(255,255,255,0.15);">
                                        <a href="committee_attendance.php?event_id=<?= $row['id'] ?>" class="btn-modern btn-green-solid">📋 Take Attendance</a>
                                        <a href="organiser_manage_committee.php?event_id=<?= $row['id'] ?>" class="btn-modern btn-green-outline">👥 Assign HR/Committee</a>
                                    </div>
                                <?php endif; ?>

                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="ep-empty">
                    <div class="ep-empty-inner">
                        <div class="ep-empty-icon">🏖️</div>
                        <h3>No events created yet</h3>
                        <p>Click "New Event" to start planning your first activity!</p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($result_helping && $result_helping->num_rows > 0): ?>
            <div class="d-flex justify-content-between align-items-center mb-4 mt-5 border-bottom pb-2" style="border-color: rgba(255,255,255,0.1)!important;">
                <h2 style="font-size: 1.6rem; color: #10b981; margin: 0; font-weight: 800;">🤝 Assigned Tasks (Helping Others)</h2>
            </div>
            <div class="ep-list-container">
                <?php while ($row = $result_helping->fetch_assoc()): 
                    $display_img = !empty($row['event_photo_path']) ? $row['event_photo_path'] : ($row['event_logo_path'] ?: 'images/placeholder.png');
                ?>
                    <article class="ep-row-card" style="border-left: 4px solid #10b981 !important;">
                        <div class="ep-row-img" style="width: 130px; height: 130px;"><img src="<?= htmlspecialchars($display_img) ?>" alt="Cover"></div>
                        <div class="ep-row-body">
                            <div class="ep-row-header">
                                <h3 class="ep-row-title"><?= htmlspecialchars($row['event_name']) ?></h3>
                                <div><span class="ep-badge badge-approved" style="color:#10b981!important; border-color:#10b981!important;">Assigned HR</span></div>
                            </div>
                            <div class="ep-row-meta mb-3">
                                <span>👤 Lead by: <strong><?= htmlspecialchars($row['lead_organiser']) ?></strong></span>
                                <span>📍 Venue: <strong><?= htmlspecialchars($row['event_location']) ?></strong></span>
                            </div>
                            <div class="action-group" style="margin-top: auto; border-top: 1px dashed rgba(255,255,255,0.15); padding-top: 15px;">
                                <a href="committee_attendance.php?event_id=<?= $row['id'] ?>" class="btn-modern btn-green-solid" style="width: 100%;">
                                    📋 Launch Attendance System
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4 mt-5 border-bottom pb-2" style="border-color: rgba(255,255,255,0.1)!important;">
                <h2 style="font-size: 1.6rem; color: var(--accent-gold); margin: 0; font-weight: 800;">🌐 Explore Campus Events</h2>
            </div>

            <?php if ($result_others && $result_others->num_rows > 0): ?>
                <div class="ep-gallery-grid">
                    <?php while ($row = $result_others->fetch_assoc()): 
                        $display_img = !empty($row['event_photo_path']) ? $row['event_photo_path'] : ($row['event_logo_path'] ?: 'images/placeholder.png');
                        $event_data = [
                            'id' => $row['id'], 'name' => $row['event_name'], 'org' => $row['organiser_name'],
                            'img' => $display_img, 'date' => date_range_text($row), 'loc' => $row['event_location'],
                            'cap' => $row['event_capacity'] ? $row['event_capacity'] . ' Pax' : 'N/A',
                            'sessions' => render_sessions($row), 'info' => nl2br(htmlspecialchars($row['event_info'] ?? 'No description available.'))
                        ];
                    ?>
                        <article class="ep-gallery-card" onclick='openModal(<?= json_encode($event_data) ?>)'>
                            <div class="ep-gallery-img-wrap"><img src="<?= htmlspecialchars($display_img) ?>" alt="Cover"></div>
                            <div class="ep-gallery-info">
                                <h3><?= htmlspecialchars($row['event_name']) ?></h3>
                                <p>👤 <?= htmlspecialchars($row['organiser_name']) ?> &nbsp;|&nbsp; 📍 <?= htmlspecialchars($row['event_location']) ?></p>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="ep-empty">
                    <div class="ep-empty-inner">
                        <div class="ep-empty-icon">📭</div>
                        <h3>No other approved events at the moment.</h3>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <div class="ep-modal-overlay" id="eventModal" onclick="closeModal(event)">
        <div class="ep-modal-box">
            <button class="ep-modal-close" onclick="closeModal(event, true)">&times;</button>
            <div class="ep-modal-hero"><img id="m-img" src="" alt="Cover"></div>
            <div class="ep-modal-body">
                <h2 class="ep-modal-title" id="m-name">Event Name</h2>
                <div class="ep-modal-org" style="color:rgba(255,255,255,0.7);">Presented by <strong id="m-org" style="color:#fff;">Organiser</strong></div>
                <div class="ep-modal-grid">
                    <div><span style="color:var(--accent-gold);">Date</span><strong id="m-date">...</strong></div>
                    <div><span style="color:var(--accent-gold);">Venue</span><strong id="m-loc">...</strong></div>
                    <div><span style="color:var(--accent-gold);">Capacity</span><strong id="m-cap">...</strong></div>
                    <div><span style="color:var(--accent-gold);">Sessions</span><div id="m-sessions" style="margin-top:4px;">...</div></div>
                </div>
                <h3 style="font-size:1.2rem; margin-bottom:12px; color: var(--accent-gold);">About the Event</h3>
                <p id="m-info" style="color:rgba(255,255,255,0.8); line-height:1.7; font-size:1.05rem;"></p>
                <div class="ep-modal-actions" style="margin-top: 25px; padding-top: 0; border: none;">
                    <a id="m-reg-btn" href="#" class="ep-btn-gold" style="width:100%; text-align:center;">📝 Proceed to Registration Form</a>
                </div>
            </div>
        </div>
    </div>

    <footer class="ep-footer">
        <div class="ep-container">
            <p>&copy; 2026 UTAR Event Planning Management System · Designed by <strong>Low Fang Jun</strong></p>
        </div>
    </footer>

    <script>
        function openModal(data) {
            document.getElementById('m-img').src = data.img;
            document.getElementById('m-name').innerText = data.name;
            document.getElementById('m-org').innerText = data.org;
            document.getElementById('m-date').innerText = data.date;
            document.getElementById('m-loc').innerText = data.loc;
            document.getElementById('m-cap').innerText = data.cap;
            document.getElementById('m-sessions').innerHTML = data.sessions || '<span style="color:rgba(255,255,255,0.5);">No specific sessions</span>';
            document.getElementById('m-info').innerHTML = data.info;
            document.getElementById('m-reg-btn').href = 'organiser_join_form.php?event_id=' + data.id;
            
            document.body.style.overflow = 'hidden'; 
            document.getElementById('eventModal').classList.add('show');
        }

        function closeModal(event, force = false) {
            if (force || event.target.id === 'eventModal') {
                document.getElementById('eventModal').classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        }

        function toggleProfileDropdown(event) {
            event.stopPropagation(); 
            const d = document.getElementById("profileDropdown");
            if(d) d.classList.toggle("show");
        }

        window.onclick = function(event) {
            if (!event.target.matches('.ep-profile-btn') && !event.target.closest('.ep-profile-btn')) {
                const drop = document.getElementById("profileDropdown");
                if (drop) drop.classList.remove('show');
            }
        }
    </script>
</body>
</html>