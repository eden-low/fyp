<?php
session_start();
if (isset($_SESSION['role'])) { header("Location: index.php"); exit(); }
$msg = isset($_GET['msg']) ? urldecode($_GET['msg']) : '';
$err = isset($_GET['err']) ? urldecode($_GET['err']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register - UTAR EPMS</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style01.css">
  <link rel="stylesheet" href="Mstyle.css"> <style>
      .page-login .ep-auth-card { box-shadow: 0 0 0 2px rgba(197,160,89,0.3) inset, 0 10px 36px rgba(0,0,0,0.6), 0 0 22px 6px rgba(197,160,89,0.15) !important; background: rgba(10,31,28,0.7); max-width: 580px; }
      .page-login .ep-btn { background: var(--accent-gold); color: #000; font-weight:bold; }
      .page-login .ep-input { background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #fff; width:100%; padding:10px 15px; border-radius:20px; outline:none; }
      .page-login .ep-input:focus { border-color: var(--accent-gold); }
      .form-row { margin-bottom: 15px; text-align: left; }
      .form-row label { color:rgba(255,255,255,0.7); font-weight:bold; display:block; margin-bottom:5px; }
      .flex-row { display: flex; gap: 15px; }
      .flex-row > div { flex: 1; }
  </style>
</head>
<body class="page-login">
  <header class="ep-navbar">
    <div class="ep-container ep-nav-inner">
      <a class="ep-brand" href="index.php"><span class="ep-brand-dot"></span> UTAR EPMS</a>
      <nav class="ep-nav-links"><a class="ep-link" href="login.php">Login</a></nav>
    </div>
  </header>
  <main class="ep-auth">
    <div class="ep-auth-card">
      <div style="width:60px; height:60px; background:var(--accent-gold); border-radius:50%; margin:0 auto 10px; display:flex; align-items:center; justify-content:center;">
          <svg viewBox="0 0 24 24" style="width:30px; fill:#000;"><path d="M15 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm-9-2V7H4v3H1v2h3v3h2v-3h3v-2H6zm9 4c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
      </div>
      <h2 style="color:#fff; margin-bottom:15px;">Create Account</h2>
      <?php if ($msg): ?><div class="ep-alert ep-alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
      <?php if ($err): ?><div class="ep-alert ep-alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

      <form action="processregister.php" method="POST" enctype="multipart/form-data">
        <div class="form-row"><label>Profile Picture (Optional)</label><input type="file" name="profile_pic" class="ep-input" accept="image/*" style="padding:7px 15px;"></div>
        <div class="form-row"><label>Full Name</label><input type="text" name="full_name" class="ep-input" required></div>
        <div class="flex-row">
            <div class="form-row"><label>Username</label><input type="text" name="username" class="ep-input" required></div>
            <div class="form-row"><label>UTAR ID / IC</label><input type="text" name="utar_id" class="ep-input" required></div>
        </div>
        <div class="flex-row">
            <div class="form-row"><label>Email</label><input type="email" name="email" class="ep-input" required></div>
            <div class="form-row"><label>Contact (WhatsApp)</label><input type="tel" name="contact_number" class="ep-input" required></div>
        </div>
        <div class="flex-row">
            <div class="form-row"><label>Password</label><input type="password" name="password" class="ep-input" minlength="6" required></div>
            <div class="form-row"><label>Confirm</label><input type="password" name="confirm_password" class="ep-input" minlength="6" required></div>
        </div>
        <button type="submit" class="ep-btn" style="width:100%; border-radius:50px; padding:12px; margin-top:10px;">Create Account</button>
      </form>
      <p style="margin-top:20px; color:rgba(255,255,255,0.5);">Already have an account? <a href="login.php" style="color:var(--accent-gold); text-decoration:none;">Login here</a></p>
    </div>
  </main>
</body>
</html>