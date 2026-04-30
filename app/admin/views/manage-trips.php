<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';
$trips   = db()->table('trip')->get_all() ?: [];
$routes  = db()->table('route')->get_all() ?: [];
$buses   = db()->table('bus')->where('status','active')->get_all() ?: [];
$drivers = db()->table('driver')->where('status','active')->get_all() ?: [];
$edit    = isset($_GET['edit']) ? db()->table('trip')->where('trip_id',(int)$_GET['edit'])->get() : null;
foreach ($trips as &$t) {
    $t['route']         = db()->table('route')->where('route_id',$t['route_id'])->get();
    $t['bus']           = db()->table('bus')->where('bus_id',$t['bus_id'])->get();
    $t['driver']        = db()->table('driver')->where('driver_id',$t['driver_id'])->get();
    $all_bk = db()->table('booking')->where('trip_id',$t['trip_id'])->get_all() ?: [];
    $t['booking_count'] = count(array_filter($all_bk, fn($b) => $b['payment_status'] !== 'cancelled'));
    $t['available']     = max(0, ($t['bus']['capacity']??0) - $t['booking_count']);
} unset($t);
?>
<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <div class="page-header" style="margin-bottom:0;">
    <div class="page-title">Manage Trips <div>
    <div class="page-sub"><?= count($trips) ?> trip(s) total</div>
  </div>
  <button onclick="openModal('addModal')" class="btn btn-primary">+ Schedule Trip</button>
</div>
<div class="card overflow-x mb-4">
  <table>
    <thead><tr><th>#</th><th>Route</th><th>Bus</th><th>Driver</th><th>Date</th><th>Time</th><th>Fare</th><th>Bookings</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if(empty($trips)): ?><tr><td colspan="10" style="text-align:center;padding:40px;color:var(--text3);">No trips.</td></tr>
    <?php else: foreach($trips as $t): ?>
    <tr>
      <td class="text-muted">#<?= $t['trip_id'] ?></td>
      <td class="font-bold" style="color:var(--text);"><?= $t['route'] ? esc($t['route']['origin']).' → '.esc($t['route']['destination']) : 'N/A' ?></td>
      <td class="text-sm"><?= esc($t['bus']['bus_no']??'N/A') ?></td>
      <td class="text-sm"><?= esc($t['driver']['full_name']??'N/A') ?></td>
      <td class="text-sm"><?= date('M d, Y',strtotime($t['departure_date'])) ?></td>
      <td class="text-sm"><?= date('h:i A',strtotime($t['departure_time'])) ?></td>
      <td class="font-bold text-success"><?= money($t['fare']) ?></td>
      <td><span style="font-size:.82rem;color:<?= $t['available']>0?'var(--text)':'var(--danger)' ?>;"><?= $t['booking_count'] ?>/<?= $t['bus']['capacity']??0 ?></span></td>
      <td><?= badge($t['status'],['ontrip'=>['#8b5cf6','On Trip'],'completed'=>['#3b82f6','Completed']]) ?></td>
      <td><div class="flex gap-2">
        <a href="?edit=<?= $t['trip_id'] ?>" class="btn btn-primary btn-sm">✏️ Edit</a>
        <a href="<?= url('/admin/manage-trips/delete/'.$t['trip_id']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete trip?')">🗑</a>
      </div></td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php if($edit): ?>
<div class="card" style="padding:28px;max-width:680px;margin-bottom:24px;">
  <h3 style="font-size:1rem;font-weight:700;margin-bottom:18px;">✏️ Edit Trip #<?= $edit['trip_id'] ?></h3>
  <form method="POST" action="<?= url('/admin/manage-trips/update/'.$edit['trip_id']) ?>">
    <div class="grid-2 mb-3">
      <div class="form-group"><label>Route</label><select name="route_id">
        <?php foreach($routes as $r): ?><option value="<?= $r['route_id'] ?>" <?= $edit['route_id']==$r['route_id']?'selected':'' ?>><?= esc($r['origin']).' → '.esc($r['destination']) ?></option><?php endforeach; ?>
      </select></div>
      <div class="form-group"><label>Bus</label><select name="bus_id">
        <?php foreach($buses as $b): ?><option value="<?= $b['bus_id'] ?>" <?= $edit['bus_id']==$b['bus_id']?'selected':'' ?>><?= esc($b['bus_no']).' ('.esc($b['plate_no']).')' ?></option><?php endforeach; ?>
      </select></div>
      <div class="form-group"><label>Driver</label><select name="driver_id">
        <?php foreach($drivers as $d): ?><option value="<?= $d['driver_id'] ?>" <?= $edit['driver_id']==$d['driver_id']?'selected':'' ?>><?= esc($d['full_name']) ?></option><?php endforeach; ?>
      </select></div>
      <div class="form-group"><label>Fare (₱)</label><input type="number" step="0.01" name="fare" value="<?= $edit['fare'] ?>" required></div>
      <div class="form-group"><label>Departure Date</label><input type="date" name="departure_date" value="<?= $edit['departure_date'] ?>" required></div>
      <div class="form-group"><label>Departure Time</label><input type="time" name="departure_time" value="<?= $edit['departure_time'] ?>" required></div>
      <div class="form-group"><label>Status</label><select name="status">
        <option value="active" <?= $edit['status']==='active'?'selected':'' ?>>Active</option>
        <option value="ontrip" <?= $edit['status']==='ontrip'?'selected':'' ?>>On Trip</option>
        <option value="completed" <?= $edit['status']==='completed'?'selected':'' ?>>Completed</option>
        <option value="cancelled" <?= $edit['status']==='cancelled'?'selected':'' ?>>Cancelled</option>
      </select></div>
    </div>
    <div class="flex gap-2"><button type="submit" class="btn btn-primary">Update Trip</button><a href="<?= url('/admin/manage-trips') ?>" class="btn btn-ghost">Cancel</a></div>
  </form>
</div>
<?php endif; ?>
<div id="addModal" class="modal-overlay">
  <div class="modal-box" style="max-width:640px;">
    <div class="modal-header"><span class="modal-title">Schedule New Trip</span><button class="modal-close" onclick="closeModal('addModal')">✕</button></div>
    <form method="POST" action="<?= url('/admin/manage-trips/add') ?>">
      <div class="grid-2 mb-3">
        <div class="form-group" style="grid-column:1/-1;"><label>Route *</label><select name="route_id" required>
          <option value="">— Select Route —</option>
          <?php foreach($routes as $r): ?><option value="<?= $r['route_id'] ?>"><?= esc($r['origin']).' → '.esc($r['destination']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label>Bus *</label><select name="bus_id" required>
          <option value="">— Select Bus —</option>
          <?php foreach($buses as $b): ?><option value="<?= $b['bus_id'] ?>"><?= esc($b['bus_no']).' ('.$b['capacity'].' seats)' ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label>Driver *</label><select name="driver_id" required>
          <option value="">— Select Driver —</option>
          <?php foreach($drivers as $d): ?><option value="<?= $d['driver_id'] ?>"><?= esc($d['full_name']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label>Departure Date *</label><input type="date" name="departure_date" min="<?= date('Y-m-d') ?>" required></div>
        <div class="form-group"><label>Departure Time *</label><input type="time" name="departure_time" required></div>
        <div class="form-group"><label>Fare (₱) *</label><input type="number" step="0.01" name="fare" placeholder="0.00" required></div>
        <div class="form-group"><label>Status</label><select name="status"><option value="active">Active</option><option value="cancelled">Cancelled</option></select></div>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Schedule Trip</button>
    </form>
  </div>
</div>
</div><script src="<?= url('/public/js/app.js') ?>"></script></body></html>