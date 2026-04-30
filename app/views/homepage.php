<?php
$c = db()->table('homepage_content')->get();
if (!$c) $c = ['hero_title'=>'Travel Smarter with SakayXpress','hero_subtitle'=>'Book your seat online, fast and easy.',
    'feature1_title'=>'Easy Booking','feature1_desc'=>'Reserve your seat in minutes from anywhere.',
    'feature2_title'=>'Best Prices','feature2_desc'=>'No hidden charges. Transparent fares.',
    'feature3_title'=>'Safe & Comfortable','feature3_desc'=>'Verified drivers. Track your bus live.'];
$trips_count  = db()->table('trip')->count();
$routes_count = db()->table('route')->count();
$logged = isset($_SESSION['passenger']);
$lang   = get_lang();
$theme  = get_theme();
?>
<!DOCTYPE html>
<html lang="<?= esc($lang) ?>" data-theme="<?= esc($theme) ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>SakayXpress — Online Bus Booking</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/public/css/app.css') ?>">
<script>(function(){ const t=localStorage.getItem('sx_theme')||'light'; document.documentElement.setAttribute('data-theme',t); })();</script>
<style>
.nav-links { display: flex; align-items: center; gap: 8px; flex-wrap: nowrap; white-space: nowrap; }
.nav-links a, .nav-links button, .nav-links select { white-space: nowrap; }
.hero-section { text-align:center; padding: 100px 24px 70px; max-width: 860px; margin: 0 auto; }
.hero-section h1 { font-size: clamp(2.2rem,5vw,3.6rem); font-weight: 900; letter-spacing: -2px; line-height: 1.1; margin-bottom: 20px; white-space: nowrap; }
.hero-section h1 span { color: var(--primary); }
.hero-section p { font-size: 1.15rem; color: var(--text2); margin-bottom: 40px; line-height: 1.75; max-width: 600px; margin-left: auto; margin-right: auto; white-space: nowrap; }
.stats-row { display:flex; justify-content:center; gap: 56px; padding: 0 0 80px; flex-wrap: nowrap; }
.stat-item .num { font-size: 2.4rem; font-weight: 800; color: var(--primary); text-align: center; white-space: nowrap; }
.stat-item .lbl { font-size: .78rem; color: var(--text3); text-transform: uppercase; letter-spacing: 1px; text-align: center; white-space: nowrap; }
.features-section { max-width: 1100px; margin: 0 auto; padding: 0 24px 100px; }
.features-section h2 { text-align: center; font-size: 2rem; font-weight: 700; margin-bottom: 50px; white-space: nowrap; }
.steps-section { max-width: 900px; margin: 0 auto; padding: 0 24px 100px; text-align:center; }
.steps-section h2 { font-size: 2rem; font-weight: 700; margin-bottom: 50px; white-space: nowrap; }
.step-card { background: var(--card); border: 1px solid var(--card-border); border-radius: var(--radius); padding: 28px 20px; box-shadow: var(--shadow); }
.step-num { font-size: 1.8rem; font-weight: 800; color: var(--primary); margin-bottom: 10px; }
footer { text-align:center; padding: 40px 24px; color: var(--text3); font-size: .86rem; border-top: 1px solid var(--card-border); margin-top: 40px; white-space: nowrap; }
.grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
.grid-3 > .card { white-space: nowrap; }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= url('/') ?>" class="nav-logo" style="white-space:nowrap;">SakayXpress</a>
    <div class="nav-links" style="white-space:nowrap;">
      <?php if ($logged): ?>
        <a href="<?= url('/trips') ?>" style="white-space:nowrap;">Browse Trips</a>
        <a href="<?= url('/cart') ?>" style="white-space:nowrap;"> Cart</a>
        <a href="<?= url('/profile') ?>" style="white-space:nowrap;">Profile</a>
      <?php else: ?>
        <a href="<?= url('/login') ?>" style="white-space:nowrap;">Login</a>
      <?php endif; ?>
      <button onclick="toggleTheme()" id="theme-toggle"
              style="background:none;border:1px solid var(--card-border);color:var(--text2);border-radius:var(--radius-sm);padding:6px 12px;font-size:.8rem;cursor:pointer;white-space:nowrap;">🌙</button>
      <select onchange="window.location='<?= url('/lang/') ?>'+this.value"
              style="font-size:.78rem;padding:6px 10px;background:var(--input-bg);border:1px solid var(--input-border);color:var(--text);border-radius:var(--radius-sm);white-space:nowrap;">
        <?php foreach(SUPPORTED_LANGUAGES as $code => $name): ?>
        <option value="<?= $code ?>" <?= get_lang()===$code?'selected':'' ?>><?= esc($name) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if ($logged): ?>
        <a href="<?= url('/logout') ?>" style="color:var(--danger);font-weight:600;font-size:.88rem;white-space:nowrap;">Logout</a>
      <?php else: ?>
        <a href="<?= url('/register') ?>" class="btn btn-primary" style="padding:8px 18px;font-size:.88rem;white-space:nowrap;">Sign Up Free</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<?php if (isset($_SESSION['flash_success'])): ?>
<div style="background:rgba(34,197,94,.1);border:1px solid rgba(34,197,94,.25);color:var(--success);padding:12px 24px;text-align:center;font-size:.88rem;font-weight:500;">
  ✅ <?= esc($_SESSION['flash_success']) ?></div><?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<!-- Hero -->
<section>
  <div class="hero-section">
    <div style="display:inline-block;background:rgba(14,165,233,.08);border:1px solid rgba(14,165,233,.2);color:var(--primary);padding:6px 16px;border-radius:99px;font-size:.82rem;font-weight:600;margin-bottom:20px;">
      Online Bus Booking Platform
    </div>
    <h1><?= esc($c['hero_title']) ?> <span></span></h1>
    <p><?= esc($c['hero_subtitle']) ?></p>
    <div class="flex" style="gap:12px;justify-content:center;flex-wrap:wrap;">
      <?php if ($logged): ?>
        <a href="<?= url('/trips') ?>" class="btn btn-primary btn-lg">Browse Trips →</a>
        <a href="<?= url('/profile') ?>" class="btn btn-outline btn-lg">My Bookings</a>
      <?php else: ?>
        <a href="<?= url('/register') ?>" class="btn btn-primary btn-lg">Get Started Free →</a>
        <a href="<?= url('/login') ?>" class="btn btn-outline btn-lg">Login</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Stats -->
<div class="stats-row">
  <div class="stat-item"><div class="num"><?= $trips_count ?>+</div><div class="lbl">Active Trips</div></div>
  <div class="stat-item"><div class="num"><?= $routes_count ?>+</div><div class="lbl">Routes</div></div>
  <div class="stat-item"><div class="num">24/7</div><div class="lbl">Booking Available</div></div>
  <div class="stat-item"><div class="num">100%</div><div class="lbl">Secure</div></div>
</div>

<!-- Features -->
<section class="features-section">
  <h2>Why Choose SakayXpress?</h2>
  <div class="grid-3">
    <?php $icons=['🚀','💰','🛡️'];
    foreach([1,2,3] as $n): ?>
    <div class="card" style="padding:32px 26px;text-align:center;transition:.25s;white-space:nowrap;" onmouseover="this.style.borderColor='var(--primary)'" onmouseout="this.style.borderColor='var(--card-border)'">
      <div style="font-size:2.6rem;margin-bottom:14px;"><?= $icons[$n-1] ?></div>
      <div style="font-size:1.1rem;font-weight:700;color:var(--text);margin-bottom:10px;"><?= esc($c["feature{$n}_title"]??'') ?></div>
      <div style="color:var(--text2);font-size:.92rem;line-height:1.65;"><?= esc($c["feature{$n}_desc"]??'') ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- How it works -->
<section class="steps-section">
  <h2>How It Works</h2>
  <div class="grid-3" style="grid-template-columns:repeat(4,1fr);">
    <?php $steps=[['1','Register','Create your free account in seconds.'],['2','Browse Trips','Find available trips on your route.'],['3','Pick a Seat','Choose your preferred seat number.'],['4','Confirm & Pay','Checkout and your seat is reserved!']];
    foreach($steps as $s): ?>
    <div class="step-card" style="white-space:nowrap;">
      <div class="step-num"><?= $s[0] ?></div>
      <div style="font-weight:600;color:var(--text);margin-bottom:6px;"><?= $s[1] ?></div>
      <div style="font-size:.84rem;color:var(--text3);"><?= $s[2] ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<footer>© 2025–<?= date('Y') ?> SakayXpress. All rights reserved.</footer>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>
