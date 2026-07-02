<?php
require_once "auth_guard.php";
require_role('organiser'); // 🌟 核心：只允许 Organiser 进入
require_once "db_connection.php";

$organiser_id = (int)$_SESSION['user_id'];
$event_id = (int)($_GET['event_id'] ?? 0);

if ($event_id <= 0) {
    header("Location: organiser_dashboard.php?err=" . urlencode("Invalid Event ID."));
    exit();
}

// 1. 获取活动信息（确保活动存在且已批准）
$stmt = $conn->prepare("SELECT * FROM events WHERE id = ? AND status = 'approved'");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    header("Location: organiser_dashboard.php?err=" . urlencode("Event not found or not available."));
    exit();
}

// 2. 核心防御：检查该 Organiser 是否已经报过名了！
// 备注：这里按你原本的设计，使用 participant_id 字段来记录报名人的 ID
$check_stmt = $conn->prepare("SELECT id FROM event_registrations WHERE event_id = ? AND participant_id = ?");
$check_stmt->bind_param("ii", $event_id, $organiser_id);
$check_stmt->execute();
$is_registered = $check_stmt->get_result()->num_rows > 0;
$check_stmt->close();

if ($is_registered) {
    // 已经报过名了，直接踢回 Organiser Dashboard 并给提示
    header("Location: organiser_dashboard.php?err=" . urlencode("You have already registered for this event!"));
    exit();
}

// 3. 获取当前用户的基本信息（用来自动预填表单，提升 UX）
$user_stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ?");
$user_stmt->bind_param("i", $organiser_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

$err = isset($_GET['err']) ? urldecode($_GET['err']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Event Registration - Organiser Mode</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="Mstyle.css">
    <style>
        .req { color: #d00; }
        .ep-event-summary { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 24px; }
        /* 覆盖一些 bootstrap 与 Mstyle 冲突的地方，保证排版整洁 */
        body { background: #f0f1f3; }
    </style>
</head>
<body>

    <header class="ep-navbar" role="banner">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="organiser_dashboard.php">
                <span class="ep-brand-dot" aria-hidden="true"></span> Organiser Space
            </a>
            <nav class="ep-nav-links">
                <span style="color:var(--text-muted); margin-right:15px;">Hi, <?= htmlspecialchars($_SESSION['username'] ?? 'Organiser') ?></span>
                <a class="ep-link" href="organiser_dashboard.php">Back to Dashboard</a>
            </nav>
        </div>
    </header>

    <div class="container bg-white p-4 rounded shadow-sm mt-4 mb-5" style="max-width: 700px;">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h3 class="mb-0" style="color: #1e3a8a; font-weight: 800;">Event Registration</h3>
            <a href="organiser_dashboard.php" class="btn btn-outline-secondary btn-sm">&laquo; Cancel</a>
        </div>

        <?php if ($err): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <div class="ep-event-summary">
            <h5 class="mb-2"><?= htmlspecialchars($event['event_name']) ?></h5>
            <div class="text-muted small">
                <strong>Venue:</strong> <?= htmlspecialchars($event['event_location']) ?><br>
                <strong>Date:</strong> <?= htmlspecialchars($event['start_date'] !== '0000-00-00' ? $event['start_date'] : 'Check Sessions') ?>
            </div>
        </div>

        <form action="organiser_join_submit.php" method="POST">
            <input type="hidden" name="event_id" value="<?= $event_id ?>">

            <h5 class="border-bottom pb-2 mb-3" style="color: #334155;">Participant Details</h5>
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label">Full Name <span class="req">*</span></label>
                    <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user_data['full_name'] ?? '') ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">UTAR Email <span class="req">*</span></label>
                    <input type="email" name="utar_email" class="form-control" value="<?= htmlspecialchars($user_data['email'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Contact Number <span class="req">*</span></label>
                    <input type="text" name="contact_number" class="form-control" placeholder="e.g. 012-3456789" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Student ID <span class="req">*</span></label>
                    <input type="text" name="student_id" class="form-control" placeholder="e.g. 11ACB11111" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Gender <span class="req">*</span></label>
                    <select name="gender" class="form-select" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Faculty <span class="req">*</span></label>
                    <select name="faculty" class="form-select" required>
                        <option value="">Select Faculty</option>
                        <option value="FICT">FICT</option>
                        <option value="FAS">FAS</option>
                        <option value="FBF">FBF</option>
                        <option value="FSC">FSC</option>
                        <option value="FEGT">FEGT</option>
                        <option value="ICS">ICS</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Year & Trimester <span class="req">*</span></label>
                    <input type="text" name="year_trimester" class="form-control" placeholder="e.g. Y2T3" required>
                </div>

                <div class="col-md-12">
                    <label class="form-label">Programme <span class="req">*</span></label>
                    <input type="text" name="programme" class="form-control" placeholder="e.g. Bachelor of Information Systems (Honours)" required>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="ep-btn-organiser ep-btn-primary w-100 py-2" style="font-size: 1.1rem;">Confirm Registration</button>
            </div>
        </form>
    </div>
</body>
</html>