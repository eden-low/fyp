<?php
require_once "auth_guard.php";
require_role('organiser'); 
require_once "db_connection.php";

$organiser_id = (int)$_SESSION['user_id'];
$event_id = (int)($_GET['event_id'] ?? 0);
$search = trim($_GET['search'] ?? '');

if ($event_id <= 0) {
    header("Location: organiser_dashboard.php?err=" . urlencode("Invalid event ID."));
    exit();
}

// 安全锁
$event_stmt = $conn->prepare("SELECT event_name FROM events WHERE id = ? AND organiser_id = ?");
$event_stmt->bind_param("ii", $event_id, $organiser_id);
$event_stmt->execute();
$event_res = $event_stmt->get_result();

if ($event_res->num_rows === 0) {
    header("Location: organiser_dashboard.php?err=" . urlencode("Access denied. This is not your event."));
    exit();
}
$event = $event_res->fetch_assoc();
$event_stmt->close();

// 搜索与查询
$sql = "SELECT * FROM event_registrations WHERE event_id = ?";
$params = [$event_id];
$types = "i";

if ($search !== '') {
    $sql .= " AND (full_name LIKE ? OR student_id LIKE ? OR utar_email LIKE ?)";
    $search_param = "%" . $search . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

$sql .= " ORDER BY registered_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params); 
$stmt->execute();
$result = $stmt->get_result();
$total_participants = $result->num_rows;

// CSV 导出逻辑
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="Event_' . $event_id . '_Participants.csv"');
    $output = fopen('php://output', 'w');
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    fputcsv($output, ['No.', 'Full Name', 'Student ID', 'Gender', 'Contact No.', 'UTAR Email', 'Faculty', 'Programme', 'Year & Trimester', 'Payment Status', 'Registered At']);
    
    $count = 1;
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $count++,
            $row['full_name'],
            $row['student_id'],
            $row['gender'],
            $row['contact_number'],
            $row['utar_email'],
            $row['faculty'],
            $row['programme'],
            $row['year_trimester'],
            strtoupper($row['payment_status']), 
            $row['registered_at']
        ]);
    }
    fclose($output);
    exit(); 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Participant List - UTAR EPMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/bootstrap.css">
    <link rel="stylesheet" href="Mstyle.css?v=7">
    <style>
        /* 🌟 高级黑金容器 */
        .list-container { 
            max-width: 1400px; margin: 40px auto; 
            background: rgba(10, 31, 28, 0.7);
            backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(197, 160, 89, 0.3);
            border-radius: 16px; padding: 30px; box-shadow: 0 15px 40px rgba(0,0,0,0.6);
            color: #fff;
        }
        
        /* 搜索控制台 */
        .ep-search-bar { 
            background: rgba(255, 255, 255, 0.03); 
            padding: 20px; 
            border-radius: 12px; 
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 24px; 
        }

        .search-input { background: rgba(255,255,255,0.05) !important; border: 1px solid rgba(255,255,255,0.2) !important; color: white !important; }
        .search-input:focus { border-color: var(--accent-gold) !important; box-shadow: 0 0 10px rgba(197,160,89,0.2) !important; }

        /* 🌟 深色玻璃数据表 */
        .glass-table-wrapper {
            background: rgba(0, 0, 0, 0.2);
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.1);
            overflow-x: auto;
        }
        .glass-table { width: 100%; border-collapse: collapse; color: #fff; }
        .glass-table th { 
            padding: 16px 20px; 
            background: rgba(197, 160, 89, 0.1); 
            color: var(--accent-gold); 
            font-weight: 800; 
            white-space: nowrap; 
            border-bottom: 2px solid rgba(197, 160, 89, 0.3); 
            text-transform: uppercase; 
            font-size: 0.85rem;
        }
        .glass-table td { 
            padding: 16px 20px; 
            border-bottom: 1px solid rgba(255,255,255,0.05); 
            white-space: nowrap; 
            vertical-align: middle; 
            color: rgba(255,255,255,0.8); 
            font-size: 0.95rem;
        }
        .glass-table tr:hover td { background: rgba(255,255,255,0.05); }
        .glass-table tr:last-child td { border-bottom: none; }
        .glass-table td.prog-col { white-space: normal; min-width: 250px; line-height: 1.5; color: rgba(255,255,255,0.6); }

        /* 🌟 暗黑专属徽章体系 */
        .glass-badge { padding: 5px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 800; display: inline-block; border: 1px solid transparent; }
        
        /* 性别 */
        .bg-male { background: rgba(56, 189, 248, 0.1); color: #7dd3fc; border-color: rgba(56, 189, 248, 0.3); }
        .bg-female { background: rgba(244, 114, 182, 0.1); color: #f472b6; border-color: rgba(244, 114, 182, 0.3); }
        
        /* 院系 */
        .bg-fac { background: rgba(255, 255, 255, 0.05); color: rgba(255, 255, 255, 0.7); border-color: rgba(255, 255, 255, 0.2); }
        
        /* 支付状态 */
        .badge-payment-pending { background: rgba(245, 158, 11, 0.15); color: #fbbf24; border-color: rgba(245, 158, 11, 0.4); }
        .badge-payment-verified { background: rgba(16, 185, 129, 0.15); color: #34d399; border-color: rgba(16, 185, 129, 0.4); }
        .badge-payment-free { background: rgba(255, 255, 255, 0.1); color: #cbd5e1; border-color: rgba(255, 255, 255, 0.3); }
        .badge-payment-rejected { background: rgba(239, 68, 68, 0.15); color: #f87171; border-color: rgba(239, 68, 68, 0.4); }

        /* 导出按钮 */
        .btn-export { background: #10b981; color: #fff !important; padding: 8px 20px; border-radius: 8px; font-weight: 800; text-decoration: none; transition: 0.2s; display: inline-flex; align-items: center; gap: 8px;}
        .btn-export:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4); }
    </style>
</head>
<body class="page-dashboard">

    <header class="ep-navbar" role="banner">
        <div class="ep-container ep-nav-inner">
            <a class="ep-brand" href="organiser_dashboard.php"><span class="ep-brand-dot"></span> Organiser Space</a>
            <nav class="ep-nav-links">
                <a class="ep-btn-outline" href="organiser_dashboard.php" style="border-radius: 8px; padding: 6px 16px;">&laquo; Back to Dashboard</a>
            </nav>
        </div>
    </header>

    <div class="ep-container">
        <div class="list-container">
            
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h2 class="mb-0" style="font-weight: 900; font-size: 2.2rem; color: #fff;">Participant List</h2>
                <a href="organiser_dashboard.php" class="ep-btn-outline" style="border-radius: 8px; padding: 6px 15px;">&laquo; Back</a>
            </div>
            <p style="font-size: 1.1rem; color: rgba(255,255,255,0.6); margin-bottom: 30px;">Event: <strong style="color: var(--accent-gold);"><?= htmlspecialchars($event['event_name']) ?></strong></p>

            <div class="ep-search-bar d-flex justify-content-between align-items-center flex-wrap gap-3">
                
                <form action="organiser_view_participants.php" method="GET" class="d-flex gap-2 flex-grow-1" style="max-width: 600px; margin: 0;">
                    <input type="hidden" name="event_id" value="<?= $event_id ?>">
                    <input type="text" name="search" class="form-control search-input" placeholder="Search by Name, ID or Email..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="ep-btn-gold" style="border-radius: 8px; border: none; padding: 0 20px;">Search</button>
                    <?php if ($search !== ''): ?>
                        <a href="organiser_view_participants.php?event_id=<?= $event_id ?>" class="ep-btn-outline" style="border-radius: 8px; padding: 8px 15px;">Clear</a>
                    <?php endif; ?>
                </form>
                
                <div class="d-flex gap-3 align-items-center">
                    <div style="background: rgba(197, 160, 89, 0.1); border: 1px solid rgba(197, 160, 89, 0.3); color: #fff; padding: 8px 20px; border-radius: 8px; font-weight: bold;">
                        Total: <strong style="color: var(--accent-gold); font-size: 1.1rem;"><?= $total_participants ?></strong>
                    </div>
                    <a href="organiser_view_participants.php?event_id=<?= $event_id ?>&search=<?= urlencode($search) ?>&export=csv" class="btn-export">
                        <span style="font-size: 1.1rem;">📥</span> Export to CSV
                    </a>
                </div>
            </div>

            <div class="glass-table-wrapper">
                <table class="glass-table">
                    <thead>
                        <tr>
                            <th class="text-center">No.</th>
                            <th>Full Name</th>
                            <th>Student ID</th>
                            <th class="text-center">Gender</th>
                            <th>Contact No.</th>
                            <th>UTAR Email</th>
                            <th class="text-center">Faculty</th>
                            <th>Programme</th>
                            <th>Year/Tri</th>
                            <th class="text-center">Payment</th>
                            <th>Registered At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_participants > 0): ?>
                            <?php 
                            $result->data_seek(0); 
                            $count = 1; 
                            while ($row = $result->fetch_assoc()): 
                            ?>
                                <tr>
                                    <td class="text-center" style="color: rgba(255,255,255,0.4);"><?= $count++ ?></td>
                                    <td style="color: #fff; font-weight: bold;"><?= htmlspecialchars($row['full_name']) ?></td>
                                    <td style="color: rgba(255,255,255,0.9);"><?= htmlspecialchars($row['student_id']) ?></td>
                                    <td class="text-center">
                                        <?php if($row['gender'] == 'Male'): ?>
                                            <span class="glass-badge bg-male">Male</span>
                                        <?php else: ?>
                                            <span class="glass-badge bg-female">Female</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color: rgba(255,255,255,0.9);"><?= htmlspecialchars($row['contact_number']) ?></td>
                                    <td style="color: var(--accent-gold);"><?= htmlspecialchars($row['utar_email']) ?></td>
                                    <td class="text-center"><span class="glass-badge bg-fac"><?= htmlspecialchars($row['faculty']) ?></span></td>
                                    
                                    <td class="prog-col"><?= htmlspecialchars($row['programme']) ?></td>
                                    
                                    <td style="color: rgba(255,255,255,0.9);"><?= htmlspecialchars($row['year_trimester']) ?></td>
                                    
                                    <td class="text-center">
                                        <?php if ($row['payment_status'] === 'verified'): ?>
                                            <span class="glass-badge badge-payment-verified">Verified</span>
                                        <?php elseif ($row['payment_status'] === 'pending'): ?>
                                            <span class="glass-badge badge-payment-pending">Pending</span>
                                        <?php elseif ($row['payment_status'] === 'rejected'): ?>
                                            <span class="glass-badge badge-payment-rejected">Rejected</span>
                                        <?php else: ?>
                                            <span class="glass-badge badge-payment-free">Free</span>
                                        <?php endif; ?>
                                    </td>

                                    <td style="color: rgba(255,255,255,0.4); font-size: 0.85rem;">
                                        <?= date('d M Y, H:i', strtotime($row['registered_at'])) ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="text-center py-5">
                                    <div style="font-size: 3rem; margin-bottom: 10px; opacity: 0.8;">📭</div>
                                    <h5 style="color: #fff; font-weight: bold;">No participants found.</h5>
                                    <?php if ($search !== '') echo "<p style='color: rgba(255,255,255,0.5);'>Try a different search term.</p>"; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</body>
</html>