<?php
require_once APP_ROOT . '/app/views/partials/navbar.php';
$trip_id = (int)segment(2);
$trip    = db()->table('trip')->where('trip_id',$trip_id)->get();
if (!$trip) { flash('error','Trip not found.'); header('Location:'.url('/trips')); exit; }
$route  = db()->table('route')->where('route_id',$trip['route_id'])->get();
$bus    = db()->table('bus')->where('bus_id',$trip['bus_id'])->get();
$driver = db()->table('driver')->where('driver_id',$trip['driver_id'])->get();
?>
<a href="<?= url('/trips') ?>" class="back-btn">← Back to Trips</a>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <div>
    <h1 style="font-size:1.5rem;font-weight:800;color:var(--text);">📍 Live Bus Tracking</h1>
    <p style="color:var(--text3);font-size:.88rem;margin-top:4px;"><?= esc($route['origin']??'?') ?> → <?= esc($route['destination']??'?') ?></p>
  </div>
  <?= badge($trip['status'],['ontrip'=>['#8b5cf6','On Trip'],'active'=>['#22c55e','Active']]) ?>
</div>

<div style="display:grid;grid-template-columns:1fr 280px;gap:22px;align-items:start;">
  <!-- Map -->
  <div class="card" style="overflow:hidden;">
    <div id="bus-track-map" style="width:100%;height:420px;"></div>
    <input type="hidden" id="tracking-trip-id" value="<?= $trip_id ?>">
    <div style="padding:14px 18px;border-top:1px solid var(--card-border);display:flex;justify-content:space-between;align-items:center;">
      <span style="font-size:.82rem;color:var(--text3);">🔄 Auto-refreshes every 10 seconds</span>
      <span id="last-update" style="font-size:.78rem;color:var(--text3);">—</span>
    </div>
  </div>

  <!-- Trip details -->
  <div>
    <div class="card" style="padding:20px;margin-bottom:16px;">
      <div style="font-size:.75rem;font-weight:700;color:var(--text3);text-transform:uppercase;margin-bottom:14px;">Trip Info</div>
      <?php $info=[
        ['🗓️ Date', date('M d, Y',strtotime($trip['departure_date']))],
        ['🕐 Departs', date('h:i A',strtotime($trip['departure_time']))],
        ['🚌 Bus', esc($bus['bus_no']??'N/A').' ('.esc($bus['plate_no']??'').')'],
        ['📍 Distance', number_format($route['distance']??0,1).' km'],
        ['⏱ Est. Time', ($route['est_time']??0).' min'],
        ['💰 Fare', money($trip['fare'])],
      ];
      foreach($info as $i): ?>
      <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--table-border);font-size:.83rem;">
        <span style="color:var(--text3);"><?= $i[0] ?></span>
        <span style="font-weight:600;color:var(--text);"><?= $i[1] ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="card" style="padding:20px;">
      <div style="font-size:.75rem;font-weight:700;color:var(--text3);text-transform:uppercase;margin-bottom:14px;">Driver Info</div>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
        <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:#fff;">
          <?= strtoupper(substr($driver['full_name']??'D',0,1)) ?>
        </div>
        <div>
          <div style="font-weight:700;color:var(--text);"><?= esc($driver['full_name']??'N/A') ?></div>
          <div style="font-size:.78rem;color:var(--text3);">Licensed Driver</div>
        </div>
      </div>
      <?php if($driver['contact_no']??''): ?>
      <div style="font-size:.82rem;color:var(--text2);">📞 <?= esc($driver['contact_no']) ?></div>
      <?php endif; ?>
      <?php if($driver['license_no']??''): ?>
      <div style="font-size:.82rem;color:var(--text2);margin-top:4px;">🪪 <?= esc($driver['license_no']) ?></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($bus['current_lat'] && $bus['current_lat'] != 0): ?>
<div style="margin-top:14px;background:rgba(139,92,246,.08);border:1px solid rgba(139,92,246,.2);border-radius:var(--radius-sm);padding:12px 16px;font-size:.84rem;color:var(--accent);">
  🚌 Bus is currently active at coordinates: <?= $bus['current_lat'] ?>, <?= $bus['current_lng'] ?><br>
  <span style="font-size:.78rem;color:var(--text3);">Last updated: <?= $bus['last_updated']??'N/A' ?></span>
</div>
<?php else: ?>
<div style="margin-top:14px;background:var(--bg3);border:1px solid var(--card-border);border-radius:var(--radius-sm);padding:12px 16px;font-size:.84rem;color:var(--text2);">
  ℹ️ Live bus location not available yet. The bus driver will share their location once the trip begins.
</div>
<?php endif; ?>

</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
  showBusTracking(
    '<?= $bus['current_lat']??0 ?>', '<?= $bus['current_lng']??0 ?>',
    '<?= $route['origin_lat']??0 ?>', '<?= $route['origin_lng']??0 ?>',
    '<?= $route['dest_lat']??0 ?>',   '<?= $route['dest_lng']??0 ?>'
  );
});
</script>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>