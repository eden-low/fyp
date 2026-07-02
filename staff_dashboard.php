<?php
require_once "auth_guard.php";
require_role('staff');
require_once "db_connection.php";

$staff_id = (int)$_SESSION['user_id'];

// 获取 Staff 的个人信息和头像路径
$user_sql = "SELECT username, profile_photo_path FROM users WHERE id = ?";
$u_stmt = $conn->prepare($user_sql);
$u_stmt->bind_param("i", $staff_id);
$u_stmt->execute();
$user_info = $u_stmt->get_result()->fetch_assoc();
$u_stmt->close();

$profile_pic = !empty($user_info['profile_photo_path']) ? $user_info['profile_photo_path'] : 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iI2M1YTA1OSI+PHBhdGggZD0iTTEyIDEyYzIuNzYxIDAgNS0yLjY4NiA1LTZzLTIuMjM5LTYtNS02LTUgMi42ODYtNSA2IDIuMjM5IDYgNSA2em0wIDJjLTQuNDE4IDAtOCAzLjEzNC04IDd2MWgxNnYtMWMwLTMuODY2LTMuNTgyLTctOC03eiIvPjwvc3ZnPg==';
$display_username = htmlspecialchars($user_info['username'] ?? 'User');

// 计算 pending 状态的活动数
$pending_count = 0;
$resCnt = $conn->query("SELECT COUNT(*) AS c FROM events WHERE status='pending'");
if ($resCnt && $rowCnt = $resCnt->fetch_assoc()) {
    $pending_count = (int)$rowCnt['c'];
}

// 获取 approved 活动
$sql = "SELECT e.*, u.full_name AS organiser
        FROM events e
        JOIN users u ON e.organiser_id = u.id
        WHERE e.status = 'approved'
        ORDER BY e.start_date DESC, e.event_date DESC";
$result = $conn->query($sql);

function date_range_text($row) {
    $start = !empty($row['start_date']) && $row['start_date'] !== '0000-00-00' ? $row['start_date'] : '';
    $end = !empty($row['end_date']) && $row['end_date'] !== '0000-00-00' ? $row['end_date'] : '';
    if ($start && $end) return htmlspecialchars($start) . " ~ " . htmlspecialchars($end);
    if ($start) return htmlspecialchars($start); 
    if (!empty($row['event_date']) && $row['event_date'] !== '0000-00-00') return htmlspecialchars($row['event_date']);
    if (!empty($row['event_sessions'])) {
        $sessions = json_decode($row['event_sessions'], true) ?: [];
        if (count($sessions) > 0) {
            $first = $sessions[0]['date'] ?? '';
            $last  = $sessions[count($sessions)-1]['date'] ?? '';
            if ($first && $last && $first !== $last) return htmlspecialchars($first) . " ~ " . htmlspecialchars($last);
            if ($first) return htmlspecialchars($first);
        }
    }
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Staff Dashboard - UTAR EPMS</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/bootstrap.css">
  <link rel="stylesheet" href="Mstyle.css">
  <style>
      /* 🌟 专属部件：操作卡片悬浮动效 */
      .action-card { text-decoration: none; display: block; height: 100%; }
      .action-card .ep-card { transition: all 0.3s ease; background: rgba(255,255,255,0.03) !important; border-color: rgba(255,255,255,0.1) !important; }
      .action-card:hover .ep-card { transform: translateY(-5px); background: rgba(197, 160, 89, 0.08) !important; border-color: var(--accent-gold) !important; box-shadow: 0 10px 30px rgba(197, 160, 89, 0.2) !important; }
      
      .ep-profile-dropdown-container { position: relative; display: inline-block; }
      .ep-profile-dropdown { display: none; position: absolute; right: 0; top: 40px; width: 220px; border-radius: 12px; z-index: 100; padding: 15px 0; }
      .ep-profile-dropdown.show { display: flex; flex-direction: column; }
  </style>
</head>
<body class="page-dashboard">

  <header class="ep-navbar" role="banner">
    <div class="ep-container ep-nav-inner">
      <a class="ep-brand" href="staff_dashboard.php">
        <span class="ep-brand-dot"></span> Staff Dashboard
      </a>

      <nav class="ep-nav-links">
        <div class="ep-profile-dropdown-container">
            <button onclick="toggleProfileDropdown(event)" style="background:transparent; border:1px solid rgba(197,160,89,0.3); color:var(--accent-gold); padding:5px 15px; border-radius:20px; font-weight:bold; cursor:pointer; display:flex; align-items:center; gap:8px; outline:none;">
                <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile" style="width: 24px; height: 24px; border-radius: 50%; object-fit: cover;">
                <?= $display_username ?> ▾
            </button>
            <div class="ep-modal-box ep-profile-dropdown" id="profileDropdown">
                <div style="text-align:center; padding-bottom:15px; border-bottom:1px solid rgba(255,255,255,0.1);">
                    <img src="<?= htmlspecialchars($profile_pic) ?>" alt="Profile" style="width: 60px; height: 60px; border-radius: 50%; object-fit: cover; margin-bottom: 10px; border: 2px solid var(--accent-gold);">
                    <div style="font-weight:bold; color:var(--accent-gold);"><?= $display_username ?></div>
                    <small style="color:rgba(255,255,255,0.5);">Staff Account</small>
                </div>
                <a href="user_profile.php" style="display:block; padding:10px 20px; text-decoration:none; color:#fff;">⚙️ Account Settings</a>
                <a href="logout.php" style="display:block; padding:10px 20px; text-decoration:none; color:#f87171; border-top:1px solid rgba(255,255,255,0.1);">🚪 Sign out</a>
            </div>
        </div>
      </nav>
    </div>
  </header>

  <main class="ep-container py-4">
      
      <div class="d-flex justify-content-between align-items-end mb-4 mt-2 border-bottom pb-4" style="border-color: rgba(255,255,255,0.1)!important;">
          <div>
              <h1 style="font-size: 2.5rem; font-weight: 800; color: #fff; margin-bottom: 5px;">Overview</h1>
              <p style="color: rgba(255,255,255,0.6); margin: 0; font-size: 1.1rem;">Manage campus events, users, and approvals efficiently.</p>
          </div>
      </div>

      <div class="row g-4 mb-5">
          <div class="col-md-4">
              <a href="staff_review_event.php" class="action-card">
                  <div class="ep-card h-100" <?= $pending_count > 0 ? 'style="border-color: var(--accent-gold) !important; background: rgba(197, 160, 89, 0.08) !important;"' : '' ?>>
                      <div class="d-flex justify-content-between align-items-start mb-3">
                          <div style="font-size: 2.2rem; line-height: 1;">📝</div>
                          <?php if ($pending_count > 0): ?>
                              <span style="background: var(--accent-gold); color: #000; padding: 4px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 800; box-shadow: 0 4px 10px rgba(197, 160, 89, 0.4);"><?= $pending_count ?> Pending</span>
                          <?php else: ?>
                              <span style="background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.5); padding: 4px 12px; border-radius: 20px; font-size: 0.85rem;">0 Pending</span>
                          <?php endif; ?>
                      </div>
                      <h4 style="color: var(--accent-gold); font-weight: 800; margin-bottom: 8px;">Review Proposals</h4>
                      <p style="color: rgba(255,255,255,0.6); font-size: 0.95rem; margin: 0;">Approve or reject newly proposed events.</p>
                  </div>
              </a>
          </div>

          <div class="col-md-4">
              <a href="staff_manage_users.php" class="action-card">
                  <div class="ep-card h-100">
                      <div class="mb-3" style="font-size: 2.2rem; line-height: 1;">👥</div>
                      <h4 style="color: #fff; font-weight: 800; margin-bottom: 8px;">Manage Users</h4>
                      <p style="color: rgba(255,255,255,0.6); font-size: 0.95rem; margin: 0;">Control system access and assign roles.</p>
                  </div>
              </a>
          </div>

          <div class="col-md-4">
              <a href="staff_manage_events.php" class="action-card">
                  <div class="ep-card h-100">
                      <div class="mb-3" style="font-size: 2.2rem; line-height: 1;">📦</div>
                      <h4 style="color: #fff; font-weight: 800; margin-bottom: 8px;">Event Archive</h4>
                      <p style="color: rgba(255,255,255,0.6); font-size: 0.95rem; margin: 0;">Monitor active events and manage history.</p>
                  </div>
              </a>
          </div>
      </div>

      <h3 class="mb-4" style="color: #fff; font-weight: 800;">Live & Approved Events</h3>

      <?php if ($result && $result->num_rows > 0): ?>
          <div class="ep-list-container">
              <?php while ($row = $result->fetch_assoc()): 
                  $display_img = !empty($row['event_photo_path']) ? $row['event_photo_path'] : ($row['event_logo_path'] ?: 'images/placeholder.png');
                  
                  $event_data = [
                      'id' => $row['id'],
                      'name' => $row['event_name'],
                      'org' => $row['organiser'],
                      'img' => $display_img,
                      'date' => date_range_text($row),
                      'loc' => $row['event_location'],
                      'cap' => $row['event_capacity'] ? $row['event_capacity'] . ' Pax' : 'N/A',
                      'sessions' => render_sessions($row),
                      'info' => nl2br(htmlspecialchars($row['event_info'] ?? ''))
                  ];
              ?>
                  <article class="ep-row-card" style="cursor: pointer;" onclick='openModal(<?= json_encode($event_data) ?>)'>
                      
                      <div class="ep-row-img"><img src="<?= htmlspecialchars($display_img) ?>" alt="Cover"></div>

                      <div class="ep-row-body">
                          <div class="ep-row-header">
                              <h3 class="ep-row-title"><?= htmlspecialchars($row['event_name']) ?></h3>
                              <div><span style="background: rgba(16, 185, 129, 0.15); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">Approved</span></div>
                          </div>

                          <div class="ep-row-meta">
                              <span>👤 <strong><?= htmlspecialchars($row['organiser']) ?></strong></span>
                              <span>📅 <strong><?= date_range_text($row) ?></strong></span>
                              <span>📍 <strong><?= htmlspecialchars($row['event_location']) ?></strong></span>
                          </div>

                          <div class="ep-row-actions" style="margin-top: auto; border-top: 1px dashed rgba(255,255,255,0.15); padding-top: 15px;">
                              <span style="font-size: 0.9rem; color: rgba(255,255,255,0.5); display: flex; align-items: center; gap: 6px;">
                                  👁️ Click to preview details
                              </span>
                          </div>
                      </div>
                  </article>
              <?php endwhile; ?>
          </div>

      <?php else: ?>
          <div class="ep-empty">
              <div class="ep-empty-inner">
                  <div class="ep-empty-icon">📭</div>
                  <h3>No approved events yet</h3>
                  <p>Once events are approved, they will appear here for monitoring.</p>
              </div>
          </div>
      <?php endif; ?>

  </main>

  <footer class="ep-footer">
      <p>&copy; 2026 UTAR Event Planning Management System · Designed by <strong>Low Fang Jun</strong></p>
  </footer>

  <div class="ep-modal-overlay" id="eventModal" onclick="closeModal(event)">
      <div class="ep-modal-box">
          <button class="ep-modal-close" onclick="closeModal(event, true)">&times;</button>
          <div class="ep-modal-hero"><img id="m-img" src="" alt="Cover"></div>
          <div class="ep-modal-body">
              <h2 class="ep-modal-title" id="m-name">Event Name</h2>
              <div class="ep-modal-org" style="color:rgba(255,255,255,0.8);">Presented by <span id="m-org" style="font-weight:bold; color:#fff;">Organiser</span></div>
              <div class="ep-modal-grid">
                  <div><span style="color:var(--accent-gold);">Date</span><strong id="m-date">...</strong></div>
                  <div><span style="color:var(--accent-gold);">Venue</span><strong id="m-loc">...</strong></div>
                  <div><span style="color:var(--accent-gold);">Capacity</span><strong id="m-cap">...</strong></div>
                  <div><span style="color:var(--accent-gold);">Sessions</span><div id="m-sessions" style="margin-top:4px;">...</div></div>
              </div>
              <h3 style="font-size:1.2rem; margin-bottom:12px; color: var(--accent-gold);">About the Event</h3>
              <p id="m-info" style="color:rgba(255,255,255,0.7); line-height:1.7; font-size:1.05rem;"></p>
              
              <div style="margin-top: 30px; padding: 15px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; text-align: center; color: rgba(255,255,255,0.5); font-size: 0.9rem;">
                 🔒 Staff View Mode: Registration and Feedback are disabled.
              </div>
          </div>
      </div>
  </div>

  <script>
      function openModal(data) {
          document.getElementById('m-img').src = data.img;
          document.getElementById('m-name').innerText = data.name;
          document.getElementById('m-org').innerText = data.org;
          document.getElementById('m-date').innerText = data.date;
          document.getElementById('m-loc').innerText = data.loc;
          document.getElementById('m-cap').innerText = data.cap;
          document.getElementById('m-sessions').innerHTML = data.sessions || '<span style="color:rgba(255,255,255,0.3);">No specific sessions</span>';
          document.getElementById('m-info').innerHTML = data.info;
          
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
          document.getElementById("profileDropdown").classList.toggle("show");
      }

      window.onclick = function(event) {
          if (!event.target.matches('.ep-profile-btn') && !event.target.closest('.ep-profile-btn')) {
              const d = document.getElementById("profileDropdown");
              if (d) d.classList.remove('show');
          }
      }
  </script>
</body>
</html>