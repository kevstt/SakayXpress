<?php
require_once APP_ROOT . '/app/views/partials/navbar.php';
$search = trim($_GET['search'] ?? '');
$date   = trim($_GET['date']   ?? '');
$trips  = db()->table('trip')->where('status','active')->get_all() ?: [];
// Also include ontrip for tracking
$trips_ontrip = db()->table('trip')->where('status','ontrip')->get_all() ?: [];
$trips = array_merge($trips, $trips_ontrip);
$filtered = [];
foreach ($trips as $t) {
    $t['route']  = db()->table('route')->where('route_id',$t['route_id'])->get();
    $t['bus']    = db()->table('bus')->where('bus_id',$t['bus_id'])->get();
    $t['driver'] = db()->table('driver')->where('driver_id',$t['driver_id'])->get();
    // Only count active bookings (exclude cancelled) so seat count is accurate
    $all_trip_bookings = db()->table('booking')->where('trip_id',$t['trip_id'])->get_all() ?: [];
    $booked = count(array_filter($all_trip_bookings, fn($b) => $b['payment_status'] !== 'cancelled'));
    $t['booked_seats']    = $booked;
    $t['available_seats'] = max(0, ($t['bus']['capacity']??0) - $booked);
    if ($search && $t['route']) {
        if (stripos($t['route']['origin'],$search)===false && stripos($t['route']['destination'],$search)===false) continue;
    }
    if ($date && $t['departure_date'] !== $date) continue;
    $filtered[] = $t;
}
?>
<a href="<?= url('/') ?>" class="back-btn">← Back to Home</a>
<div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:24px;flex-wrap:wrap;gap:14px;">
  <div>
    <h1 style="font-size:1.7rem;font-weight:800;color:var(--text);">Available Trips</h1>
    <p style="color:var(--text3);font-size:.88rem;margin-top:4px;"><?= count($filtered) ?> trip(s) found</p>
  </div>
  <form method="GET" class="flex gap-2 flex-wrap">
    <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Search origin or destination..." style="width:230px;">
    <input type="date" name="date" value="<?= esc($date) ?>" style="width:160px;">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if($search||$date): ?><a href="<?= url('/trips') ?>" class="btn btn-ghost">Clear</a><?php endif; ?>
  </form>
</div>

<?php if (empty($filtered)): ?>
<div class="card" style="padding:60px;text-align:center;">
  <div style="font-size:3rem;margin-bottom:16px;"></div>
  <p style="color:var(--text3);margin-bottom:20px;">No trips found. Try a different search.</p>
  <a href="<?= url('/trips') ?>" class="btn btn-primary">View All Trips</a>
</div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:20px;">
<?php foreach($filtered as $t): ?>
<div class="trip-card">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;">
    <div>
      <div style="font-size:1.1rem;font-weight:800;color:var(--text);"><?= esc($t['route']['origin']??'?') ?> → <?= esc($t['route']['destination']??'?') ?></div>
      <div style="font-size:.78rem;color:var(--text3);margin-top:4px;">
        <?= date('D, M d Y', strtotime($t['departure_date'])) ?> &nbsp;•&nbsp; 🕐 <?= date('h:i A', strtotime($t['departure_time'])) ?>
      </div>
    </div>
    <?php if($t['status']==='ontrip'): ?>
      <span class="badge" style="--badge-color:#8b5cf6;">🚌 On Trip</span>
    <?php else: ?>
      <span style="background:rgba(14,165,233,.1);color:var(--primary);padding:4px 12px;border-radius:20px;font-size:.75rem;font-weight:700;"><?= esc($t['bus']['bus_no']??'N/A') ?></span>
    <?php endif; ?>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:14px;">
    <div style="background:var(--bg3);border-radius:var(--radius-sm);padding:10px;text-align:center;border:1px solid var(--card-border);">
      <div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Fare</div>
      <div style="font-size:1.15rem;font-weight:800;color:var(--success);"><?= money($t['fare']) ?></div>
    </div>
    <div style="background:var(--bg3);border-radius:var(--radius-sm);padding:10px;text-align:center;border:1px solid var(--card-border);">
      <div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Seats Left</div>
      <div style="font-size:1.15rem;font-weight:800;color:<?= $t['available_seats']>5?'var(--text)':'var(--danger)' ?>;"><?= $t['available_seats'] ?>/<?= $t['bus']['capacity']??0 ?></div>
    </div>
    <div style="background:var(--bg3);border-radius:var(--radius-sm);padding:10px;text-align:center;border:1px solid var(--card-border);">
      <div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Est. Time</div>
      <div style="font-size:1.1rem;font-weight:700;color:var(--text);"><?= ($t['route']['est_time']??0) ?>min</div>
    </div>
  </div>

  <!-- Driver info visible to user -->
  <div style="background:var(--bg3);border:1px solid var(--card-border);border-radius:var(--radius-sm);padding:10px 14px;margin-bottom:14px;font-size:.82rem;">
    <div style="display:flex;gap:16px;flex-wrap:wrap;">
      <span>👤 <strong style="color:var(--text);"><?= esc($t['driver']['full_name']??'N/A') ?></strong></span>
      <span style="color:var(--text3);">📍 <?= number_format($t['route']['distance']??0,1) ?> km</span>
      <span style="color:var(--text3);">🚗 <?= esc($t['bus']['plate_no']??'N/A') ?></span>
      <?php if($t['driver']['contact_no']??''): ?>
      <span style="color:var(--text3);">📞 <?= esc($t['driver']['contact_no']) ?></span>
      <?php endif; ?>
    </div>
  </div>

  <div class="flex gap-2">
    <?php if($t['available_seats'] > 0 && $t['status']!=='ontrip'): ?>
      <a href="<?= url('/trips/'.$t['trip_id'].'/seats') ?>" class="btn btn-primary" style="flex:1;justify-content:center;">🪑 Select Seat →</a>
      <?php if($t['route']['origin_lat']): ?>
      <a href="<?= url('/trips/'.$t['trip_id'].'/track') ?>" class="btn btn-outline btn-sm" title="Track Bus">📍 Track</a>
      <?php endif; ?>
    <?php elseif($t['status']==='ontrip'): ?>
      <?php if($t['route']['origin_lat']): ?>
      <a href="<?= url('/trips/'.$t['trip_id'].'/track') ?>" class="btn btn-outline" style="flex:1;justify-content:center;">📍 Track Live Bus</a>
      <?php else: ?>
      <div style="flex:1;text-align:center;color:var(--accent);font-weight:600;padding:11px;background:rgba(139,92,246,.06);border:1px solid rgba(139,92,246,.2);border-radius:var(--radius-sm);">🚌 Bus is on its way</div>
      <?php endif; ?>
    <?php else: ?>
      <div style="flex:1;text-align:center;color:var(--danger);font-weight:600;padding:11px;background:rgba(239,68,68,.06);border:1px solid rgba(239,68,68,.2);border-radius:var(--radius-sm);">😔 Fully Booked</div>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>