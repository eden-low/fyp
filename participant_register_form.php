<?php
require_once "auth_guard.php";
require_role('participant');
require_once "db_connection.php";

$participant_id = (int)$_SESSION['user_id'];
$event_id = (int)($_GET['event_id'] ?? 0);

if ($event_id <= 0) {
    header("Location: participant_dashboard.php?feedback=error&msg=" . urlencode("Invalid Event ID."));
    exit();
}

$stmt = $conn->prepare("SELECT * FROM events WHERE id = ? AND status = 'approved'");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    header("Location: participant_dashboard.php?feedback=error&msg=" . urlencode("Event not found or not available."));
    exit();
}

$check_stmt = $conn->prepare("SELECT id FROM event_registrations WHERE event_id = ? AND participant_id = ?");
$check_stmt->bind_param("ii", $event_id, $participant_id);
$check_stmt->execute();
$is_registered = $check_stmt->get_result()->num_rows > 0;
$check_stmt->close();

if ($is_registered) {
    header("Location: participant_dashboard.php?feedback=error&msg=" . urlencode("You have already registered for this event!"));
    exit();
}

$user_stmt = $conn->prepare("SELECT full_name, email FROM users WHERE id = ?");
$user_stmt->bind_param("i", $participant_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

$err = isset($_GET['err']) ? urldecode($_GET['err']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Event Registration - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="Mstyle.css?v=6">
    <style>
        /* 🌟 高级黑金表单容器 */
        .form-glass-container {
            background: rgba(10, 31, 28, 0.7);
            backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(197, 160, 89, 0.3); border-radius: 16px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.6); padding: 40px; max-width: 750px; margin: 40px auto; color: #fff;
        }
        .form-label { color: rgba(255,255,255,0.9) !important; font-weight: 700; margin-bottom: 6px; }
        .form-control, .form-select { background: rgba(255,255,255,0.05) !important; border: 1px solid rgba(255,255,255,0.2) !important; color: #fff !important; }
        .form-control:focus, .form-select:focus { border-color: var(--accent-gold) !important; box-shadow: 0 0 0 3px rgba(197,160,89,0.2) !important; background: rgba(255,255,255,0.1) !important;}
        
        .ep-event-summary { background: rgba(255,255,255,0.03); border: 1px solid rgba(197, 160, 89, 0.3); border-radius: 12px; padding: 20px; margin-bottom: 24px; }
        .ep-payment-box { background: rgba(197, 160, 89, 0.05); border: 1px dashed var(--accent-gold); border-radius: 12px; padding: 25px; margin-bottom: 24px; text-align: center; }
        .ep-payment-box img { max-width: 220px; border-radius: 12px; border: 2px solid var(--accent-gold); margin: 15px 0; }
        .req { color: #f87171; }

        select.form-select { background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23c5a059' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important; }
    </style>
</head>
<body class="page-dashboard">

    <div class="ep-container">
        <div class="form-glass-container">
            
            <div class="d-flex align-items-center justify-content-between mb-4">
                <h2 class="mb-0" style="color: var(--accent-gold); font-weight: 900; font-size: 2.2rem;">Event Registration</h2>
                <a href="participant_dashboard.php" class="ep-btn-outline" style="border-radius: 8px; padding: 6px 15px;">&laquo; Cancel</a>
            </div>

            <?php if ($err): ?>
                <div class="ep-alert ep-alert-danger mb-4"><?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <div class="ep-event-summary">
                <h4 class="mb-3" style="color: #fff; font-weight: 800;"><?= htmlspecialchars($event['event_name']) ?></h4>
                <div style="color: rgba(255,255,255,0.7); font-size: 0.95rem; line-height: 1.8;">
                    <strong>📍 Venue:</strong> <?= htmlspecialchars($event['event_location']) ?><br>
                    <strong>📅 Date:</strong> <?= htmlspecialchars($event['start_date'] !== '0000-00-00' ? $event['start_date'] : 'Check Sessions') ?><br>
                    <strong>🎟️ Ticket:</strong> 
                    <?php if ($event['is_paid'] == 1): ?>
                        <span class="ep-badge" style="background: rgba(245, 158, 11, 0.15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4);">RM <?= number_format($event['ticket_price'], 2) ?></span>
                    <?php else: ?>
                        <span class="ep-badge badge-approved">Free</span>
                    <?php endif; ?>
                </div>
            </div>

            <form action="participant_register_submit.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="event_id" value="<?= $event_id ?>">

                <?php if ($event['is_paid'] == 1): ?>
                    <h4 class="border-bottom pb-2 mb-3 mt-4" style="color: var(--accent-gold); border-color: rgba(255,255,255,0.1)!important;">Payment Section</h4>
                    <div class="ep-payment-box">
                        <h4 style="color: #fff; margin-bottom: 8px;">Ticket Price: <strong style="color: var(--accent-gold);">RM <?= number_format($event['ticket_price'], 2) ?></strong></h4>
                        <p style="color: rgba(255,255,255,0.6); font-size: 0.9rem; margin-bottom: 0;">Please scan the QR code below to make your payment.</p>
                        
                        <?php if (!empty($event['payment_qr_path'])): ?>
                            <img src="<?= htmlspecialchars($event['payment_qr_path']) ?>" alt="Payment QR Code">
                        <?php else: ?>
                            <div class="ep-alert ep-alert-danger mt-3">Error: Organiser did not provide a QR Code.</div>
                        <?php endif; ?>

                        <div class="mt-4 text-start">
                            <label class="form-label">Upload Payment Receipt <span class="req">*</span></label>
                            <input type="file" name="payment_receipt" class="form-control" accept="image/*, .pdf" required style="padding: 10px 15px;">
                            <div class="form-text" style="color: rgba(255,255,255,0.5);">Upload a screenshot of your successful transaction.</div>
                        </div>
                    </div>
                <?php endif; ?>

                <h4 class="border-bottom pb-2 mb-3 mt-4" style="color: var(--accent-gold); border-color: rgba(255,255,255,0.1)!important;">Participant Details</h4>
                <div class="row g-4">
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
                            <option value="" style="color: #000;">Select Gender</option>
                            <option value="Male" style="color: #000;">Male</option>
                            <option value="Female" style="color: #000;">Female</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Faculty <span class="req">*</span></label>
                        <select name="faculty" class="form-select" required>
                            <option value="" style="color: #000;">Select Faculty</option>
                            <option value="FICT" style="color: #000;">FICT</option>
                            <option value="FAS" style="color: #000;">FAS</option>
                            <option value="FBF" style="color: #000;">FBF</option>
                            <option value="FSC" style="color: #000;">FSC</option>
                            <option value="FEGT" style="color: #000;">FEGT</option>
                            <option value="ICS" style="color: #000;">ICS</option>
                            <option value="Other" style="color: #000;">Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Year & Trimester <span class="req">*</span></label>
                        <input type="text" name="year_trimester" class="form-control" placeholder="e.g. Y2T3" required>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Programme <span class="req">*</span></label>
                        <input type="text" name="programme" class="form-control" placeholder="e.g. Bachelor of Information Systems" required>
                    </div>
                </div>

                <div class="mt-5 pt-4 border-top" style="border-color: rgba(255,255,255,0.1)!important;">
                    <button type="submit" class="ep-btn-gold w-100 py-3" style="font-size: 1.15rem; border-radius: 12px; height: auto;">
                        <?= $event['is_paid'] == 1 ? 'Submit Registration & Payment' : 'Confirm Registration' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>