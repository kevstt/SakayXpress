<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';
$search = trim($_GET['search']??'');
$users  = db()->table('passenger')->get_all() ?: [];
if($search) $users=array_filter($users,fn($u)=>stripos($u['full_name'],$search)!==false||stripos($u['email'],$search)!==false);
$users=array_values($users);
foreach($users as &$u){
    $u['booking_count']=db()->table('booking')->where('passenger_id',$u['passenger_id'])->count();
    $bookings=db()->table('booking')->where('passenger_id',$u['passenger_id'])->get_all()?:[];
    $u['total_spent']=array_sum(array_column($bookings,'total_amount'));
} unset($u);
?>
<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <div class="page-header" style="margin-bottom:0;">
    <div class="page-title">Manage Users 👥</div>
    <div class="page-sub"><?= count($users) ?> passenger(s)</div>
  </div>
  <form method="GET" class="flex gap-2">
    <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Search name or email..." style="width:230px;">
    <button type="submit" class="btn btn-primary">Search</button>
    <?php if($search): ?><a href="<?= url('/admin/manage-users') ?>" class="btn btn-ghost">Clear</a><?php endif; ?>
  </form>
</div>
<div class="card overflow-x">
  <table>
    <thead><tr><th>#</th><th>Full Name</th><th>Email</th><th>Contact</th><th>Bookings</th><th>Spent</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if(empty($users)): ?><tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text3);">No users found.</td></tr>
    <?php else: foreach($users as $u): ?>
    <tr>
      <td class="text-muted">#<?= $u['passenger_id'] ?></td>
      <td class="font-bold" style="color:var(--text);"><?= esc($u['full_name']) ?></td>
      <td class="text-muted text-sm"><?= esc($u['email']) ?></td>
      <td class="text-sm"><?= esc($u['contact_no']??'—') ?></td>
      <td><span style="background:rgba(14,165,233,.1);color:var(--primary);padding:3px 9px;border-radius:var(--radius-sm);font-size:.78rem;font-weight:700;"><?= $u['booking_count'] ?></span></td>
      <td class="font-bold text-success"><?= money($u['total_spent']) ?></td>
      <td><?= badge($u['status']) ?></td>
      <td><div class="flex gap-2 flex-wrap">
        <form method="POST" action="<?= url('/admin/manage-users/status/'.$u['passenger_id']) ?>" style="display:inline;">
          <input type="hidden" name="status" value="<?= $u['status']==='active'?'inactive':'active' ?>">
          <button type="submit" class="btn btn-ghost btn-sm" onclick="return confirm('Toggle status?')"><?= $u['status']==='active'?'Deactivate':'Activate' ?></button>
        </form>
        <a href="<?= url('/admin/manage-users/delete/'.$u['passenger_id']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete user?')">🗑 Del</a>
      </div></td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
</div><script src="<?= url('/public/js/app.js') ?>"></script></body></html>
