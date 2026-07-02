<?php
require_once "auth_guard.php";
require_role('participant'); 
require_once "db_connection.php";

$committee_id = (int)$_SESSION['user_id'];

$user_sql = "SELECT username, profile_photo_path FROM users WHERE id = ?";
$u_stmt = $conn->prepare($user_sql);
$u_stmt->bind_param("i", $committee_id);
$u_stmt->execute();
$user_info = $u_stmt->get_result()->fetch_assoc();
$u_stmt->close();

$profile_pic = !empty($user_info['profile_photo_path']) ? $user_info['profile_photo_path'] : 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNCAyNCIgZmlsbD0iI2M1YTA1OSI+PHBhdGggZD0iTTEyIDEyYzIuNzYxIDAgNS0yLjY4NiA1LTZzLTIuMjM5LTYtNS02LTUgMi42ODYtNSA2IDIuMjM5IDYgNSA2em0wIDJjLTQuNDE4IDAtOCAzLjEzNC04IDd2MWgxNnYtMWMwLTMuODY2LTMuNTgyLTctOC03eiIvPjwvc3ZnPg==';
$display_username = htmlspecialchars($user_info['username'] ?? 'User');

$chk_sql = "SELECT id FROM event_committees WHERE user_id = ? LIMIT 1";
$chk_stmt = $conn->prepare($chk_sql);
$chk_stmt->bind_param("i", $committee_id);
$chk_stmt->execute();
if ($chk_stmt->get_result()->num_rows === 0) { header("Location: participant_dashboard.php"); exit(); }
$chk_stmt->close();

$sql = "SELECT e.*, u.full_name AS organiser_name FROM event_committees c JOIN events e ON c.event_id = e.id JOIN users u ON e.organiser_id = u.id WHERE c.user_id = ? AND e.status = 'approved' ORDER BY e.start_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $committee_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Committee Dashboard - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="Mstyle.css?v=6">
    <style>
        .ep-profile-dropdown-container { position: relative; display: inline-block; margin-left: 10px; }
        .ep-profile-dropdown { display: none; position: absolute; right: 0; top: 40px; width: 220px; border-radius: 12px; z-index: 100; padding: 15px 0; }
        .ep-profile-dropdown.show { display: flex; flex-direction: column; }
    </style>
</head>
<body class="page-dashboard">

    <header class="ep-navbar">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="committee_dashboard.php"><span class="ep-brand-dot"></span> Committee Dashboard</a>
            <nav class="ep-nav-links">
                <a class="ep-link" href="participant_dashboard.php">🔄 Back to Participant Space</a>
                <div class="ep-profile-dropdown-container">
                    <button class="ep-btn-outline" onclick="toggleProfileDropdown(event)" style="padding:5px 15px; border-radius:20px; display:flex; align-items:center; gap:8px;">
                        <img src="<?= $profile_pic ?>" style="width:24px; height:24px; border-radius:50%; object-fit:cover;">
                        <?= $display_username ?> ▾
                    </button>
                    <div id="profileDropdown" class="ep-modal-box ep-profile-dropdown">
                        <div style="text-align:center; padding-bottom:15px; border-bottom:1px solid rgba(255,255,255,0.1);">
                            <img src="<?= $profile_pic ?>" style="width:60px; height:60px; border-radius:50%; margin-bottom:10px; border:2px solid var(--accent-gold); object-fit:cover;">
                            <div style="font-weight:bold; color:var(--accent-gold);"><?= $display_username ?></div>
                            <small style="color:rgba(255,255,255,0.5);">Committee</small>
                        </div>
                        <a href="user_profile.php" style="display:block; padding:10px 20px; text-decoration:none; color:#fff;">⚙️ Settings</a>
                        <a href="logout.php" style="display:block; padding:10px 20px; text-decoration:none; color:#f87171; border-top:1px solid rgba(255,255,255,0.1);">🚪 Sign out</a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <main class="ep-container py-4">
        <section class="ep-hero pb-4">
            <h1 class="ep-hero-title" style="color: #10b981!important;">Assigned Tasks</h1>
            <p class="ep-hero-sub">Welcome to your workspace! Manage the events you have been assigned to.</p>
        </section>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="ep-list-container">
                <?php while ($row = $result->fetch_assoc()): 
                    $img = !empty($row['event_photo_path']) ? $row['event_photo_path'] : ($row['event_logo_path'] ?: 'images/placeholder.png');
                ?>
                    <article class="ep-row-card" style="border-left: 4px solid #10b981!important;">
                        <div class="ep-row-img"><img src="<?= htmlspecialchars($img) ?>" alt="Cover"></div>
                        <div class="ep-row-body">
                            <div class="ep-row-header">
                                <h3 class="ep-row-title"><?= htmlspecialchars($row['event_name']) ?></h3>
                                <div><span class="ep-badge badge-approved" style="color:#10b981!important; border-color:#10b981!important; background:rgba(16,185,129,0.15)!important;">Assigned HR</span></div>
                            </div>
                            
                            <div class="ep-row-meta mb-3">
                                <span>👤 Lead by: <strong><?= htmlspecialchars($row['organiser_name']) ?></strong></span>
                                <span>📍 Venue: <strong><?= htmlspecialchars($row['event_location']) ?></strong></span>
                            </div>
                            
                            <div style="margin-top: auto; border-top: 1px dashed rgba(255,255,255,0.1); padding-top: 15px;">
                                <a href="committee_attendance.php?event_id=<?= $row['id'] ?>" class="ep-btn-primary" style="background:#10b981!important; color:#fff!important; width:100%; text-align:center; display:block; padding:10px; border-radius:8px;">📋 Launch Attendance System</a>
                            </div>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="ep-empty mt-4">
                <div class="ep-empty-inner">
                    <div class="ep-empty-icon">🏖️</div>
                    <h3>No events assigned</h3>
                    <p>You currently have no committee tasks. Enjoy your free time!</p>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <footer class="ep-footer"><p>&copy; 2026 UTAR Event Planning Management System · Designed by <strong>Low Fang Jun</strong></p></footer>

    <script>
        function toggleProfileDropdown(event) { event.stopPropagation(); document.getElementById("profileDropdown").classList.toggle("show"); }
        window.onclick = () => {
            const drop = document.getElementById("profileDropdown");
            if(drop) drop.classList.remove("show");
        }
    </script>
</body>
</html>