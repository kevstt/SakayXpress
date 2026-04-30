<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';

$filter   = $_GET['status'] ?? 'all';
$bookings = db()->table('booking')->get_all() ?: [];
foreach ($bookings as &$b) {
    $b['passenger'] = db()->table('passenger')->where('passenger_id',$b['passenger_id'])->get();
    $b['trip']      = db()->table('trip')->where('trip_id',$b['trip_id'])->get();
    $b['route']     = $b['trip'] ? db()->table('route')->where('route_id',$b['trip']['route_id'])->get() : null;
    $b['seat']      = db()->table('seat')->where('seat_id',$b['seat_id'])->get();
    $b['payment']   = db()->table('payment')->where('booking_id',$b['booking_id'])->get();
} unset($b);
$bookings = array_reverse($bookings);
if ($filter !== 'all') $bookings = array_filter($bookings, fn($b) => $b['payment_status'] === $filter);
?>
<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div class="page-header">
  <div class="page-title">Bookings 🎫</div>
  <div class="page-sub">Manage all passenger bookings</div>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:20px;">
  <div class="filter-tabs">
    <?php foreach(['all','pending_confirmation','unpaid','paid','cancelled'] as $s): ?>
    <a href="?status=<?= $s ?>" class="filter-tab <?= $filter===$s?'active':'' ?>"><?= ucfirst(str_replace('_',' ',$s)) ?></a>
    <?php endforeach; ?>
  </div>
  <span class="text-sm text-muted"><?= count($bookings) ?> record(s)</span>
</div>

<div class="card overflow-x">
  <table>
    <thead><tr><th>#</th><th>Passenger</th><th>Route</th><th>Date</th><th>Seat</th><th>Fare</th><th>Payment</th><th>Method</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (empty($bookings)): ?>
      <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text3);">No bookings found.</td></tr>
    <?php else: foreach ($bookings as $b): ?>
    <tr>
      <td class="text-muted font-bold">#<?= pad_id($b['booking_id']) ?></td>
      <td>
        <div class="font-bold" style="color:var(--text);"><?= esc($b['passenger']['full_name']??'N/A') ?></div>
        <div class="text-xs text-muted"><?= esc($b['passenger']['email']??'') ?></div>
      </td>
      <td class="text-sm"><?= $b['route'] ? esc($b['route']['origin']).' → '.esc($b['route']['destination']) : 'N/A' ?></td>
      <td class="text-sm"><?= $b['trip'] ? date('M d, Y',strtotime($b['trip']['departure_date'])) : 'N/A' ?></td>
      <td><span style="background:rgba(14,165,233,.1);color:var(--primary);padding:3px 10px;border-radius:var(--radius-sm);font-weight:700;font-size:.8rem;">Seat <?= pad_id($b['seat']['seat_no']??'?',2) ?></span></td>
      <td class="font-bold text-success"><?= money($b['total_amount']) ?></td>
      <td><?= badge($b['payment_status']) ?></td>
      <td class="text-sm"><?= esc($b['payment']['payment_method']??'N/A') ?></td>
      <td>
        <div class="flex gap-2 flex-wrap">
        <?php if ($b['payment_status']==='pending_confirmation'): ?>
          <a href="<?= url('/admin/bookings/status/'.$b['booking_id'].'/paid') ?>" class="btn btn-success btn-sm">✅ Confirm Payment</a>
          <a href="<?= url('/admin/bookings/status/'.$b['booking_id'].'/failed') ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject payment?')">❌ Reject</a>
        <?php elseif ($b['payment_status']==='unpaid'): ?>
          <a href="<?= url('/admin/bookings/status/'.$b['booking_id'].'/paid') ?>" class="btn btn-success btn-sm">Mark Paid</a>
          <a href="<?= url('/admin/bookings/status/'.$b['booking_id'].'/cancelled') ?>" class="btn btn-danger btn-sm" onclick="return confirm('Cancel?')">Cancel</a>
        <?php elseif ($b['payment_status']==='paid'): ?>
          <a href="<?= url('/admin/bookings/status/'.$b['booking_id'].'/cancelled') ?>" class="btn btn-danger btn-sm" onclick="return confirm('Cancel?')">Cancel</a>
        <?php else: ?>
          <span class="text-xs text-muted">—</span>
        <?php endif; ?>
        </div>
      </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>
