<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
auto_update_trip_status();
function sblink($href, $icon, $label, $uri) {
    $base   = parse_url(APP_URL, PHP_URL_PATH) ?? '';
    $full   = $base . $href;
    $active = (strpos($uri, $href) !== false && strlen($href) > 7);
    $cls    = $active ? 'sb-nav-item active' : 'sb-nav-item';
    return "<a href='" . url($href) . "' class='{$cls}'><span>{$icon}</span>" . esc($label) . "</a>";
}
$admin    = $_SESSION['admin'];
$initials = name_initials($admin['full_name']); // e.g. "KB" for "Kevin Balita"
?>
<!DOCTYPE html>
<html lang="<?= esc(get_lang()) ?>" data-theme="<?= esc(get_theme()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>SakayXpress Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/public/css/app.css') ?>">
<script>
(function(){ const t=localStorage.getItem('sx_theme')||'light'; document.documentElement.setAttribute('data-theme',t); })();
</script>
</head>
<body>

<div class="sidebar">
  <div class="sb-logo">
    <h2>
      <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" style="vertical-align:middle;margin-right:6px;flex-shrink:0;">
        <path d="M4 16c0 .88.39 1.67 1 2.22V20a1 1 0 0 0 1 1h1a1 1 0 0 0 1-1v-1h8v1a1 1 0 0 0 1 1h1a1 1 0 0 0 1-1v-1.78A2.99 2.99 0 0 0 20 16V6c0-3.5-3.58-4-8-4s-8 .5-8 4v10zm3.5 1a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm9 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zM6 6h12v5H6V6z"/>
      </svg>SakayXpress
    </h2>
    <p>Control Center</p>
  </div>
  <nav style="padding:6px 0; flex:1;">
    <div class="sb-section">Overview</div>
    <?= sblink('/admin/dashboard',  '🏠', 'Dashboard',    $uri) ?>
    <?= sblink('/admin/analytics',  '📊', 'Analytics',    $uri) ?>
    <div class="sb-section">Operations</div>
    <?= sblink('/admin/bookings',   '🎫', 'Bookings',      $uri) ?>
    <?= sblink('/admin/payments',   '💳', 'Payments',      $uri) ?>
    <?= sblink('/admin/history',    '📋', 'History',       $uri) ?>
    <div class="sb-section">Management</div>
    <?= sblink('/admin/manage-trips',   '🗓️', 'Trips',      $uri) ?>
    <?= sblink('/admin/manage-routes',  '🗺️', 'Routes',     $uri) ?>
    <?= sblink('/admin/manage-buses',   '🚌', 'Buses',      $uri) ?>
    <?= sblink('/admin/manage-drivers', '👨‍✈️', 'Drivers',  $uri) ?>
    <?= sblink('/admin/manage-users',   '👥', 'Passengers', $uri) ?>
    <?= sblink('/admin/manage-home',    '🖼️', 'Homepage',  $uri) ?>
    <div class="sb-section">Account</div>
    <?= sblink('/admin/profile',    '👤', 'My Profile',   $uri) ?>
  </nav>
  <div class="sb-bottom">
    <div style="padding:12px 18px; display:flex; align-items:center; gap:10px;">
      <!-- KB-style initials avatar -->
      <div class="avatar-initials" style="background:#fff;color:#0a0a0a;font-size:.72rem;width:34px;height:34px;">
        <?= esc($initials) ?>
      </div>
      <div style="overflow:hidden;">
        <div style="font-size:.82rem;font-weight:700;color:var(--sidebar-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= esc($admin['full_name']) ?></div>
        <div style="font-size:.68rem;color:var(--sidebar-text2);">Super Admin</div>
      </div>
    </div>
    <!-- Philippine Real-Time Clock -->
    <div style="padding:6px 18px 4px;text-align:center;">
      <div id="sb-clock" style="font-size:.92rem;font-weight:700;color:var(--sidebar-text);letter-spacing:.5px;font-family:'DM Mono',monospace;">--:-- --</div>
      <div style="font-size:.62rem;color:var(--sidebar-text2);letter-spacing:.5px;">Philippines Time (PHT)</div>
    </div>
    <script>
    (function phClock(){
      function tick(){
        var now = new Date();
        var ph  = new Date(now.toLocaleString('en-US',{timeZone:'Asia/Manila'}));
        var h   = ph.getHours();
        var m   = ph.getMinutes();
        var ampm= h >= 12 ? 'PM' : 'AM';
        h = h % 12; if(h===0) h=12;
        var el = document.getElementById('sb-clock');
        if(el) el.textContent = h + ':' + (m<10?'0':'')+m + ' ' + ampm;
      }
      tick();
      setInterval(tick, 1000);
    })();
    </script>
    <a href="javascript:void(0)" onclick="toggleTheme()" id="theme-toggle"
       style="display:flex;align-items:center;gap:8px;padding:8px 18px;text-decoration:none;color:var(--sidebar-text2);font-size:.78rem;cursor:pointer;">
       ◑ Dark Mode
    </a>
    <!-- Language Switcher -->
    <div style="padding:4px 18px 6px; position:relative;">
      <select onchange="window.location='/<?= ltrim(APP_URL,'http://localhost') ?>/lang/'+this.value"
              style="font-size:.75rem;padding:6px 10px;width:100%;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1);color:var(--sidebar-text);border-radius:6px;">
        <?php foreach(SUPPORTED_LANGUAGES as $code => $name): ?>
        <option value="<?= $code ?>" <?= get_lang()===$code?'selected':'' ?>><?= esc($name) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <a href="<?= url('/admin/logout') ?>"
       style="display:flex;align-items:center;gap:8px;padding:9px 18px;text-decoration:none;color:#f87171;font-size:.8rem;font-weight:600;">
      ✕ Logout
    </a>
  </div>
</div>

<div class="main-content">
<?php
$s = get_flash('success'); $e = get_flash('error');
if ($s) echo '<div class="flash flash-ok">✅ '.esc($s).'</div>';
if ($e) echo '<div class="flash flash-err">⚠️ '.esc($e).'</div>';
?>