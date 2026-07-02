<?php
session_start();
if (!empty($_SESSION['role'])) {
    if ($_SESSION['role'] === 'staff') { header("Location: staff_dashboard.php"); exit(); } 
    elseif ($_SESSION['role'] === 'organiser') { header("Location: organiser_dashboard.php"); exit(); } 
    else { header("Location: participant_dashboard.php"); exit(); }
}
$error = isset($_GET['err']) ? urldecode($_GET['err']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login - UTAR EPMS</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style01.css">
  <link rel="stylesheet" href="Mstyle.css"> <style>
      .page-login .ep-auth-card { box-shadow: 0 0 0 2px rgba(197,160,89,0.3) inset, 0 10px 36px rgba(0,0,0,0.6), 0 0 22px 6px rgba(197,160,89,0.15) !important; background: rgba(10,31,28,0.7); }
      .page-login .ep-btn { background: var(--accent-gold); color: #000; font-weight:bold; }
      .page-login .ep-input { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; }
      .page-login .ep-input:focus { border-color: var(--accent-gold); }
  </style>
</head>
<body class="page-login">
  <header class="ep-navbar">
    <div class="ep-container ep-nav-inner">
      <a class="ep-brand" href="index.php"><span class="ep-brand-dot"></span> UTAR EPMS</a>
      <nav class="ep-nav-links"><a class="ep-link" href="register.php">Register</a></nav>
    </div>
  </header>
  <main class="ep-auth">
    <div class="ep-auth-card">
      <div style="width:70px; height:70px; background:var(--accent-gold); border-radius:50%; margin:0 auto 15px; display:flex; align-items:center; justify-content:center;">
          <svg viewBox="0 0 24 24" style="width:40px; fill:#000;"><path d="M12 12c2.761 0 5-2.686 5-6s-2.239-6-5-6-5 2.686-5 6 2.239 6 5 6zm0 2c-4.418 0-8 3.134-8 7v1h16v-1c0-3.866-3.582-7-8-7z"/></svg>
      </div>
      <h1 class="ep-auth-title" style="color:#fff;">Login</h1>
      <?php if (!empty($error)): ?><div class="ep-alert ep-alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form action="processlogin.php" method="POST" style="text-align:left;">
        <div style="margin-bottom:15px;"><label style="color:rgba(255,255,255,0.7); font-weight:bold;">Username or Email</label><input type="text" name="username" class="ep-input" required></div>
        <div style="margin-bottom:20px;"><label style="color:rgba(255,255,255,0.7); font-weight:bold;">Password</label><input type="password" name="password" class="ep-input" required></div>
        <button type="submit" class="ep-btn" style="width:100%; border-radius:50px; padding:12px;">Login</button>
      </form>
      <p style="margin-top:20px; color:rgba(255,255,255,0.5);">Don’t have an account? <a href="register.php" style="color:var(--accent-gold); text-decoration:none;">Register</a></p>
    </div>
  </main>
</body>
</html>