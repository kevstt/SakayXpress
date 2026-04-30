<?php
require_once APP_ROOT . '/app/middleware/auth_driver.php';
auth_driver();
$acc    = db()->table('drivers_account')->where('driver_account_id',$_SESSION['driver']['driver_account_id'])->get();
$driver = db()->table('driver')->where('driver_id',$acc['driver_id'])->get();
$bus    = $acc['assigned_bus_id'] ? db()->table('bus')->where('bus_id',$acc['assigned_bus_id'])->get() : null;
?>
<!DOCTYPE html>
<html lang="<?= esc(get_lang()) ?>" data-theme="<?= esc(get_theme()) ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Driver Profile — SakayXpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/public/css/app.css') ?>">
<script>(function(){ const t=localStorage.getItem('sx_theme')||'light'; document.documentElement.setAttribute('data-theme',t); })();</script>
</head>
<body>
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= url('/driver/dashboard') ?>" class="nav-logo">SakayXpress</a>
    <div class="nav-links">
      <a href="<?= url('/driver/dashboard') ?>">Dashboard</a>
      <span id="drv-clock-p" style="font-size:.78rem;font-weight:700;color:var(--text2);letter-spacing:.3px;font-family:monospace;min-width:62px;text-align:center;">--:-- --</span>
      <script>(function(){function t(){var n=new Date(),p=new Date(n.toLocaleString('en-US',{timeZone:'Asia/Manila'})),h=p.getHours(),m=p.getMinutes(),a=h>=12?'PM':'AM';h=h%12;if(!h)h=12;var e=document.getElementById('drv-clock-p');if(e)e.textContent=h+':'+(m<10?'0':'')+m+' '+a;}t();setInterval(t,1000);})();</script>
      <a href="<?= url('/driver/logout') ?>" style="color:var(--danger);font-weight:600;font-size:.88rem;">Logout</a>
    </div>
  </div>
</nav>
<div style="max-width:600px;margin:0 auto;padding:36px 24px;">
<a href="<?= url('/driver/dashboard') ?>" class="back-btn">← Dashboard</a>
<?php $s=get_flash('success'); $e=get_flash('error');
if($s) echo '<div class="flash flash-ok">✅ '.esc($s).'</div>';
if($e) echo '<div class="flash flash-err">⚠️ '.esc($e).'</div>'; ?>
<div class="card" style="padding:32px;">
  <div style="text-align:center;margin-bottom:26px;">
    <div style="width:78px;height:78px;background:linear-gradient(135deg,var(--primary),var(--accent));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.9rem;color:#fff;margin:0 auto 14px;">
      <?= strtoupper(substr($driver['full_name']??'D',0,1)) ?>
    </div>
    <div style="font-size:1.15rem;font-weight:800;color:var(--text);"><?= esc($driver['full_name']??'') ?></div>
    <div style="font-size:.82rem;color:var(--text3);"><?= esc($acc['email']??'') ?></div>
    <div style="margin-top:10px;display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
      <?= badge($driver['status']??'active') ?>
    </div>
  </div>

  <div style="background:var(--bg3);border:1px solid var(--card-border);border-radius:var(--radius);padding:16px;margin-bottom:22px;">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:.84rem;">
      <div><span style="color:var(--text3);">License: </span><strong style="color:var(--text);"><?= esc($driver['license_no']??'N/A') ?></strong></div>
      <div><span style="color:var(--text3);">Contact: </span><strong style="color:var(--text);"><?= esc($driver['contact_no']??'N/A') ?></strong></div>
      <div><span style="color:var(--text3);">Address: </span><strong style="color:var(--text);"><?= esc($driver['address']??'N/A') ?></strong></div>
      <?php if($bus): ?>
      <div><span style="color:var(--text3);">Assigned Bus: </span><strong style="color:var(--primary);"><?= esc($bus['bus_no']) ?> (<?= esc($bus['plate_no']) ?>)</strong></div>
      <?php endif; ?>
    </div>
  </div>

  <form method="POST" action="<?= url('/driver/profile/update') ?>">
    <div class="form-group"><label>Personal Info / Notes</label>
      <textarea name="personal_info" rows="3" placeholder="Add notes about yourself..."><?= esc($acc['personal_info']??'') ?></textarea></div>
    <div class="form-group mb-4"><label>New Password (leave blank)</label>
      <input type="password" name="password" placeholder="••••••••" minlength="6"></div>
    <button type="submit" class="btn btn-primary btn-full">Update Profile</button>
  </form>
</div>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>