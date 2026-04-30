<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';

$total_pass     = db()->table('passenger')->count();
$total_trips    = db()->table('trip')->where('status','active')->count();
$all_bookings   = db()->table('booking')->get_all() ?: [];
$total_bookings = count($all_bookings);
$paid_bookings  = array_filter($all_bookings, fn($b) => $b['payment_status']==='paid');
$total_revenue  = array_sum(array_column($paid_bookings, 'total_amount'));
$pending_pay    = count(array_filter($all_bookings, fn($b) => in_array($b['payment_status'], ['unpaid', 'pending_confirmation'])));
$total_buses    = db()->table('bus')->where('status','active')->count();
$total_drivers  = db()->table('driver')->where('status','active')->count();
$pending_proofs = db()->table('payment')->where('status','pending')->count();

// Recent bookings
$recent = array_slice(array_reverse($all_bookings), 0, 8);
foreach ($recent as &$r) {
    $r['passenger'] = db()->table('passenger')->where('passenger_id',$r['passenger_id'])->get();
    $r['trip']      = db()->table('trip')->where('trip_id',$r['trip_id'])->get();
    $r['route']     = $r['trip'] ? db()->table('route')->where('route_id',$r['trip']['route_id'])->get() : null;
    $r['seat']      = db()->table('seat')->where('seat_id',$r['seat_id'])->get();
} unset($r);
?>
<div class="page-header">
  <div class="page-title">Dashboard 📊</div>
  <div class="page-sub">Welcome back, <?= esc($admin['full_name']) ?>! — <?= date('l, F d Y') ?></div>
</div>

<!-- KPI Cards -->
<div class="kpi-grid">
<?php $kpis=[
  ['👥','Passengers',$total_pass,'var(--primary)'],
  ['🗓️','Active Trips',$total_trips,'var(--accent)'],
  ['🎫','Total Bookings',$total_bookings,'var(--success)'],
  ['⏳','Pending Payments',$pending_pay,'var(--warning)'],
  ['💰','Revenue',money($total_revenue),'var(--success)'],
  ['🚌','Active Buses',$total_buses,'var(--primary)'],
  ['🧑‍✈️','Active Drivers',$total_drivers,'var(--accent)'],
  ['📸','Awaiting Proof',$pending_proofs,'var(--danger)'],
];
foreach($kpis as $k): ?>
  <div class="kpi-card">
    <div class="kpi-icon"><?= $k[0] ?></div>
    <div class="kpi-value" style="color:<?= $k[3] ?>;"><?= $k[2] ?></div>
    <div class="kpi-label"><?= esc($k[1]) ?></div>
  </div>
<?php endforeach; ?>
</div>

<!-- Pending payment proofs alert -->
<?php if ($pending_proofs > 0): ?>
<div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);border-radius:var(--radius);padding:14px 20px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
  <div>
    <span style="font-weight:700;color:var(--danger);">⚠️ <?= $pending_proofs ?> payment(s) awaiting confirmation</span>
    <span style="color:var(--text3);font-size:.85rem;margin-left:8px;">Passengers have uploaded proof of payment.</span>
  </div>
  <a href="<?= url('/admin/payments') ?>" class="btn btn-danger btn-sm">Review Payments →</a>
</div>
<?php endif; ?>

<h3 style="font-size:1rem;font-weight:700;margin-bottom:14px;color:var(--text);">Recent Bookings</h3>
<div class="card overflow-x" style="margin-bottom:24px;">
  <table>
    <thead><tr><th>#</th><th>Passenger</th><th>Route</th><th>Seat</th><th>Date</th><th>Fare</th><th>Payment</th></tr></thead>
    <tbody>
    <?php if (empty($recent)): ?>
      <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text3);">No bookings yet.</td></tr>
    <?php else: foreach ($recent as $b): ?>
    <tr>
      <td class="text-muted font-bold">#<?= pad_id($b['booking_id']) ?></td>
      <td>
        <div class="font-bold" style="color:var(--text);"><?= esc($b['passenger']['full_name']??'N/A') ?></div>
        <div class="text-xs text-muted"><?= esc($b['passenger']['contact_no']??'') ?></div>
      </td>
      <td><?= $b['route'] ? esc($b['route']['origin']).' → '.esc($b['route']['destination']) : 'N/A' ?></td>
      <td><span style="background:rgba(14,165,233,.1);color:var(--primary);padding:3px 10px;border-radius:var(--radius-sm);font-weight:700;font-size:.8rem;">Seat <?= pad_id($b['seat']['seat_no']??'?',2) ?></span></td>
      <td class="text-sm"><?= $b['trip'] ? date('M d, Y', strtotime($b['trip']['departure_date'])) : 'N/A' ?></td>
      <td class="font-bold text-success"><?= money($b['total_amount']) ?></td>
      <td><?= badge($b['payment_status']) ?></td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
  <div style="padding:12px 16px;border-top:1px solid var(--table-border);">
    <a href="<?= url('/admin/bookings') ?>" style="color:var(--primary);font-size:.84rem;text-decoration:none;font-weight:600;">View all bookings →</a>
  </div>
</div>

<!-- Quick Actions -->
<h3 style="font-size:1rem;font-weight:700;margin-bottom:14px;color:var(--text);">Quick Actions</h3>
<div class="flex flex-wrap gap-2">
  <a href="<?= url('/admin/manage-trips') ?>"   class="btn btn-primary">🗓️ New Trip</a>
  <a href="<?= url('/admin/manage-buses') ?>"   class="btn btn-accent">🚌 Add Bus</a>
  <a href="<?= url('/admin/manage-drivers') ?>" class="btn btn-ghost" style="color:var(--success);border-color:rgba(34,197,94,.4);">🧑‍✈️ Add Driver</a>
  <a href="<?= url('/admin/manage-routes') ?>"  class="btn btn-ghost" style="color:var(--warning);border-color:rgba(245,158,11,.4);">🗺️ Add Route</a>
  <a href="<?= url('/admin/payments') ?>"       class="btn btn-ghost" style="color:var(--danger);border-color:rgba(239,68,68,.4);">💳 Review Payments</a>
</div>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>
