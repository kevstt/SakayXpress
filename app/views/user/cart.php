<?php
require_once APP_ROOT . '/app/views/partials/navbar.php';
$cart  = $_SESSION['cart'] ?? [];
$items = [];
$total = 0;
foreach ($cart as $i => $item) {
    $trip  = db()->table('trip')->where('trip_id',$item['trip_id'])->get();
    $route = $trip ? db()->table('route')->where('route_id',$trip['route_id'])->get() : null;
    $seat  = db()->table('seat')->where('seat_id',$item['seat_id'])->get();
    $bus   = $trip ? db()->table('bus')->where('bus_id',$trip['bus_id'])->get() : null;
    if ($trip) $total += $trip['fare'];
    $items[] = compact('trip','route','seat','bus','i');
}
$bank_accounts = BANK_ACCOUNTS;
?>
<a href="<?= url('/trips') ?>" class="back-btn">← Back to Trips</a>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:14px;">
  <div>
    <h1 style="font-size:1.7rem;font-weight:800;color:var(--text);">My Cart </h1>
    <p style="color:var(--text3);font-size:.88rem;margin-top:4px;"><?= count($items) ?> seat(s) selected</p>
  </div>
  <a href="<?= url('/trips') ?>" class="btn btn-outline">+ Add More Seats</a>
</div>

<?php if (empty($items)): ?>
<div class="card" style="padding:70px;text-align:center;">
  <div style="font-size:4rem;margin-bottom:18px;"></div>
  <p style="color:var(--text3);margin-bottom:22px;font-size:1rem;">Your cart is empty.</p>
  <a href="<?= url('/trips') ?>" class="btn btn-primary btn-lg">Browse Trips →</a>
</div>
<?php else: ?>
<div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start;">
  <!-- Items table -->
  <div class="card overflow-x">
    <table>
      <thead><tr><th>Trip</th><th>Seat</th><th>Date & Time</th><th>Fare</th><th></th></tr></thead>
      <tbody>
      <?php foreach($items as $item): ?>
      <tr>
        <td>
          <div class="font-bold" style="color:var(--text);"><?= esc($item['route']['origin']??'?') ?> → <?= esc($item['route']['destination']??'?') ?></div>
          <div class="text-xs text-muted"> <?= esc($item['bus']['bus_no']??'N/A') ?> · <?= esc($item['bus']['plate_no']??'') ?></div>
        </td>
        <td><span style="background:rgba(14,165,233,.1);color:var(--primary);padding:5px 13px;border-radius:var(--radius-sm);font-weight:700;font-size:.88rem;">Seat <?= pad_id($item['seat']['seat_no']??'?',2) ?></span></td>
        <td>
          <div class="text-sm"><?= $item['trip'] ? date('M d, Y',strtotime($item['trip']['departure_date'])) : 'N/A' ?></div>
          <div class="text-xs text-muted"><?= $item['trip'] ? date('h:i A',strtotime($item['trip']['departure_time'])) : '' ?></div>
        </td>
        <td class="font-bold text-success"><?= $item['trip'] ? money($item['trip']['fare']) : '—' ?></td>
        <td><a href="<?= url('/cart/remove/'.$item['i']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove?')">✕</a></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Order Summary + Checkout -->
  <div class="card" style="padding:26px;position:sticky;top:80px;">
    <h3 style="font-size:1.05rem;font-weight:700;margin-bottom:18px;color:var(--text);">Order Summary</h3>
    <?php foreach($items as $item): ?>
    <div style="display:flex;justify-content:space-between;font-size:.84rem;color:var(--text2);margin-bottom:8px;">
      <span><?= esc($item['route']['origin']??'?') ?> → <?= esc($item['route']['destination']??'?') ?> (Seat <?= $item['seat']['seat_no']??'?' ?>)</span>
      <span><?= $item['trip'] ? money($item['trip']['fare']) : '—' ?></span>
    </div>
    <?php endforeach; ?>
    <div style="border-top:1px solid var(--card-border);margin:16px 0 18px;"></div>
    <div style="display:flex;justify-content:space-between;font-size:1.1rem;font-weight:800;color:var(--text);margin-bottom:22px;">
      <span>Total</span>
      <span style="color:var(--success);"><?= money($total) ?></span>
    </div>

    <form method="POST" action="<?= url('/cart/checkout') ?>" enctype="multipart/form-data">
      <input type="hidden" name="payment_method" id="payment_method_input" value="Cash">

      <div style="margin-bottom:14px;">
        <label style="margin-bottom:10px;">Payment Method</label>
        <!-- Payment method cards -->
        <div class="pay-method-grid">
          <!-- Cash -->
          <div class="pay-method-card selected" data-method="Cash" onclick="selectPayMethod(this)">
            <div class="pay-method-icon">💵</div>
            <div class="pay-method-name">Cash</div>
          </div>
          <!-- GCash -->
          <div class="pay-method-card" data-method="GCash" onclick="selectPayMethod(this)">
            <div class="pay-method-icon" style="background:#007DFF;color:#fff;width:40px;height:40px;border-radius:8px;display:flex;align-items:center;justify-content:center;margin:0 auto;font-size:1.1rem;">G</div>
            <div class="pay-method-name">GCash</div>
          </div>
          <!-- Maya -->
          <div class="pay-method-card" data-method="Maya" onclick="selectPayMethod(this)">
            <div class="pay-method-icon" style="background:#00B67A;color:#fff;width:40px;height:40px;border-radius:8px;display:flex;align-items:center;justify-content:center;margin:0 auto;font-size:1rem;font-weight:800;">M</div>
            <div class="pay-method-name">Maya</div>
          </div>
          <!-- Banks -->
          <?php foreach(['BDO','BPI','UnionBank','Metrobank','Landbank'] as $bank): $ba=$bank_accounts[$bank]??[]; ?>
          <div class="pay-method-card" data-method="<?= $bank ?>" onclick="selectPayMethod(this)">
            <div class="pay-method-icon" style="background:<?= $ba['color']??'#333' ?>;color:#fff;width:40px;height:40px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:.68rem;font-weight:800;margin:0 auto;"><?= $bank ?></div>
            <div class="pay-method-name" style="font-size:.72rem;"><?= $bank ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- GCash Details -->
      <div id="gcash-details" style="display:none;background:rgba(0,125,255,.06);border:1px solid rgba(0,125,255,.2);border-radius:var(--radius-sm);padding:14px;margin-bottom:14px;">
        <?php $gcash=$bank_accounts['GCash']??[]; ?>
        <div style="font-size:.82rem;font-weight:700;color:#007DFF;margin-bottom:8px;">GCash Details</div>
        <div style="font-size:.82rem;color:var(--text2);">Account Name: <strong style="color:var(--text);"><?= esc($gcash['account_name']??'') ?></strong></div>
        <div style="font-size:.82rem;color:var(--text2);">Number: <strong style="color:var(--text);"><?= esc($gcash['account_number']??'') ?></strong></div>
        <div style="font-size:.82rem;color:var(--text2);">Amount: <strong class="text-success"><?= money($total) ?></strong></div>
      </div>

      <!-- Maya Details -->
      <div id="maya-details" style="display:none;background:rgba(0,182,122,.06);border:1px solid rgba(0,182,122,.2);border-radius:var(--radius-sm);padding:14px;margin-bottom:14px;">
        <?php $maya=$bank_accounts['Maya']??[]; ?>
        <div style="font-size:.82rem;font-weight:700;color:#00B67A;margin-bottom:8px;">Maya Details</div>
        <div style="font-size:.82rem;color:var(--text2);">Account Name: <strong style="color:var(--text);"><?= esc($maya['account_name']??'') ?></strong></div>
        <div style="font-size:.82rem;color:var(--text2);">Number: <strong style="color:var(--text);"><?= esc($maya['account_number']??'') ?></strong></div>
        <div style="font-size:.82rem;color:var(--text2);">Amount: <strong class="text-success"><?= money($total) ?></strong></div>
      </div>

      <!-- Bank Transfer Details -->
      <div id="bank-details" style="display:none;margin-bottom:14px;">
        <?php foreach(['BDO','BPI','UnionBank','Metrobank','Landbank'] as $bank): $ba=$bank_accounts[$bank]??[]; ?>
        <div id="bank-<?= strtolower($bank) ?>" class="bank-info" style="display:none;background:var(--bg3);border:1px solid var(--card-border);border-radius:var(--radius-sm);padding:14px;">
          <div style="font-size:.82rem;font-weight:700;color:var(--text);margin-bottom:8px;"><?= $bank ?> Bank Transfer</div>
          <div style="font-size:.82rem;color:var(--text2);">Account Name: <strong style="color:var(--text);"><?= esc($ba['account_name']??'') ?></strong></div>
          <div style="font-size:.82rem;color:var(--text2);">Account No: <strong style="color:var(--text);font-size:.9rem;"><?= esc($ba['account_number']??'') ?></strong></div>
          <div style="font-size:.82rem;color:var(--text2);">Amount: <strong class="text-success"><?= money($total) ?></strong></div>
        </div>
        <?php endforeach; ?>
        <div style="margin-top:10px;" class="form-group">
          <label>Reference / Transaction No.</label>
          <input type="text" name="reference_no" placeholder="Enter your transaction number">
        </div>
        <input type="hidden" name="bank_name" id="bank_name_hidden">
      </div>

      <!-- Proof Upload -->
      <div id="proof-upload-section" style="display:none;margin-bottom:14px;">
        <div style="background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);border-radius:var(--radius-sm);padding:12px 14px;margin-bottom:10px;font-size:.82rem;color:var(--warning);">
          Please upload a screenshot of your payment proof. Admin will confirm your booking.
        </div>
        <label>Upload Proof of Payment *</label>
        <input type="file" name="proof_image" accept="image/*" style="cursor:pointer;">
      </div>

      <div style="background:var(--bg3);border:1px solid var(--card-border);border-radius:var(--radius-sm);padding:12px;margin-bottom:14px;font-size:.8rem;color:var(--text2);">
        ℹ️ Cash: pay on board. Digital payments pending admin confirmation.
      </div>
      <button type="submit" class="btn btn-primary btn-full" style="padding:14px;font-size:1rem;"
              onclick="return confirm('Confirm booking for all seats?')">✅ Confirm Booking</button>
    </form>
  </div>
</div>
<?php endif; ?>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
<script>
// Set bank name on select
document.querySelectorAll('.pay-method-card[data-method]').forEach(function(el){
  el.addEventListener('click', function(){
    var banks=['BDO','BPI','UnionBank','Metrobank','Landbank'];
    var m = this.dataset.method;
    var h = document.getElementById('bank_name_hidden');
    if(h && banks.includes(m)) h.value = m;
  });
});
</script>
</body></html>
