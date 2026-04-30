<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';

$filter   = $_GET['status'] ?? 'all';
$payments = db()->table('payment')->get_all() ?: [];
foreach ($payments as &$p) {
    $b = db()->table('booking')->where('booking_id',$p['booking_id'])->get();
    $p['booking']   = $b;
    $p['passenger'] = $b ? db()->table('passenger')->where('passenger_id',$b['passenger_id'])->get() : null;
    $p['trip']      = $b ? db()->table('trip')->where('trip_id',$b['trip_id'])->get() : null;
    $p['route']     = $p['trip'] ? db()->table('route')->where('route_id',$p['trip']['route_id'])->get() : null;
} unset($p);
$payments = array_reverse($payments);
if ($filter !== 'all') $payments = array_filter($payments, fn($p) => $p['status'] === $filter);
$total_paid = array_sum(array_column(array_filter($payments, fn($p) => $p['status']==='paid'), 'amount'));
?>
<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div class="page-header">
  <div class="page-title">Payments 💳</div>
  <div class="page-sub">All payment transactions — confirm digital proofs here</div>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
  <div class="filter-tabs">
    <?php foreach(['all'=>'All','paid'=>'Paid','pending'=>'Pending Confirmation','failed'=>'Failed'] as $k=>$l): ?>
    <a href="?status=<?= $k ?>" class="filter-tab <?= $filter===$k?'active':'' ?>"><?= esc($l) ?></a>
    <?php endforeach; ?>
  </div>
  <div style="background:rgba(34,197,94,.08);border:1px solid rgba(34,197,94,.2);padding:8px 18px;border-radius:var(--radius-sm);font-size:.88rem;">
    💰 Collected: <strong class="text-success"><?= money($total_paid) ?></strong>
  </div>
</div>

<div class="card overflow-x">
  <table>
    <thead><tr><th>#</th><th>Passenger</th><th>Route</th><th>Method</th><th>Amount</th><th>Date</th><th>Status</th><th>Proof</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (empty($payments)): ?>
      <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text3);">No payments found.</td></tr>
    <?php else: foreach ($payments as $p):
      // Determine if this is a cash payment
      $isCash = (strtolower(trim($p['payment_method'] ?? '')) === 'cash');
    ?>
    <tr>
      <td class="text-muted text-sm">PAY-<?= pad_id($p['payment_id']) ?></td>
      <td>
        <div class="font-bold" style="color:var(--text);"><?= esc($p['passenger']['full_name']??'N/A') ?></div>
        <div class="text-xs text-muted"><?= esc($p['passenger']['email']??'') ?></div>
      </td>
      <td class="text-sm"><?= $p['route'] ? esc($p['route']['origin']).' → '.esc($p['route']['destination']) : 'N/A' ?></td>
      <td>
        <span style="font-weight:600;color:var(--text);"><?= esc($p['payment_method']) ?></span>
        <?php if ($p['bank_name']): ?><div class="text-xs text-muted"><?= esc($p['bank_name']) ?></div><?php endif; ?>
        <?php if ($p['reference_no']): ?><div class="text-xs text-muted">Ref: <?= esc($p['reference_no']) ?></div><?php endif; ?>
      </td>
      <td class="font-bold text-success"><?= money($p['amount']) ?></td>
      <td class="text-sm text-muted"><?= date('M d Y, H:i', strtotime($p['payment_date'])) ?></td>
      <td><?= badge($p['status']) ?></td>

      <!-- PROOF COLUMN -->
      <td>
        <?php if ($isCash): ?>
          <!-- Cash: no digital proof, just label -->
          <span style="display:inline-flex;align-items:center;gap:5px;background:rgba(100,116,139,.1);color:var(--text3);padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:600;">
            💵 Cash / Settled
          </span>
        <?php elseif ($p['proof_image']): ?>
          <!-- Online with proof image uploaded -->
          <a href="#"
             onclick="event.preventDefault();showAdminProof('<?= esc($p['proof_image']) ?>','<?= esc($p['passenger']['full_name']??'') ?>','<?= esc($p['payment_method']) ?>','<?= esc($p['reference_no']??'') ?>');"
             style="display:inline-flex;align-items:center;gap:5px;background:rgba(14,165,233,.1);color:var(--primary);padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:600;text-decoration:none;">
            📸 Online / w Proof
          </a>
        <?php else: ?>
          <!-- Online but no proof image uploaded -->
          <span style="display:inline-flex;align-items:center;gap:5px;background:rgba(239,68,68,.08);color:var(--danger);padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:600;">
            ⚠️ Online / No Proof
          </span>
        <?php endif; ?>
      </td>

      <!-- ACTIONS COLUMN -->
      <td>
        <div class="flex gap-2 flex-wrap">
        <?php if ($p['status'] === 'pending'): ?>
          <?php if ($isCash): ?>
            <!-- Cash: confirm directly, no proof needed -->
            <a href="<?= url('/admin/payments/confirm/'.$p['payment_id']) ?>"
               class="btn btn-success btn-sm"
               onclick="return confirm('Confirm cash payment received?')">✓ Confirm Cash</a>
          <?php else: ?>
            <!-- Online: must view proof in modal first, then confirm/reject inside modal -->
            <a href="#"
               onclick="event.preventDefault();openAdminConfirmModal('<?= esc($p['proof_image']) ?>','<?= esc($p['passenger']['full_name']??'') ?>','<?= esc($p['payment_method']) ?>','<?= esc($p['reference_no']??'') ?>','<?= url('/admin/payments/confirm/'.$p['payment_id']) ?>','<?= url('/admin/payments/reject/'.$p['payment_id']) ?>');"
               class="btn btn-warning btn-sm">👁️ View Proof & Act</a>
          <?php endif; ?>
        <?php elseif ($p['status'] === 'paid'): ?>
          <span class="text-xs text-muted">✓ Settled</span>
        <?php else: ?>
          <a href="<?= url('/admin/payments/confirm/'.$p['payment_id']) ?>" class="btn btn-success btn-sm">Mark Paid</a>
        <?php endif; ?>
        </div>
      </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
</div>

<!-- View-Only Proof Modal (from Proof column click) -->
<div id="adminViewProofModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.8);z-index:9998;align-items:center;justify-content:center;" onclick="this.style.display='none'">
  <div style="background:#fff;border-radius:14px;padding:24px;max-width:540px;width:95%;max-height:92vh;overflow:auto;" onclick="event.stopPropagation()">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <h3 style="margin:0;font-size:1rem;font-weight:700;">📸 Payment Proof</h3>
      <button onclick="document.getElementById('adminViewProofModal').style.display='none'" style="background:none;border:none;font-size:1.4rem;cursor:pointer;">✕</button>
    </div>
    <p id="viewProofInfo" style="font-size:.82rem;color:#64748b;margin-bottom:10px;"></p>
    <div id="viewProofRefRow" style="display:none;font-size:.82rem;color:#334155;margin-bottom:10px;padding:8px 12px;background:#f1f5f9;border-radius:8px;">
      📋 Ref No: <strong id="viewProofRef"></strong>
    </div>
    <img id="viewProofImg" src="" alt="Proof" style="max-width:100%;border-radius:8px;display:block;">
  </div>
</div>

<!-- Confirm/Reject Modal (from Actions column — online payments) -->
<div id="adminConfirmModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.78);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:var(--card,#fff);border-radius:14px;padding:28px;max-width:530px;width:95%;box-shadow:0 20px 60px rgba(0,0,0,.3);">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
      <h3 style="margin:0;font-size:1.08rem;font-weight:700;color:var(--text,#0f172a);">💳 Review Online Payment</h3>
      <button onclick="closeAdminConfirmModal()" style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:#94a3b8;">✕</button>
    </div>
    <p id="confirmProofInfo" style="font-size:.82rem;color:var(--text3,#64748b);margin-bottom:12px;"></p>
    <div id="confirmRefRow" style="display:none;font-size:.82rem;color:var(--text2,#334155);margin-bottom:12px;padding:8px 12px;background:var(--bg3,#f1f5f9);border-radius:8px;">
      📋 Reference No: <strong id="confirmRef"></strong>
    </div>
    <!-- Proof image area -->
    <div style="text-align:center;margin-bottom:16px;min-height:90px;border:1px solid var(--card-border,#e2e8f0);border-radius:10px;padding:12px;background:var(--bg3,#f8fafc);">
      <img id="confirmProofImg" src="" alt="Payment Proof" style="max-width:100%;max-height:340px;border-radius:8px;display:none;">
      <div id="confirmNoImg" style="color:var(--text3,#94a3b8);font-size:.88rem;padding:28px 0;display:none;">
        ⚠️ Passenger did not upload a proof image.
      </div>
    </div>
    <p style="font-size:.77rem;color:var(--text3,#94a3b8);text-align:center;margin-bottom:14px;">Review the proof above then Confirm or Reject.</p>
    <div style="display:flex;gap:10px;">
      <button onclick="closeAdminConfirmModal()" class="btn btn-outline" style="flex:1;">Cancel</button>
      <a id="confirmRejectBtn" href="#" class="btn btn-danger" style="flex:1;text-align:center;" onclick="return confirm('Reject this payment?')">✗ Reject</a>
      <a id="confirmApproveBtn" href="#" class="btn btn-success" style="flex:1;text-align:center;" onclick="return confirm('Confirm this payment as PAID?')">✓ Confirm Paid</a>
    </div>
  </div>
</div>

<script>
// View-only proof modal (Proof column)
function showAdminProof(proofFile, paxName, method, refNo) {
    document.getElementById('viewProofInfo').textContent = 'Passenger: ' + paxName + '  |  Method: ' + method;
    var refRow = document.getElementById('viewProofRefRow');
    if (refNo) { document.getElementById('viewProofRef').textContent = refNo; refRow.style.display = 'block'; }
    else        { refRow.style.display = 'none'; }
    document.getElementById('viewProofImg').src = '<?= url('/public/uploads/payment_proofs/') ?>' + proofFile;
    document.getElementById('adminViewProofModal').style.display = 'flex';
}

// Confirm/Reject modal (Actions column — online only)
function openAdminConfirmModal(proofFile, paxName, method, refNo, confirmUrl, rejectUrl) {
    document.getElementById('confirmProofInfo').textContent = 'Passenger: ' + paxName + '  |  Method: ' + method;
    var refRow = document.getElementById('confirmRefRow');
    if (refNo) { document.getElementById('confirmRef').textContent = refNo; refRow.style.display = 'block'; }
    else        { refRow.style.display = 'none'; }

    var img   = document.getElementById('confirmProofImg');
    var noImg = document.getElementById('confirmNoImg');
    if (proofFile) {
        img.src = '<?= url('/public/uploads/payment_proofs/') ?>' + proofFile;
        img.style.display = 'block';
        noImg.style.display = 'none';
    } else {
        img.style.display = 'none';
        noImg.style.display = 'block';
    }
    document.getElementById('confirmApproveBtn').href = confirmUrl;
    document.getElementById('confirmRejectBtn').href  = rejectUrl;
    document.getElementById('adminConfirmModal').style.display = 'flex';
}
function closeAdminConfirmModal() {
    document.getElementById('adminConfirmModal').style.display = 'none';
}
document.addEventListener('DOMContentLoaded', function() {
    var m = document.getElementById('adminConfirmModal');
    if (m) m.addEventListener('click', function(e){ if(e.target===m) closeAdminConfirmModal(); });
});
</script>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>