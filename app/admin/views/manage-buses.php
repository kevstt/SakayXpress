<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';
$buses = db()->table('bus')->get_all() ?: [];
$edit  = isset($_GET['edit']) ? db()->table('bus')->where('bus_id',(int)$_GET['edit'])->get() : null;
foreach ($buses as &$bus) {
    $bus['seat_count'] = db()->table('seat')->where('bus_id',$bus['bus_id'])->count();
    $bus['trip_count'] = db()->table('trip')->where('bus_id',$bus['bus_id'])->count();
} unset($bus);
?>
<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <div class="page-header" style="margin-bottom:0;">
    <div class="page-title">Manage Buses 🚌</div>
    <div class="page-sub"><?= count($buses) ?> bus(es)</div>
  </div>
  <button onclick="openModal('addModal')" class="btn btn-primary">+ Add Bus</button>
</div>
<div class="card overflow-x mb-4">
  <table>
    <thead><tr><th>#</th><th>Bus No.</th><th>Plate No.</th><th>Capacity</th><th>Seats</th><th>Trips</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if(empty($buses)): ?><tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text3);">No buses yet.</td></tr>
    <?php else: foreach($buses as $b): ?>
    <tr>
      <td class="text-muted">#<?= $b['bus_id'] ?></td>
      <td class="font-bold" style="color:var(--text);"><?= esc($b['bus_no']) ?></td>
      <td><?= esc($b['plate_no']) ?></td>
      <td><?= $b['capacity'] ?> seats</td>
      <td><span style="background:rgba(14,165,233,.1);color:var(--primary);padding:3px 9px;border-radius:var(--radius-sm);font-size:.78rem;font-weight:700;"><?= $b['seat_count'] ?></span></td>
      <td><span style="background:rgba(139,92,246,.1);color:var(--accent);padding:3px 9px;border-radius:var(--radius-sm);font-size:.78rem;font-weight:700;"><?= $b['trip_count'] ?></span></td>
      <td><?= badge($b['status']) ?></td>
      <td><div class="flex gap-2">
        <a href="?edit=<?= $b['bus_id'] ?>" class="btn btn-primary btn-sm">✏️ Edit</a>
        <a href="<?= url('/admin/manage-buses/delete/'.$b['bus_id']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete bus?')">🗑</a>
      </div></td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php if($edit): ?>
<div class="card" style="padding:28px;max-width:580px;margin-bottom:24px;">
  <h3 style="font-size:1rem;font-weight:700;margin-bottom:18px;">✏️ Edit Bus #<?= $edit['bus_id'] ?></h3>
  <form method="POST" action="<?= url('/admin/manage-buses/update/'.$edit['bus_id']) ?>">
    <div class="grid-2 mb-3">
      <div class="form-group"><label>Bus No.</label><input type="text" name="bus_no" value="<?= esc($edit['bus_no']) ?>" required></div>
      <div class="form-group"><label>Plate No.</label><input type="text" name="plate_no" value="<?= esc($edit['plate_no']) ?>" required></div>
      <div class="form-group"><label>Capacity</label><input type="number" name="capacity" value="<?= $edit['capacity'] ?>" required></div>
      <div class="form-group"><label>Status</label><select name="status">
        <option value="active" <?= $edit['status']==='active'?'selected':'' ?>>Active</option>
        <option value="inactive" <?= $edit['status']==='inactive'?'selected':'' ?>>Inactive</option>
      </select></div>
    </div>
    <div class="flex gap-2"><button type="submit" class="btn btn-primary">Update Bus</button><a href="<?= url('/admin/manage-buses') ?>" class="btn btn-ghost">Cancel</a></div>
  </form>
</div>
<?php endif; ?>
<div id="addModal" class="modal-overlay">
  <div class="modal-box">
    <div class="modal-header"><span class="modal-title">Add New Bus</span><button class="modal-close" onclick="closeModal('addModal')">✕</button></div>
    <form method="POST" action="<?= url('/admin/manage-buses/add') ?>">
      <div class="grid-2 mb-3">
        <div class="form-group"><label>Bus No. *</label><input type="text" name="bus_no" placeholder="BUS-004" required></div>
        <div class="form-group"><label>Plate No. *</label><input type="text" name="plate_no" placeholder="XYZ-1234" required></div>
        <div class="form-group"><label>Capacity (seats) *</label><input type="number" name="capacity" placeholder="40" min="1" required></div>
        <div class="form-group"><label>Status</label><select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
      </div>
      <div style="background:rgba(14,165,233,.06);border:1px solid rgba(14,165,233,.2);border-radius:var(--radius-sm);padding:10px 14px;margin-bottom:14px;font-size:.8rem;color:var(--text2);">ℹ️ Seats are auto-created based on capacity.</div>
      <button type="submit" class="btn btn-primary btn-full">Add Bus</button>
    </form>
  </div>
</div>
</div><script src="<?= url('/public/js/app.js') ?>"></script></body></html>
