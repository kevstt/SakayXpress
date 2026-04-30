<?php
require_once APP_ROOT . '/app/middleware/auth_driver.php';
auth_driver();
$trip_id = (int)segment(3);
$trip    = db()->table('trip')->where('trip_id',$trip_id)->where('driver_id',$_SESSION['driver']['driver_id'])->get();
if (!$trip) { flash('error','Trip not found.'); header('Location:'.url('/driver/dashboard')); exit; }
$route    = db()->table('route')->where('route_id',$trip['route_id'])->get();
$bus      = db()->table('bus')->where('bus_id',$trip['bus_id'])->get();
// Only count active bookings (not cancelled) so seat goes back to available
$bookings = array_filter(db()->table('booking')->where('trip_id',$trip_id)->get_all() ?: [], fn($b) => $b['payment_status'] !== 'cancelled');
$bookings = array_values($bookings);
foreach ($bookings as &$bk) {
    $bk['passenger'] = db()->table('passenger')->where('passenger_id',$bk['passenger_id'])->get();
    $bk['seat']      = db()->table('seat')->where('seat_id',$bk['seat_id'])->get();
    $bk['payment']   = db()->table('payment')->where('booking_id',$bk['booking_id'])->get();
} unset($bk);

// Get all seats for this bus
$all_seats = db()->table('seat')->where('bus_id',$trip['bus_id'])->get_all() ?: [];
usort($all_seats, fn($a,$b) => $a['seat_no'] - $b['seat_no']);

// Get booked seat IDs for this trip
// Collect seat_ids that are occupied (booked by user OR taken by driver)
$booked_seat_ids = array_column($bookings, 'seat_id');
?>
<!DOCTYPE html>
<html lang="<?= esc(get_lang()) ?>" data-theme="<?= esc(get_theme()) ?>">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Trip Details — SakayXpress Driver</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('/public/css/app.css') ?>">
<style>
.seat-taken {
    background: rgba(245,158,11,0.15) !important;
    border-color: #f59e0b !important;
    color: #b45309 !important;
    cursor: pointer !important;
}
.seat-taken:hover {
    background: rgba(245,158,11,0.28) !important;
}
</style>
<script>(function(){ const t=localStorage.getItem('sx_theme')||'light'; document.documentElement.setAttribute('data-theme',t); })();</script>
</head>
<body>
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= url('/driver/dashboard') ?>" class="nav-logo">Driver Portal</a>
    <div class="nav-links">
      <a href="<?= url('/driver/dashboard') ?>">Dashboard</a>
      <span id="drv-clock-t" style="font-size:.78rem;font-weight:700;color:var(--text2);letter-spacing:.3px;font-family:monospace;min-width:62px;text-align:center;">--:-- --</span>
      <script>(function(){function t(){var n=new Date(),p=new Date(n.toLocaleString('en-US',{timeZone:'Asia/Manila'})),h=p.getHours(),m=p.getMinutes(),a=h>=12?'PM':'AM';h=h%12;if(!h)h=12;var e=document.getElementById('drv-clock-t');if(e)e.textContent=h+':'+(m<10?'0':'')+m+' '+a;}t();setInterval(t,1000);})();</script>
      <a href="<?= url('/driver/logout') ?>" style="color:var(--danger);font-weight:600;font-size:.88rem;">Logout</a>
    </div>
  </div>
</nav>
<div style="max-width:1000px;margin:0 auto;padding:32px 24px;">
<a href="<?= url('/driver/dashboard') ?>" class="back-btn">← Dashboard</a>
<div class="page-header">
  <div class="page-title">Trip #<?= $trip_id ?> Details</div>
  <div class="page-sub"><?= esc($route['origin']??'?') ?> → <?= esc($route['destination']??'?') ?></div>
</div>

<div style="display:grid;grid-template-columns:1fr 280px;gap:22px;margin-bottom:24px;">
  <div class="card" style="padding:22px;">
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;">
      <?php $tinfo=[['📅 Date',date('M d, Y',strtotime($trip['departure_date']))],['🕐 Time',date('h:i A',strtotime($trip['departure_time']))],['🚌 Bus',esc($bus['bus_no']??'N/A').' ('.esc($bus['plate_no']??'').')'],['📍 Distance',number_format($route['distance']??0,1).' km'],['⏱ Est. Time',($route['est_time']??0).' min'],['💰 Fare',money($trip['fare'])]];
      foreach($tinfo as $ti): ?>
      <div style="background:var(--bg3);border:1px solid var(--card-border);border-radius:var(--radius-sm);padding:12px;">
        <div style="font-size:.7rem;color:var(--text3);text-transform:uppercase;margin-bottom:4px;"><?= $ti[0] ?></div>
        <div style="font-weight:700;color:var(--text);"><?= $ti[1] ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card" style="padding:20px;text-align:center;">
    <div style="font-size:2.5rem;font-weight:800;color:var(--primary);"><?= count($bookings) ?></div>
    <div style="font-size:.78rem;color:var(--text3);text-transform:uppercase;margin-bottom:14px;">Passengers</div>
    <?= badge($trip['status'],['ontrip'=>['#8b5cf6','On Trip'],'completed'=>['#3b82f6','Completed']]) ?>
  </div>
</div>

<h3 style="font-size:1rem;font-weight:700;margin-bottom:14px;color:var(--text);">Passenger Manifest</h3>
<div class="card overflow-x" id="manifest">
  <table>
    <thead><tr><th>Seat</th><th>Passenger</th><th>Contact</th><th>Payment</th><th>Method</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php if(empty($bookings)): ?>
      <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text3);">No passengers booked yet.</td></tr>
    <?php else: foreach($bookings as $bk): ?>
    <tr>
      <td><span style="background:rgba(14,165,233,.1);color:var(--primary);padding:4px 12px;border-radius:var(--radius-sm);font-weight:700;">Seat <?= pad_id($bk['seat']['seat_no']??'?',2) ?></span></td>
      <td>
        <div class="font-bold" style="color:var(--text);"><?= esc($bk['passenger']['full_name']??'N/A') ?></div>
        <div class="text-xs text-muted"><?= esc($bk['passenger']['email']??'') ?></div>
      </td>
      <td class="text-sm"><?= esc($bk['passenger']['contact_no']??'—') ?></td>
      <td class="font-bold text-success"><?= money($bk['total_amount']) ?></td>
      <td class="text-sm"><?= esc($bk['payment']['payment_method']??'N/A') ?></td>
      <td>
        <?php
          $payStatus = $bk['payment']['status'] ?? 'pending';
          $isCashPay = (strtolower(trim($bk['payment']['payment_method'] ?? '')) === 'cash');
        ?>
        <?php if($payStatus === 'paid'): ?>
        <span style="background:rgba(34,197,94,0.12);color:var(--success);padding:4px 10px;border-radius:var(--radius-sm);font-weight:700;font-size:.75rem;">✓ PAID</span>
        <?php elseif($isCashPay): ?>
        <span style="background:rgba(100,116,139,0.12);color:var(--text3);padding:4px 10px;border-radius:var(--radius-sm);font-weight:700;font-size:.75rem;">💵 CASH</span>
        <?php else: ?>
        <span style="background:rgba(245,158,11,0.12);color:#f59e0b;padding:4px 10px;border-radius:var(--radius-sm);font-weight:700;font-size:.75rem;">⏳ PENDING</span>
        <?php endif; ?>
      </td>
      <td>
        <?php if(!$isCashPay): ?>
        <!-- Online payment: show View Proof regardless of status so driver can always see proof -->
        <button type="button"
          class="btn btn-warning btn-sm"
          onclick="showProofModal(<?= $bk['booking_id'] ?>, '<?= esc($bk['payment']['proof_image'] ?? '') ?>', '<?= esc($bk['passenger']['full_name'] ?? 'N/A') ?>', '<?= esc($bk['payment']['reference_no'] ?? '') ?>', '<?= esc($bk['payment']['payment_method'] ?? '') ?>', <?= ($payStatus !== 'paid') ? 'true' : 'false' ?>)">
          👁️ View Proof<?= ($bk['payment']['proof_image'] ?? '') ? '' : ' ⚠️' ?>
        </button>
        <?php endif; ?>
        <a href="<?= url('/driver/receipt/'.$bk['booking_id']) ?>" target="_blank" class="btn btn-outline btn-sm">🖨️ Print</a>
      </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<!-- Seat Management -->
<h3 style="font-size:1rem;font-weight:700;margin:28px 0 14px;color:var(--text);">🪑 Seat Management</h3>
<p style="font-size:.85rem;color:var(--text3);margin-bottom:16px;">Manage seat availability. Click on a booked seat to cancel booking (for walk-in passengers).</p>

<div class="flex gap-3 mb-3 flex-wrap">
  <div class="flex items-center gap-2" style="font-size:.82rem;color:var(--text2);">
    <div style="width:26px;height:26px;background:rgba(34,197,94,0.12);border:1.5px solid var(--success);border-radius:6px;"></div>
    Available
  </div>
  <div class="flex items-center gap-2" style="font-size:.82rem;color:var(--text2);">
    <div style="width:26px;height:26px;background:rgba(239,68,68,0.12);border:1.5px solid var(--danger);border-radius:6px;"></div>
    Booked (Online)
  </div>
  <div class="flex items-center gap-2" style="font-size:.82rem;color:var(--text2);">
    <div style="width:26px;height:26px;background:rgba(245,158,11,0.15);border:1.5px solid var(--warning,#f59e0b);border-radius:6px;"></div>
    Taken (Walk-in)
  </div>
</div>

<div class="card" style="padding:24px;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
    <h4 style="font-size:.95rem;font-weight:700;color:var(--text);">🚌 Bus Seat Layout</h4>
    <span style="font-size:.82rem;color:var(--text3);"><?= count($all_seats) ?> total &nbsp;|&nbsp; <?= count($booked_seat_ids) ?> booked &nbsp;|&nbsp; <?= count($all_seats)-count($booked_seat_ids) ?> available</span>
  </div>
  
  <!-- Driver cab -->
  <div style="display:flex;justify-content:flex-end;margin-bottom:14px;">
    <div style="background:var(--bg3);border:1px dashed var(--card-border);border-radius:var(--radius-sm);padding:7px 16px;font-size:.78rem;color:var(--text3);">🧑‍✈️ Driver</div>
  </div>

  <!-- Seat Grid: 4 per row with aisle -->
  <div class="seat-grid" style="max-width:360px;">
  <?php $col=0;
  foreach($all_seats as $s):
      // Check seat status from DB (booked=user, taken=driver walk-in)
      $seat_status   = $s['status']; // 'available', 'booked', 'taken'
      $is_occupied   = in_array($s['seat_id'], $booked_seat_ids);
      if ($col===2) echo '<div></div>'; // aisle
      $col++; if($col>4) $col=1;
      $num = str_pad($s['seat_no'],2,'0',STR_PAD_LEFT);
      if ($is_occupied):
        // Find the booking for this seat
        $booking_for_seat = null;
        foreach($bookings as $bk) { if($bk['seat_id']==$s['seat_id']) { $booking_for_seat = $bk; break; } }
        $pax_name = $booking_for_seat['passenger']['full_name'] ?? 'Walk-in';
        $is_taken  = ($seat_status === 'taken');  // driver added
        $is_booked = ($seat_status === 'booked'); // user booked online
        $seat_class = $is_taken ? 'seat-taken' : 'seat-booked';
        $seat_label = $is_taken ? 'Taken' : 'Booked';
  ?>
    <div class="seat-btn <?= $seat_class ?>" style="cursor:pointer;"
         onclick="showSeatInfo(<?= $booking_for_seat['booking_id'] ?>, <?= $trip_id ?>, '<?= $num ?>', '<?= esc($pax_name) ?>', '<?= $seat_label ?>')"
         title="<?= $seat_label ?>: <?= esc($pax_name) ?>">
      <div><?= $num ?></div>
      <div style="font-size:.52rem;margin-top:1px;"><?= $seat_label ?></div>
    </div>
  <?php else: ?>
    <div class="seat-btn seat-available" style="cursor:pointer;"
         onclick="openAddPassengerModal(<?= $s['seat_id'] ?>, '<?= $num ?>')"
         title="Available — click to add walk-in passenger">
      <div><?= $num ?></div>
    </div>
  <?php endif; ?>
  <?php endforeach; ?>
  </div>

  <div style="margin-top:20px;padding-top:18px;border-top:1px solid var(--card-border);font-size:.82rem;color:var(--text3);">
    💡 Click <span style="color:var(--success);font-weight:700;">Available</span> to add walk-in. Click <span style="color:var(--danger);font-weight:700;">Booked</span> or <span style="color:#f59e0b;font-weight:700;">Taken</span> to view details or cancel.
  </div>
</div>


<!-- Proof of Payment Modal -->
<div id="proofModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.65);z-index:10000;align-items:center;justify-content:center;">
  <div style="background:var(--card);border-radius:var(--radius);padding:28px;max-width:480px;width:94%;box-shadow:var(--shadow-lg);position:relative;">
    <h3 style="font-size:1.05rem;font-weight:700;margin-bottom:4px;color:var(--text);">💳 Proof of Payment</h3>
    <p style="font-size:.82rem;color:var(--text3);margin-bottom:16px;">
      Passenger: <strong id="proofPaxName"></strong> &nbsp;|&nbsp; Method: <strong id="proofMethod"></strong>
    </p>
    <div id="proofRefRow" style="font-size:.82rem;color:var(--text2);margin-bottom:14px;display:none;">
      Reference No: <strong id="proofRef"></strong>
    </div>
    <div id="proofImgWrap" style="text-align:center;margin-bottom:18px;min-height:80px;border:1px solid var(--card-border);border-radius:10px;padding:12px;background:var(--bg3);">
      <img id="proofImg" src="" alt="Proof of Payment"
        style="max-width:100%;max-height:340px;border-radius:8px;display:none;" />
      <div id="proofNoImg" style="color:var(--text3);font-size:.88rem;padding:24px 0;">
        ⚠️ No proof image uploaded by the passenger.
      </div>
    </div>
    <div style="display:flex;gap:10px;">
      <button type="button" onclick="closeProofModal()" class="btn btn-outline" style="flex:1;">Close</button>
      <a id="proofConfirmBtn" href="#" class="btn btn-success" style="flex:2;text-align:center;display:none;" onclick="return confirm('Confirm this online payment as PAID?')">✓ Confirm Payment</a>
    </div>
  </div>
</div>

<script>
// canConfirm = true means payment is still pending (driver can confirm)
// canConfirm = false means already paid (view-only)
function showProofModal(bookingId, proofFile, paxName, refNo, method, canConfirm) {
    document.getElementById('proofPaxName').textContent = paxName;
    document.getElementById('proofMethod').textContent  = method;

    var refRow = document.getElementById('proofRefRow');
    if (refNo) { document.getElementById('proofRef').textContent = refNo; refRow.style.display = 'block'; }
    else        { refRow.style.display = 'none'; }

    var img   = document.getElementById('proofImg');
    var noImg = document.getElementById('proofNoImg');
    if (proofFile) {
        img.src = '<?= url('/public/uploads/payment_proofs/') ?>' + proofFile;
        img.style.display = 'block';
        noImg.style.display = 'none';
    } else {
        img.style.display = 'none';
        noImg.style.display = 'block';
    }

    var confirmBtn = document.getElementById('proofConfirmBtn');
    if (canConfirm) {
        confirmBtn.href = '<?= url('/driver/confirm-payment/') ?>' + bookingId;
        confirmBtn.style.display = 'block';
    } else {
        confirmBtn.style.display = 'none';
    }

    document.getElementById('proofModal').style.display = 'flex';
}
function closeProofModal() {
    document.getElementById('proofModal').style.display = 'none';
}
document.addEventListener('DOMContentLoaded', function() {
    var pm = document.getElementById('proofModal');
    if (pm) pm.addEventListener('click', function(e){ if(e.target===pm) closeProofModal(); });
});
</script>
<div id="seatInfoModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:var(--card);border-radius:var(--radius);padding:28px;max-width:380px;width:90%;box-shadow:var(--shadow-lg);position:relative;">
    <h3 style="font-size:1.05rem;font-weight:700;margin-bottom:4px;color:var(--text);">Seat Info</h3>
    <p style="font-size:.82rem;color:var(--text3);margin-bottom:18px;">
      Seat <span id="seatInfoSeatNo" style="font-weight:700;color:var(--primary);"></span>
      &nbsp;—&nbsp;
      <span id="seatInfoLabel" style="font-weight:700;color:var(--warning,#f59e0b);"></span>
    </p>
    <input type="hidden" id="seatInfoBookingId">
    <input type="hidden" id="seatInfoTripId">
    <div style="background:var(--bg3);border:1px solid var(--card-border);border-radius:10px;padding:14px 16px;margin-bottom:18px;">
      <div style="font-size:.68rem;color:var(--text3);text-transform:uppercase;letter-spacing:.8px;margin-bottom:4px;">Passenger</div>
      <div id="seatInfoPaxName" style="font-size:1rem;font-weight:700;color:var(--text);"></div>
    </div>
    <div style="display:flex;gap:10px;">
      <button type="button" onclick="closeSeatInfoModal()" class="btn btn-outline" style="flex:1;">Close</button>
      <button type="button" onclick="confirmCancel()" class="btn" style="flex:1;background:#ef4444;color:#fff;border:none;cursor:pointer;">Cancel Booking</button>
    </div>
  </div>
</div>

<!-- Add Passenger Modal -->
<div id="addPassengerModal" style="display:none !important;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:var(--card);border-radius:var(--radius);padding:28px;max-width:420px;width:90%;box-shadow:var(--shadow-lg);position:relative;">
    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:6px;color:var(--text);">Add Walk-in Passenger</h3>
    <p style="font-size:.82rem;color:var(--text3);margin-bottom:18px;">Seat: <span id="modalSeatNo" style="font-weight:700;color:var(--primary);"></span> | Fare: <span style="font-weight:700;color:var(--success);"><?= money($trip['fare']) ?></span></p>
    
    <form method="POST" action="<?= url('/driver/add-passenger') ?>">
      <input type="hidden" name="trip_id" value="<?= $trip_id ?>">
      <input type="hidden" name="seat_id" id="modalSeatId" value="">
      
      <div class="form-group">
        <label>Passenger Name *</label>
        <input type="text" name="passenger_name" placeholder="Full name" required>
      </div>
      <div class="form-group">
        <label>Contact Number</label>
        <input type="tel" name="passenger_contact" placeholder="09xxxxxxxxx">
      </div>
      <div class="form-group">
        <label>Email (optional)</label>
        <input type="email" name="passenger_email" placeholder="email@example.com">
      </div>
      <div class="form-group">
        <label>Boarding Point</label>
        <input type="text" name="boarding_point" placeholder="e.g., Terminal or Stop Name" value="<?= esc($route['origin']??'') ?>">
      </div>
      
      <div style="display:flex;gap:10px;margin-top:20px;">
        <button type="button" onclick="closeAddPassengerModal()" class="btn btn-outline" style="flex:1;">Cancel</button>
        <button type="submit" class="btn btn-primary" style="flex:1;">Add Passenger</button>
      </div>
    </form>
  </div>
</div>

<script>
function openAddPassengerModal(seatId, seatNo) {
    document.getElementById('modalSeatId').value = seatId;
    document.getElementById('modalSeatNo').textContent = seatNo;
    document.getElementById('addPassengerModal').style.display = 'flex';
    document.getElementById('seatInfoModal').style.display = 'none';
}
function closeAddPassengerModal() {
    document.getElementById('addPassengerModal').style.display = 'none';
}

// Show seat info (booked or taken) — with option to cancel
function showSeatInfo(bookingId, tripId, seatNo, paxName, seatLabel) {
    document.getElementById('addPassengerModal').style.display = 'none';
    document.getElementById('seatInfoSeatNo').textContent   = seatNo;
    document.getElementById('seatInfoPaxName').textContent  = paxName;
    document.getElementById('seatInfoLabel').textContent    = seatLabel;
    document.getElementById('seatInfoBookingId').value      = bookingId;
    document.getElementById('seatInfoTripId').value         = tripId;
    document.getElementById('seatInfoModal').style.display  = 'flex';
}
function closeSeatInfoModal() {
    document.getElementById('seatInfoModal').style.display = 'none';
}

// Cancel booking from seat info modal
function confirmCancel() {
    const bookingId = document.getElementById('seatInfoBookingId').value;
    const tripId    = document.getElementById('seatInfoTripId').value;
    if (!confirm('Cancel this booking? The seat will become available again.')) return;
    fetch('<?= url('/driver/cancel-booking') ?>/' + bookingId + '/' + tripId, {
        method: 'GET', credentials: 'same-origin'
    }).then(r => r.json()).then(data => {
        if (data.ok) { location.reload(); }
        else { alert(data.message || 'Error cancelling'); }
    }).catch(() => alert('Network error. Please try again.'));
}

// Close modals on outside click
document.addEventListener('DOMContentLoaded', function() {
    ['addPassengerModal','seatInfoModal'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', e => { if (e.target === el) el.style.display = 'none'; });
    });
});

// Auto-open receipt — triggered by session variable set after add-passenger
<?php if (!empty($_SESSION['new_booking_id'])): 
    $new_bid = (int)$_SESSION['new_booking_id'];
    unset($_SESSION['new_booking_id']); // consume it once
?>
<div id="receipt-banner" style="position:fixed;top:68px;left:50%;transform:translateX(-50%);background:linear-gradient(135deg,#0ea5e9,#6366f1);color:#fff;padding:14px 22px;border-radius:12px;z-index:9999;font-weight:700;font-size:.9rem;box-shadow:0 6px 24px rgba(0,0,0,.25);display:flex;gap:14px;align-items:center;white-space:nowrap;">
  ✅ Passenger added!
  <a href="<?= url('/driver/receipt/' . $new_bid) ?>" target="_blank"
     style="background:rgba(255,255,255,.25);color:#fff;text-decoration:none;padding:6px 16px;border-radius:8px;font-weight:700;border:1px solid rgba(255,255,255,.4);">
    🖨️ Open Receipt
  </a>
  <button onclick="document.getElementById('receipt-banner').remove()"
          style="background:rgba(255,255,255,.15);border:1px solid rgba(255,255,255,.3);color:#fff;border-radius:6px;padding:4px 10px;cursor:pointer;font-size:.85rem;">✕</button>
</div>
<script>
// Also try to auto-open in new tab
(function(){
  var url = '<?= url('/driver/receipt/' . $new_bid) ?>';
  var w = window.open(url, '_blank');
  // If popup blocked, banner above is already visible as fallback
})();
</script>
<?php endif; ?>
</script>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>