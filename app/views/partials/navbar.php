<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$cart_count = count($_SESSION['cart'] ?? []);
function ulink($href, $label, $uri) {
    $base   = parse_url(APP_URL, PHP_URL_PATH) ?? '';
    $active = ($uri === $base.$href || rtrim($uri,'/') === $base.rtrim($href,'/'));
    return "<a href='".url($href)."' class='".($active?'active':'')."'>".esc($label)."</a>";
}
?>
<!DOCTYPE html>
<html lang="<?= esc(get_lang()) ?>" data-theme="<?= esc(get_theme()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>SakayXpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/public/css/app.css') ?>">
<script>(function(){ const t=localStorage.getItem('sx_theme')||'light'; document.documentElement.setAttribute('data-theme',t); })();</script>
</head>
<body>

<style>
.nav-links { display: flex; align-items: center; gap: 8px; flex-wrap: nowrap; white-space: nowrap; }
.nav-links a, .nav-links button, .nav-links select { white-space: nowrap; }
</style>
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= url('/') ?>" class="nav-logo">SakayXpress</a>
    <div class="nav-links">
      <?= ulink('/','Home',$uri) ?>
      <?= ulink('/trips','Browse Trips',$uri) ?>
      <?= ulink('/cart', ' Cart' . ($cart_count > 0 ? " <span class='nav-cart-badge'>{$cart_count}</span>" : ''), $uri) ?>
      <?= ulink('/profile',' Profile',$uri) ?>
      <!-- Philippine Clock -->
      <span id="user-ph-clock" style="font-size:.78rem;font-weight:700;color:var(--text2);letter-spacing:.3px;font-family:monospace;min-width:62px;text-align:center;">--:-- --</span>
      <script>
      (function(){function tick(){var n=new Date(),p=new Date(n.toLocaleString('en-US',{timeZone:'Asia/Manila'})),h=p.getHours(),m=p.getMinutes(),ap=h>=12?'PM':'AM';h=h%12;if(!h)h=12;var el=document.getElementById('user-ph-clock');if(el)el.textContent=h+':'+(m<10?'0':'')+m+' '+ap;}tick();setInterval(tick,1000);})();
      </script>
      <!-- Theme toggle -->
      <button onclick="toggleTheme()" id="theme-toggle"
              style="background:none;border:1px solid var(--card-border);color:var(--text2);border-radius:var(--radius-sm);padding:6px 11px;font-size:.8rem;cursor:pointer;">
        🌙
      </button>
      <!-- Language -->
      <select onchange="window.location='<?= url('/lang/') ?>'+this.value"
              style="font-size:.78rem;padding:6px 10px;background:var(--input-bg);border:1px solid var(--input-border);color:var(--text);border-radius:var(--radius-sm);">
        <?php foreach(SUPPORTED_LANGUAGES as $code => $name): ?>
        <option value="<?= $code ?>" <?= get_lang()===$code?'selected':'' ?>><?= esc($name) ?></option>
        <?php endforeach; ?>
      </select>
      <a href="<?= url('/logout') ?>" style="color:var(--danger);font-weight:600;font-size:.88rem;">Logout</a>
    </div>
  </div>
</nav>

<div class="page-wrap" style="max-width:1200px;margin:0 auto;padding:36px 28px;">
<?php
$s = get_flash('success'); $e = get_flash('error');
if ($s) echo '<div class="flash flash-ok">✅ '.esc($s).'</div>';
if ($e) echo '<div class="flash flash-err">⚠️ '.esc($e).'</div>';
?>