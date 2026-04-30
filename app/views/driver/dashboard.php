<?php
require_once APP_ROOT . '/app/middleware/auth_driver.php';
auth_driver();
$driver_acc = $_SESSION['driver'];
$driver     = db()->table('driver')->where('driver_id',$driver_acc['driver_id'])->get();

// Today's trips for this driver
$all_trips = db()->table('trip')->where('driver_id',$driver['driver_id'])->get_all() ?: [];
$today_trips = array_filter($all_trips, fn($t) => $t['departure_date'] === date('Y-m-d'));
$upcoming    = array_filter($all_trips, fn($t) => $t['departure_date'] > date('Y-m-d') && $t['status']==='active');
foreach ($all_trips as &$t) {
    $t['route']    = db()->table('route')->where('route_id',$t['route_id'])->get();
    $t['bus']      = db()->table('bus')->where('bus_id',$t['bus_id'])->get();
    $t['capacity'] = $t['bus']['capacity'] ?? 0;

    // Get active bookings for THIS trip only (not cancelled)
    $trip_bookings = array_filter(
        db()->table('booking')->where('trip_id',$t['trip_id'])->get_all() ?: [],
        fn($b) => $b['payment_status'] !== 'cancelled'
    );

    // Count taken (driver walk-in) vs booked (online user) per trip booking
    $t['taken']  = 0;
    $t['booked'] = 0;
    foreach ($trip_bookings as $bk) {
        $seat = db()->table('seat')->where('seat_id',$bk['seat_id'])->get();
        if ($seat && $seat['status'] === 'taken') $t['taken']++;
        elseif ($seat && $seat['status'] === 'booked') $t['booked']++;
    }
    $t['available'] = $t['capacity'] - $t['taken'] - $t['booked'];
    if ($t['available'] < 0) $t['available'] = 0;
} unset($t);
$today_trips = array_filter($all_trips, fn($t) => $t['departure_date'] === date('Y-m-d'));
$upcoming    = array_filter($all_trips, fn($t) => $t['departure_date'] > date('Y-m-d') && $t['status']==='active');
$gmap_key    = GOOGLE_MAPS_API_KEY;
?>
<!DOCTYPE html>
<html lang="<?= esc(get_lang()) ?>" data-theme="<?= esc(get_theme()) ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Driver Dashboard — SakayXpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/public/css/app.css') ?>">
<script>(function(){ const t=localStorage.getItem('sx_theme')||'light'; document.documentElement.setAttribute('data-theme',t); })();</script>
</head>
<body>

<!-- Driver Navbar -->
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= url('/driver/dashboard') ?>" class="nav-logo"></a>
    <div class="nav-links">
      <a href="<?= url('/driver/profile') ?>">👤 Profile</a>
      <button onclick="toggleTheme()" id="theme-toggle" style="background:none;border:1px solid var(--card-border);color:var(--text2);border-radius:var(--radius-sm);padding:6px 11px;font-size:.8rem;cursor:pointer;">🌙</button>
      <a href="<?= url('/driver/logout') ?>" style="color:var(--danger);font-weight:600;font-size:.88rem;">Logout</a>
    </div>
  </div>
</nav>

<div style="max-width:1100px;margin:0 auto;padding:32px 24px;">
<?php $s=get_flash('success'); $e=get_flash('error');
if($s) echo '<div class="flash flash-ok">✅ '.esc($s).'</div>';
if($e) echo '<div class="flash flash-err">⚠️ '.esc($e).'</div>'; ?>

<div class="page-header">
  <div class="page-title">Good <?= date('H')<12?'Morning':( date('H')<18?'Afternoon':'Evening') ?>, <?= esc($driver['full_name']) ?>! 👋</div>
  <div class="page-sub"><?= date('l, F d Y') ?> — License: <?= esc($driver['license_no']??'N/A') ?></div>
</div>

<!-- KPIs -->
<div class="kpi-grid" style="margin-bottom:28px;">
  <div class="kpi-card"><div class="kpi-icon">🗓️</div><div class="kpi-value" style="color:var(--primary);"><?= count($today_trips) ?></div><div class="kpi-label">Today's Trips</div></div>
  <div class="kpi-card"><div class="kpi-icon">📅</div><div class="kpi-value" style="color:var(--accent);"><?= count($upcoming) ?></div><div class="kpi-label">Upcoming</div></div>
  <div class="kpi-card"><div class="kpi-icon">🎫</div><div class="kpi-value" style="color:var(--success);"><?= count($all_trips) ?></div><div class="kpi-label">Total Trips</div></div>
</div>

<!-- Share Location Card -->
<div class="card" style="padding:22px;margin-bottom:24px;border-left:4px solid var(--primary);">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
      <div style="font-weight:700;font-size:1rem;color:var(--text);">📍 Share Your Location</div>
      <div style="font-size:.84rem;color:var(--text3);margin-top:4px;">Allow passengers to track your bus in real-time.</div>
    </div>
    <div class="flex gap-2 flex-wrap">
      <select id="location-trip-select" style="min-width:200px;">
        <option value="">— Select Active Trip —</option>
        <?php foreach(array_merge(iterator_to_array(new ArrayIterator($today_trips)),[]) as $t):
          if (!in_array($t['status'],['active','ontrip'])) continue; ?>
        <option value="<?= $t['trip_id'] ?>"><?= esc($t['route']['origin']??'?') ?> → <?= esc($t['route']['destination']??'?') ?> (<?= date('h:i A',strtotime($t['departure_time'])) ?>)</option>
        <?php endforeach; ?>
      </select>
      <button onclick="startLocationSharing()" class="btn btn-primary" id="share-btn">📍 Start Sharing</button>
      <button onclick="stopLocationSharing()" class="btn btn-danger" id="stop-btn" style="display:none;">⏹ Stop</button>
    </div>
  </div>
  <div id="location-status" style="margin-top:12px;font-size:.82rem;color:var(--text3);"></div>
</div>

<!-- Today's Trips -->
<h3 style="font-size:1rem;font-weight:700;margin-bottom:14px;color:var(--text);">Today's Trips</h3>
<?php if(empty($today_trips)): ?>
<div class="card" style="padding:40px;text-align:center;color:var(--text3);">No trips scheduled for today.</div>
<?php else: ?>
<div class="card overflow-x mb-4">
  <table>
    <thead><tr><th>Route</th><th>Bus</th><th>Departure</th><th>Passengers</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach($today_trips as $t): ?>
    <tr>
      <td class="font-bold" style="color:var(--text);"><?= esc($t['route']['origin']??'?') ?> → <?= esc($t['route']['destination']??'?') ?></td>
      <td class="text-sm"><?= esc($t['bus']['bus_no']??'N/A') ?> · <?= esc($t['bus']['plate_no']??'') ?></td>
      <td class="text-sm"><?= date('h:i A', strtotime($t['departure_time'])) ?></td>
      <td>
        <div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center;">
          <?php if($t['taken'] > 0): ?>
          <span style="background:rgba(245,158,11,.15);color:#b45309;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:700;" title="Walk-in (Taken)">
            🟠 <?= $t['taken'] ?> Taken
          </span>
          <?php endif; ?>
          <?php if($t['booked'] > 0): ?>
          <span style="background:rgba(239,68,68,.1);color:#dc2626;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:700;" title="Online Booking">
            🔴 <?= $t['booked'] ?> Booked
          </span>
          <?php endif; ?>
          <span style="background:rgba(34,197,94,.1);color:#16a34a;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:700;" title="Available">
            🟢 <?= $t['available'] ?> Free
          </span>
        </div>
      </td>
      <td><?= badge($t['status'],['ontrip'=>['#8b5cf6','On Trip']]) ?></td>
      <td><a href="<?= url('/driver/trip/'.$t['trip_id']) ?>" class="btn btn-primary btn-sm">View Details</a></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<!-- Upcoming Trips -->
<?php if (!empty($upcoming)): ?>
<h3 style="font-size:1rem;font-weight:700;margin-bottom:14px;color:var(--text);">Upcoming Trips</h3>
<div class="card overflow-x">
  <table>
    <thead><tr><th>Route</th><th>Date</th><th>Departure</th><th>Bus</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach($upcoming as $t): ?>
    <tr>
      <td class="font-bold" style="color:var(--text);"><?= esc($t['route']['origin']??'?') ?> → <?= esc($t['route']['destination']??'?') ?></td>
      <td class="text-sm"><?= date('M d, Y', strtotime($t['departure_date'])) ?></td>
      <td class="text-sm"><?= date('h:i A', strtotime($t['departure_time'])) ?></td>
      <td class="text-sm"><?= esc($t['bus']['bus_no']??'N/A') ?></td>
      <td><?= badge($t['status']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
</div>

<script src="<?= url('/public/js/app.js') ?>"></script>
<script>
let locationInterval = null;
function startLocationSharing() {
  const tripId = document.getElementById('location-trip-select').value;
  if (!tripId) { alert('Please select a trip first.'); return; }
  if (!navigator.geolocation) { alert('Geolocation not supported.'); return; }
  document.getElementById('share-btn').style.display='none';
  document.getElementById('stop-btn').style.display='inline-flex';
  document.getElementById('location-status').textContent = '📍 Sharing location...';
  function sendLocation() {
    navigator.geolocation.getCurrentPosition(function(pos) {
      fetch('<?= url('/driver/update-location') ?>', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'trip_id='+tripId+'&lat='+pos.coords.latitude+'&lng='+pos.coords.longitude
      });
      document.getElementById('location-status').textContent = '✅ Last sent: '+new Date().toLocaleTimeString()+' — Lat:'+pos.coords.latitude.toFixed(5)+', Lng:'+pos.coords.longitude.toFixed(5);
    });
  }
  sendLocation();
  locationInterval = setInterval(sendLocation, 10000);
}
function stopLocationSharing() {
  if (locationInterval) clearInterval(locationInterval);
  document.getElementById('share-btn').style.display='inline-flex';
  document.getElementById('stop-btn').style.display='none';
  document.getElementById('location-status').textContent = '⏹ Location sharing stopped.';
}
</script>
</body></html>