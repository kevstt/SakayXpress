<?php
require_once APP_ROOT . '/app/views/partials/navbar.php';
$pid       = $_SESSION['passenger']['passenger_id'];
$passenger = db()->table('passenger')->where('passenger_id',$pid)->get();
$initials  = name_initials($passenger['full_name']); // "Kevin Balita" → "KB"
$bookings  = db()->table('booking')->where('passenger_id',$pid)->get_all() ?: [];
$bookings  = array_reverse($bookings);
$total_spent = 0;
foreach ($bookings as &$b) {
    $b['trip']    = db()->table('trip')->where('trip_id',$b['trip_id'])->get();
    $b['route']   = $b['trip'] ? db()->table('route')->where('route_id',$b['trip']['route_id'])->get() : null;
    $b['seat']    = db()->table('seat')->where('seat_id',$b['seat_id'])->get();
    $b['payment'] = db()->table('payment')->where('booking_id',$b['booking_id'])->get();
    if (in_array($b['payment_status'],['paid','unpaid'])) $total_spent += $b['total_amount'];
} unset($b);
?>
<style>
@media (max-width: 900px) {
  .profile-grid { grid-template-columns: 1fr !important; }
  .profile-grid > div:first-child { order: 2; }
  .profile-grid > div:last-child { order: 1; }
}
.profile-grid table { table-layout: auto; width: 100%; }
.profile-grid td, .profile-grid th { 
  white-space: nowrap !important; 
  min-width: 80px;
}
</style>
<a href="<?= url('/') ?>" class="back-btn">← Back to Home</a>
<div class="profile-grid" style="display:grid;grid-template-columns:300px 1fr;gap:26px;align-items:start;">

  <!-- Profile Sidebar -->
  <div>
    <div class="card" style="padding:28px;margin-bottom:16px;">
      <div style="text-align:center;margin-bottom:22px;">
        <!-- KB-style initials avatar -->
        <div class="avatar-initials xl" style="margin:0 auto 14px;">
          <?= esc($initials) ?>
        </div>
        <div style="font-size:1.1rem;font-weight:800;color:var(--text);"><?= esc($passenger['full_name']) ?></div>
        <div style="font-size:.8rem;color:var(--text3);margin-top:4px;"><?= esc($passenger['email']) ?></div>
        <div style="margin-top:10px;"><?= badge($passenger['status']??'active') ?></div>
      </div>
      <div style="font-size:.82rem;color:var(--text2);line-height:2;border-top:1px solid var(--card-border);padding-top:16px;">
        <?php if($passenger['contact_no']): ?><div>📞 <?= esc($passenger['contact_no']) ?></div><?php endif; ?>
        <?php if($passenger['address']): ?><div>📍 <?= esc($passenger['address']) ?></div><?php endif; ?>
        <?php if($passenger['created_at']??null): ?><div>Member since <?= date('M Y',strtotime($passenger['created_at'])) ?></div><?php endif; ?>
      </div>
    </div>

    <!-- Stats -->
    <div class="card" style="padding:20px;margin-bottom:16px;">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;text-align:center;">
        <div style="background:var(--bg3);border-radius:var(--radius-sm);padding:14px;border:1px solid var(--card-border);">
          <div style="font-size:1.6rem;font-weight:800;color:var(--text);"><?= count($bookings) ?></div>
          <div style="font-size:.7rem;color:var(--text3);text-transform:uppercase;">Bookings</div>
        </div>
        <div style="background:var(--bg3);border-radius:var(--radius-sm);padding:14px;border:1px solid var(--card-border);">
          <div style="font-size:1.1rem;font-weight:800;color:var(--success);"><?= money($total_spent) ?></div>
          <div style="font-size:.7rem;color:var(--text3);text-transform:uppercase;">Total Spent</div>
        </div>
      </div>
    </div>

    <!-- Edit Profile -->
    <div class="card" style="padding:24px;">
      <h3 style="font-size:.88rem;font-weight:700;margin-bottom:16px;color:var(--text2);text-transform:uppercase;letter-spacing:.8px;">Edit Profile</h3>
      <form method="POST" action="<?= url('/profile/update') ?>">
        <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?= esc($passenger['full_name']) ?>" required></div>
        <div class="form-group"><label>Contact No.</label><input type="tel" name="contact_no" value="<?= esc($passenger['contact_no']??'') ?>"></div>
        <div class="form-group"><label>Address</label><input type="text" name="address" value="<?= esc($passenger['address']??'') ?>"></div>
        <div class="form-group" style="margin-bottom:16px;"><label>New Password (leave blank)</label><input type="password" name="password" placeholder="••••••••" minlength="6"></div>
        <button type="submit" class="btn btn-primary btn-full">Save Changes</button>
      </form>
    </div>
  </div>

  <!-- Bookings -->
  <div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:12px;">
      <h2 style="font-size:1.3rem;font-weight:800;color:var(--text);">My Bookings</h2>
      <a href="<?= url('/trips') ?>" class="btn btn-primary">+ Book a Trip</a>
    </div>
    <?php if (empty($bookings)): ?>
    <div class="card" style="padding:50px;text-align:center;color:var(--text3);">
      <div style="font-size:3rem;margin-bottom:14px;"></div>
      No bookings yet. <a href="<?= url('/trips') ?>" style="color:var(--text);font-weight:700;text-decoration:none;">Browse trips →</a>
    </div>
    <?php else: ?>
    <div class="card overflow-x">
      <table>
        <thead><tr><th>#</th><th>Route</th><th>Date</th><th>Seat</th><th>Fare</th><th>Payment</th><th>Method</th><th>Ticket</th></tr></thead>
        <tbody>
        <?php foreach($bookings as $b): ?>
        <tr>
          <td class="font-bold text-muted">#<?= pad_id($b['booking_id']) ?></td>
          <td>
            <div class="font-bold" style="color:var(--text);"><?= $b['route'] ? esc($b['route']['origin']).' → '.esc($b['route']['destination']) : 'N/A' ?></div>
            <div class="text-xs text-muted"><?= $b['trip'] ? date('h:i A',strtotime($b['trip']['departure_time'])) : '' ?></div>
          </td>
          <td class="text-sm"><?= $b['trip'] ? date('M d, Y',strtotime($b['trip']['departure_date'])) : 'N/A' ?></td>
          <td><span style="background:var(--bg3);border:1px solid var(--card-border);color:var(--text);padding:3px 10px;border-radius:var(--radius-sm);font-weight:700;font-size:.82rem;font-family:'DM Mono',monospace;">
            <?= $b['seat'] ? 'Seat '.pad_id($b['seat']['seat_no'],2) : 'N/A' ?>
          </span></td>
          <td class="font-bold text-success"><?= money($b['total_amount']) ?></td>
          <td><?= badge($b['payment_status']) ?></td>
          <td class="text-sm"><?= esc($b['payment']['payment_method']??'N/A') ?></td>
          <td>
            <a href="<?= url('/ticket/'.$b['booking_id']) ?>" target="_blank" class="btn btn-primary btn-sm">🎟️ Ticket</a>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Pending Payment Confirmation Modal -->
<?php if (!empty($_SESSION['pending_confirmation'])): ?>
<div id="pendingModal" class="modal-overlay" style="display:flex;align-items:center;justify-content:center;position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:9999;">
  <div class="modal-content" style="background:#fff;border-radius:16px;padding:36px;max-width:420px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.3);position:relative;">
    <button onclick="document.getElementById('pendingModal').style.display='none'" style="position:absolute;top:12px;right:12px;background:none;border:none;font-size:1.5rem;cursor:pointer;color:#94a3b8;">✕</button>
    <div id="pendingEmoji" style="font-size:3rem;margin-bottom:16px;">⏳</div>
    <h2 id="pendingTitle" style="font-size:1.4rem;font-weight:800;color:#0f172a;margin-bottom:12px;">Payment Pending Confirmation</h2>
    <p id="pendingDesc" style="color:#64748b;margin-bottom:20px;line-height:1.6;">
      Your online payment is being processed.<br>
      Please wait <strong style="color:#f59e0b;">up to 3 minutes</strong> for admin to confirm your payment.
    </p>
    <div id="countdown" style="font-size:2.5rem;font-weight:800;color:#0ea5e9;font-family:monospace;margin-bottom:20px;">03:00</div>
    <div id="refreshBtn" style="display:none;margin-bottom:20px;">
      <button onclick="location.reload()" style="background:#0ea5e9;color:#fff;border:none;padding:12px 28px;border-radius:8px;font-size:1rem;font-weight:600;cursor:pointer;">🔄 Check Status</button>
    </div>
    <p id="pendingNote" style="font-size:.85rem;color:#94a3b8;margin-bottom:0;">
      You can check your booking status in your profile.<br>
      <strong>Do not close this page</strong> until confirmation.
    </p>
  </div>
</div>
<script>
(function() {
  var modal = document.getElementById('pendingModal');
  var countdownEl = document.getElementById('countdown');
  var emojiEl = document.getElementById('pendingEmoji');
  var titleEl = document.getElementById('pendingTitle');
  var descEl = document.getElementById('pendingDesc');
  var noteEl = document.getElementById('pendingNote');
  var refreshBtn = document.getElementById('refreshBtn');
  var seconds = 180; // 3 minutes
  
  function updateCountdown() {
    var m = Math.floor(seconds / 60);
    var s = seconds % 60;
    countdownEl.textContent = (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s);
    if (seconds <= 0) {
      clearInterval(timer);
      countdownEl.style.display = 'none';
      // Show completion message
      emojiEl.textContent = '⏱️';
      titleEl.textContent = 'Waiting for Confirmation';
      titleEl.style.color = '#f59e0b';
      descEl.innerHTML = 'Admin is reviewing your payment.<br>Click the button below to check status.';
      noteEl.style.display = 'none';
      refreshBtn.style.display = 'block';
      return;
    }
    seconds--;
  }
  
  var timer = setInterval(updateCountdown, 1000);
  updateCountdown();
})();
</script>
<?php unset($_SESSION['pending_confirmation']); endif; ?>

<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>