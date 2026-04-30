<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';

$drivers = db()->table('driver')->get_all() ?: [];
$buses   = db()->table('bus')->where('status','active')->get_all() ?: [];
$edit    = isset($_GET['edit']) ? db()->table('driver')->where('driver_id',(int)$_GET['edit'])->get() : null;
$editAcc = $edit ? db()->table('drivers_account')->where('driver_id',$edit['driver_id'])->get() : null;
foreach ($drivers as &$d) {
    $d['trip_count'] = db()->table('trip')->where('driver_id',$d['driver_id'])->count();
    $d['has_account'] = (bool)db()->table('drivers_account')->where('driver_id',$d['driver_id'])->get();
} unset($d);
?>
<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <div class="page-header" style="margin-bottom:0;">
    <div class="page-title">Manage Drivers 🧑‍✈️</div>
    <div class="page-sub"><?= count($drivers) ?> driver(s)</div>
  </div>
  <button onclick="openModal('addModal')" class="btn btn-primary">+ Add Driver</button>
</div>

<div class="card overflow-x mb-4">
  <table>
    <thead><tr><th>#</th><th>Full Name</th><th>Contact</th><th>License No.</th><th>Trips</th><th>Account</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (empty($drivers)): ?>
      <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text3);">No drivers yet.</td></tr>
    <?php else: foreach ($drivers as $d): ?>
    <tr>
      <td class="text-muted">#<?= $d['driver_id'] ?></td>
      <td>
        <div class="font-bold" style="color:var(--text);"><?= esc($d['full_name']) ?></div>
        <div class="text-xs text-muted"><?= esc($d['address']??'—') ?></div>
      </td>
      <td class="text-sm"><?= esc($d['contact_no']??'—') ?></td>
      <td><span style="background:rgba(139,92,246,.1);color:var(--accent);padding:3px 9px;border-radius:var(--radius-sm);font-size:.8rem;"><?= esc($d['license_no']??'N/A') ?></span></td>
      <td><span style="background:rgba(14,165,233,.1);color:var(--primary);padding:3px 9px;border-radius:var(--radius-sm);font-size:.78rem;font-weight:700;"><?= $d['trip_count'] ?></span></td>
      <td><?= $d['has_account'] ? '<span class="badge" style="--badge-color:var(--success);">Has Account</span>' : '<span class="badge" style="--badge-color:var(--text3);">No Account</span>' ?></td>
      <td><?= badge($d['status']) ?></td>
      <td>
        <div class="flex gap-2">
          <a href="?edit=<?= $d['driver_id'] ?>" class="btn btn-primary btn-sm">✏️ Edit</a>
          <a href="<?= url('/admin/manage-drivers/delete/'.$d['driver_id']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete driver?')">🗑</a>
        </div>
      </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php if ($edit): ?>
<div class="card" style="padding:28px;max-width:680px;margin-bottom:24px;">
  <h3 style="font-size:1rem;font-weight:700;margin-bottom:18px;">✏️ Edit Driver #<?= $edit['driver_id'] ?></h3>
  <form method="POST" action="<?= url('/admin/manage-drivers/update/'.$edit['driver_id']) ?>">
    <div class="grid-2 mb-3">
      <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?= esc($edit['full_name']) ?>" required></div>
      <div class="form-group"><label>Contact No.</label><input type="tel" name="contact_no" value="<?= esc($edit['contact_no']??'') ?>"></div>
      <div class="form-group"><label>License No.</label><input type="text" name="license_no" value="<?= esc($edit['license_no']??'') ?>"></div>
      <div class="form-group"><label>Status</label><select name="status">
        <option value="active" <?= $edit['status']==='active'?'selected':'' ?>>Active</option>
        <option value="inactive" <?= $edit['status']==='inactive'?'selected':'' ?>>Inactive</option>
      </select></div>
      <div class="form-group" style="grid-column:1/-1;"><label>Address</label><input type="text" name="address" value="<?= esc($edit['address']??'') ?>"></div>
    </div>
    <?php if ($editAcc): ?>
    <div style="border-top:1px solid var(--card-border);padding-top:16px;margin-bottom:16px;">
      <div style="font-size:.82rem;font-weight:700;color:var(--primary);margin-bottom:12px;">Driver Account Settings</div>
      <div class="grid-2">
        <div class="form-group"><label>Qualification Status</label><select name="qualification_status">
          <option value="active" <?= ($editAcc['qualification_status']??'')==='active'?'selected':'' ?>>Active</option>
          <option value="pending" <?= ($editAcc['qualification_status']??'')==='pending'?'selected':'' ?>>Pending</option>
          <option value="suspended" <?= ($editAcc['qualification_status']??'')==='suspended'?'selected':'' ?>>Suspended</option>
        </select></div>
        <div class="form-group"><label>Assigned Bus</label><select name="assigned_bus_id">
          <option value="">— None —</option>
          <?php foreach($buses as $bus): ?>
          <option value="<?= $bus['bus_id'] ?>" <?= ($editAcc['assigned_bus_id']??'')==$bus['bus_id']?'selected':'' ?>><?= esc($bus['bus_no']) ?> (<?= esc($bus['plate_no']) ?>)</option>
          <?php endforeach; ?>
        </select></div>
        <div class="form-group"><label>New Password (leave blank)</label><input type="password" name="password" placeholder="••••••••" minlength="6"></div>
      </div>
    </div>
    <?php endif; ?>
    <div class="flex gap-2">
      <button type="submit" class="btn btn-primary">Update Driver</button>
      <a href="<?= url('/admin/manage-drivers') ?>" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- Add Modal -->
<div id="addModal" class="modal-overlay">
  <div class="modal-box" style="max-width:600px;">
    <div class="modal-header">
      <span class="modal-title">Add New Driver</span>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST" action="<?= url('/admin/manage-drivers/add') ?>">
      <div class="grid-2 mb-3">
        <div class="form-group" style="grid-column:1/-1;"><label>Full Name *</label><input type="text" name="full_name" placeholder="Juan Dela Cruz" required></div>
        <div class="form-group"><label>Contact No.</label><input type="tel" name="contact_no" placeholder="09xxxxxxxxx"></div>
        <div class="form-group"><label>License No.</label><input type="text" name="license_no" placeholder="LIC-001"></div>
        <div class="form-group" style="grid-column:1/-1;"><label>Address</label><input type="text" name="address" placeholder="City, Province"></div>
        <div class="form-group"><label>Status</label><select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
      </div>
      <div style="border-top:1px solid var(--card-border);padding-top:16px;margin-bottom:16px;">
        <div style="font-size:.82rem;font-weight:700;color:var(--primary);margin-bottom:12px;">🔐 Driver Portal Account (optional)</div>
        <div class="grid-2">
          <div class="form-group"><label>Email</label><input type="email" name="email" placeholder="driver@email.com"></div>
          <div class="form-group"><label>Password</label><input type="password" name="password" placeholder="Min 6 chars" minlength="6"></div>
          <div class="form-group"><label>Assigned Bus</label><select name="assigned_bus_id">
            <option value="">— None —</option>
            <?php foreach($buses as $bus): ?>
            <option value="<?= $bus['bus_id'] ?>"><?= esc($bus['bus_no']) ?> (<?= esc($bus['plate_no']) ?>)</option>
            <?php endforeach; ?>
          </select></div>
          <div class="form-group"><label>Qualification</label><select name="qualification_status"><option value="active">Active</option><option value="pending">Pending</option></select></div>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Add Driver</button>
    </form>
  </div>
</div>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>
