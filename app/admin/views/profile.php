<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';
$admin = db()->table('admins')->where('admin_id',$_SESSION['admin']['admin_id'])->get();
$initials = name_initials($admin['full_name']); // e.g. "KB" for "Kevin Balita"
?>
<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div class="page-title mb-2">Admin Profile</div>
<div class="page-sub mb-4">Manage your admin account</div>
<div style="max-width:500px;">
<div class="card" style="padding:32px;">
  <div style="text-align:center;margin-bottom:28px;">
    <!-- FIX: Initials avatar shows KB, JC, etc. -->
    <div class="avatar-initials xl" style="margin:0 auto 14px;">
      <?= esc($initials) ?>
    </div>
    <div style="font-size:1.1rem;font-weight:800;color:var(--text);"><?= esc($admin['full_name']) ?></div>
    <div style="font-size:.82rem;color:var(--text3);"><?= esc($admin['email']) ?></div>
    <div class="mt-2">
      <span class="badge" style="--badge-color:var(--text);">Super Admin</span>
    </div>
  </div>
  <form method="POST" action="<?= url('/admin/profile/update') ?>">
    <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?= esc($admin['full_name']) ?>" required></div>
    <div class="form-group"><label>Contact No.</label><input type="tel" name="contact_no" value="<?= esc($admin['contact_no']??'') ?>"></div>
    <div class="form-group mb-4"><label>New Password (leave blank to keep)</label><input type="password" name="password" placeholder="••••••••" minlength="6"></div>
    <button type="submit" class="btn btn-primary btn-full">Update Profile</button>
  </form>
  <div style="margin-top:20px;text-align:center;padding-top:18px;border-top:1px solid var(--card-border);">
    <a href="<?= url('/admin/logout') ?>" style="color:var(--danger);font-size:.88rem;text-decoration:none;font-weight:600;">🚪 Logout</a>
  </div>
</div>
</div>
</div><script src="<?= url('/public/js/app.js') ?>"></script></body></html>