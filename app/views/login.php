<?php
if (isset($_SESSION['passenger'])) { header('Location: '.url('/')); exit; }
if (isset($_SESSION['admin']))     { header('Location: '.url('/admin/dashboard')); exit; }
?>
<!DOCTYPE html>
<html lang="<?= esc(get_lang()) ?>" data-theme="<?= esc(get_theme()) ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login — SakayXpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/public/css/app.css') ?>">
<script>(function(){ const t=localStorage.getItem('sx_theme')||'light'; document.documentElement.setAttribute('data-theme',t); })();</script>
<style>
body{font-family:'Inter',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:30px 16px;}
[data-theme="light"] body{background:linear-gradient(135deg,#e0f2fe,#f0f9ff,#f0fdf4);}
[data-theme="dark"]  body{background:linear-gradient(-45deg,#0f0c29,#1e1b4b,#0f172a,#020617);}
.auth-card{background:var(--card);border:1px solid var(--card-border);border-radius:22px;padding:44px 40px;width:100%;max-width:440px;box-shadow:var(--shadow-lg);}
</style>
</head>
<body>
<div class="auth-card">
  <div style="text-align:center;margin-bottom:30px;">
    <div style="font-size:1.5rem;font-weight:800;color:var(--primary);margin-top:6px;">SakayXpress</div>
    <div style="font-size:.88rem;color:var(--text3);margin-top:4px;">Welcome back! Please sign in.</div>
  </div>

  <?php $s=get_flash('success'); $e=get_flash('error');
  if($s) echo '<div class="flash flash-ok mb-3">✅ '.esc($s).'</div>';
  if($e) echo '<div class="flash flash-err mb-3">⚠️ '.esc($e).'</div>'; ?>

  <form method="POST" action="<?= url('/login') ?>">
    <div class="form-group"><label>Email Address</label>
      <input type="email" name="email" placeholder="you@example.com" required autofocus></div>
    <div class="form-group" style="margin-bottom:22px;"><label>Password</label>
      <input type="password" name="password" placeholder="••••••••" required></div>
    <button type="submit" class="btn btn-primary btn-full" style="padding:13px;font-size:1rem;">Sign In →</button>
  </form>

  <div style="text-align:center;margin-top:20px;font-size:.88rem;color:var(--text3);">
    No account? <a href="<?= url('/register') ?>" style="color:var(--primary);font-weight:600;text-decoration:none;">Create one free</a>
  </div>
  <div style="display:flex;justify-content:center;gap:10px;margin-top:22px;padding-top:18px;border-top:1px solid var(--card-border);">
    <button onclick="toggleTheme()" id="theme-toggle"
      style="background:none;border:1px solid var(--card-border);color:var(--text2);border-radius:var(--radius-sm);padding:5px 12px;font-size:.78rem;cursor:pointer;">🌙 Dark Mode</button>
    <select onchange="window.location='<?= url('/lang/') ?>'+this.value"
      style="font-size:.78rem;padding:5px 10px;background:var(--input-bg);border:1px solid var(--input-border);color:var(--text);border-radius:var(--radius-sm);">
      <?php foreach(SUPPORTED_LANGUAGES as $code => $name): ?>
      <option value="<?= $code ?>" <?= get_lang()===$code?'selected':'' ?>><?= esc($name) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>