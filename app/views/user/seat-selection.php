<?php
require_once APP_ROOT . '/app/views/partials/navbar.php';
?>
<style>
.seat-taken {
    background: rgba(245,158,11,0.15);
    border: 1.5px solid #f59e0b;
    color: #b45309;
    pointer-events: none;
}
</style>
<?php
$trip_id = (int)segment(2);
$trip    = db()->table('trip')->where('trip_id',$trip_id)->get();
if (!$trip) { flash('error','Trip not found.'); header('Location:'.url('/trips')); exit; }

$route   = db()->table('route')->where('route_id',$trip['route_id'])->get();
$bus     = db()->table('bus')->where('bus_id',$trip['bus_id'])->get();
$driver  = db()->table('driver')->where('driver_id',$trip['driver_id'])->get();
$seats   = db()->table('seat')->where('bus_id',$trip['bus_id'])->get_all() ?: [];
usort($seats, fn($a,$b) => $a['seat_no'] - $b['seat_no']);

// Only count active (non-cancelled) bookings so cancelled seats show as available
// Only count CONFIRMED bookings (paid) as booked - pending_confirmation should show as available until confirmed
$all_trip_bookings = db()->table('booking')->where('trip_id',$trip_id)->get_all() ?: [];
$active_trip_bookings = array_filter($all_trip_bookings, fn($b) => $b['payment_status'] !== 'cancelled');

// Separate online bookings (paid only - confirmed) from walk-in (unpaid cash)
$booked_ids = []; // online paid + confirmed
$taken_ids = [];  // walk-in (unpaid cash)
foreach ($active_trip_bookings as $b) {
    $seat = db()->table('seat')->where('seat_id', $b['seat_id'])->get();
    // Only count as booked if payment is confirmed (paid)
    // pending_confirmation should appear available until admin/driver confirms
    if ($b['payment_status'] === 'paid') {
        if ($seat && $seat['status'] === 'taken') {
            $taken_ids[] = $b['seat_id'];
        } else {
            $booked_ids[] = $b['seat_id'];
        }
    }
    // If payment_status is 'pending_confirmation' or 'unpaid', don't count as occupied yet
}
$cart_seat_ids = [];
foreach ($_SESSION['cart']??[] as $item) {
    if ($item['trip_id']==$trip_id) $cart_seat_ids[] = $item['seat_id'];
}
?>
<a href="<?= url('/trips') ?>" class="back-btn">← Back to Trips</a>

<!-- Trip Summary -->
<div class="card" style="padding:22px 28px;margin-bottom:24px;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
      <h2 style="font-size:1.4rem;font-weight:800;color:var(--text);margin-bottom:5px;">
        <?= esc($route['origin']??'?') ?> → <?= esc($route['destination']??'?') ?>
      </h2>
      <div style="font-size:.86rem;color:var(--text2);">
         <?= date('D, M d Y', strtotime($trip['departure_date'])) ?>
        &nbsp;•&nbsp; 🕐 <?= date('h:i A', strtotime($trip['departure_time'])) ?>
        &nbsp;•&nbsp; 👤 <?= esc($driver['full_name']??'N/A') ?>
        &nbsp;•&nbsp; 🚌 <?= esc($bus['bus_no']??'N/A') ?> (<?= esc($bus['plate_no']??'') ?>)
        <?php if($driver['contact_no']??''): ?>
        &nbsp;•&nbsp; 📞 <?= esc($driver['contact_no']) ?>
        <?php endif; ?>
      </div>
    </div>
    <div style="text-align:right;">
      <div style="font-size:2rem;font-weight:800;color:var(--success);"><?= money($trip['fare']) ?></div>
      <div style="font-size:.78rem;color:var(--text3);">per seat</div>
    </div>
  </div>
</div>

<!-- Legend -->
<div class="flex gap-3 mb-3 flex-wrap">
  <?php $legends=[['var(--success)','Available'],['var(--danger)','Booked'],['#f59e0b','Taken (Walk-in)'],['var(--primary)','In Your Cart']];
  foreach($legends as $l): ?>
  <div class="flex items-center gap-2" style="font-size:.82rem;color:var(--text2);">
    <div style="width:26px;height:26px;background:color-mix(in srgb,<?= $l[0] ?> 12%,transparent);border:1.5px solid <?= $l[0] ?>;border-radius:6px;"></div>
    <?= $l[1] ?>
  </div>
  <?php endforeach; ?>
</div>

<!-- Bus Layout -->
<div class="card" style="padding:28px;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
    <h3 style="font-size:1rem;font-weight:700;color:var(--text);">🚌 Select Your Seat</h3>
    <span style="font-size:.82rem;color:var(--text3);"><?= count($seats) ?> total &nbsp;|&nbsp; <?= count($booked_ids) + count($taken_ids) ?> occupied (<?= count($booked_ids) ?> booked, <?= count($taken_ids) ?> taken) &nbsp;|&nbsp; <?= count($seats) - count($booked_ids) - count($taken_ids) - count($cart_seat_ids) ?> available</span>
  </div>
  <!-- Driver cab -->
  <div style="display:flex;justify-content:flex-end;margin-bottom:14px;">
    <div style="background:var(--bg3);border:1px dashed var(--card-border);border-radius:var(--radius-sm);padding:7px 16px;font-size:.78rem;color:var(--text3);">🧑‍✈️ Driver: <?= esc($driver['full_name']??'') ?></div>
  </div>

  <!-- Seat Grid: 4 per row with aisle -->
  <div class="seat-grid" style="max-width:360px;">
  <?php $col=0;
  foreach($seats as $s):
      $is_booked  = in_array($s['seat_id'], $booked_ids);
      $is_taken   = in_array($s['seat_id'], $taken_ids);
      $is_in_cart = in_array($s['seat_id'], $cart_seat_ids);
      if ($col===2) echo '<div></div>'; // aisle
      $col++; if($col>4) $col=1;
      $num = str_pad($s['seat_no'],2,'0',STR_PAD_LEFT);
      if ($is_taken): ?>
    <div class="seat-taken" style="display:flex;flex-direction:column;align-items:center;justify-content:center;border-radius:8px;padding:6px 4px;font-size:.8rem;font-weight:700;opacity:.85;pointer-events:none;">
      <div><?= $num ?></div>
      <div style="font-size:.52rem;margin-top:1px;">Taken</div>
    </div>
  <?php elseif ($is_booked): ?>
    <div class="seat-booked" style="display:flex;flex-direction:column;align-items:center;justify-content:center;border-radius:8px;padding:6px 4px;font-size:.8rem;font-weight:700;opacity:.85;pointer-events:none;">
      <div><?= $num ?></div>
      <div style="font-size:.52rem;margin-top:1px;">Booked</div>
    </div>
  <?php elseif ($is_in_cart): ?>
    <div class="seat-btn seat-in-cart">
      <div><?= $num ?></div>
      <div style="font-size:.6rem;">Cart</div>
    </div>
  <?php else: ?>
    <form method="POST" action="<?= url('/cart/add') ?>" style="margin:0;">
      <input type="hidden" name="trip_id" value="<?= $trip_id ?>">
      <input type="hidden" name="seat_id"  value="<?= $s['seat_id'] ?>">
      <button type="submit" class="seat-btn seat-available"><?= $num ?></button>
    </form>
  <?php endif; ?>
  <?php endforeach; ?>
  </div>

  <div style="margin-top:20px;padding-top:18px;border-top:1px solid var(--card-border);display:flex;gap:12px;flex-wrap:wrap;">
    <a href="<?= url('/cart') ?>" class="btn btn-primary">Go to Cart →</a>
    <a href="<?= url('/trips') ?>"  class="btn btn-outline">Browse Other Trips</a>
    <?php if($route['origin_lat']): ?>
    <a href="<?= url('/trips/'.$trip_id.'/track') ?>" class="btn btn-ghost">📍 Track Bus</a>
    <?php endif; ?>
  </div>
</div>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>