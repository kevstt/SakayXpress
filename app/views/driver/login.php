<?php
if (isset($_SESSION['driver'])) { header('Location: '.url('/driver/dashboard')); exit; }
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Driver Login — SakayXpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/public/css/app.css') ?>">
<script>(function(){ const t=localStorage.getItem('sx_theme')||'light'; document.documentElement.setAttribute('data-theme',t); })();</script>
<style>
body{font-family:'Inter',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:30px 16px;}
[data-theme="light"] body{background:linear-gradient(135deg,#f0f9ff,#e0f2fe,#fdf4ff);}
[data-theme="dark"]  body{background:linear-gradient(-45deg,#0f0c29,#1e1b4b,#0f172a);}
.auth-card{background:var(--card);border:1px solid var(--card-border);border-radius:22px;padding:44px 40px;width:100%;max-width:440px;box-shadow:var(--shadow-lg);}
</style>
</head>
<body>
<div class="auth-card">
  <div style="text-align:center;margin-bottom:28px;">
    <div style="font-size:2.4rem;"></div>
    <div style="font-size:1.4rem;font-weight:800;color:var(--primary);margin-top:6px;"></div>
    <div style="font-size:.88rem;color:var(--text3);">SakayXpress — Driver Login</div>
  </div>

  <?php $e=get_flash('error'); if($e) echo '<div class="flash flash-err mb-3">⚠️ '.esc($e).'</div>'; ?>

  <form method="POST" action="<?= url('/driver/login') ?>">
    <div class="form-group"><label>Email Address</label><input type="email" name="email" placeholder="driver@email.com" required autofocus></div>
    <div class="form-group" style="margin-bottom:22px;"><label>Password</label><input type="password" name="password" placeholder="••••••••" required></div>
    <button type="submit" class="btn btn-primary btn-full" style="padding:13px;font-size:1rem;">Sign In →</button>
  </form>

  <div style="text-align:center;margin-top:18px;font-size:.84rem;color:var(--text3);">
    <a href="<?= url('/login') ?>" style="color:var(--text3);text-decoration:none;">← Back to Passenger Login</a>
  </div>
  <div style="text-align:center;margin-top:8px;font-size:.82rem;color:var(--text3);">
    Contact your admin for account credentials.
  </div>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>
