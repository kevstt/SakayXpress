<?php
// $pb must be set before including this file
$ps = $pb['payment_status'];

// Determine display status on receipt:
// If paid but trip is still in progress, show 'In Progress' instead of just 'Paid'
$trip_status   = $pb['trip']['status'] ?? '';
$booking_label = ucfirst(str_replace('_',' ',$ps));
$booking_class = $ps;

if ($ps === 'paid') {
    if ($trip_status === 'ontrip') {
        $booking_label = 'In Progress';
        $booking_class = 'pending'; // yellow pill
    } elseif ($trip_status === 'completed') {
        $booking_label = 'Completed';
        $booking_class = 'paid';
    } else {
        $booking_label = 'Confirmed';
        $booking_class = 'paid';
    }
} elseif ($ps === 'pending_confirmation') {
    $booking_label = 'Pending Confirmation';
    $booking_class = 'pending';
} elseif ($ps === 'unpaid') {
    $booking_label = 'Unpaid';
    $booking_class = 'unpaid';
} elseif ($ps === 'cancelled') {
    $booking_label = 'Cancelled';
    $booking_class = 'cancelled';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt #<?= pad_id($pb['booking_id']) ?> — SakayXpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
html,body{background:#f1f5f9;font-family:'Inter',sans-serif;font-size:14px;color:#0f172a;}
.no-print{padding:14px 28px;background:#1e293b;border-bottom:1px solid #334155;display:flex;justify-content:space-between;align-items:center;}
.no-print a{text-decoration:none;font-size:.82rem;color:#94a3b8;border:1px solid #475569;padding:6px 14px;border-radius:7px;}
.no-print button{background:#0ea5e9;color:#fff;border:none;padding:8px 20px;border-radius:7px;font-size:.82rem;cursor:pointer;font-weight:600;}
.wrap{max-width:700px;margin:32px auto 48px;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,.12);}
.ticket-head{background:linear-gradient(135deg,#0ea5e9,#7c3aed);padding:28px 32px 22px;color:#fff;}
.ticket-head-top{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:20px;}
.company-name{font-size:1.3rem;font-weight:800;}
.company-sub{font-size:.72rem;opacity:.8;margin-top:2px;}
.receipt-num{text-align:right;}
.receipt-label{font-size:.68rem;opacity:.7;text-transform:uppercase;letter-spacing:.1em;}
.receipt-id{font-size:1.8rem;font-weight:800;margin-top:2px;}
.meta-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;border-top:1px solid rgba(255,255,255,.2);padding-top:16px;}
.meta-label{font-size:.68rem;opacity:.7;text-transform:uppercase;letter-spacing:.07em;margin-bottom:3px;}
.meta-val{font-size:.88rem;font-weight:700;}
.body{padding:28px 32px;}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:22px;}
.sec-label{font-size:.68rem;text-transform:uppercase;letter-spacing:.08em;color:#64748b;font-weight:700;margin-bottom:8px;}
.info-box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px;}
.info-row{display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid #f1f5f9;}
.info-row:last-child{border-bottom:none;}
.info-k{font-size:.78rem;color:#64748b;}
.info-v{font-size:.78rem;font-weight:700;color:#0f172a;text-align:right;max-width:55%;}
table.items{width:100%;border-collapse:collapse;font-size:.8rem;margin-bottom:20px;}
table.items th{text-transform:uppercase;letter-spacing:.06em;color:#64748b;font-weight:700;padding:8px;border-bottom:2px solid #e2e8f0;text-align:left;font-size:.68rem;}
table.items th:last-child{text-align:right;}
table.items td{padding:11px 8px;border-bottom:1px solid #f1f5f9;color:#0f172a;vertical-align:top;}
table.items td:last-child{text-align:right;font-weight:700;}
.seat-tag{background:#dbeafe;color:#1d4ed8;padding:3px 9px;border-radius:6px;font-size:.72rem;font-weight:700;}
.totals{border-top:2px solid #e2e8f0;padding-top:16px;}
.tot-row{display:flex;justify-content:space-between;padding:4px 0;font-size:.85rem;}
.tot-label{color:#64748b;}
.grand{display:flex;justify-content:space-between;align-items:center;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px 18px;margin-top:12px;}
.grand.unpaid{background:#fffbeb;border-color:#fde68a;}
.grand.cancelled{background:#fef2f2;border-color:#fecaca;}
.grand-label{font-size:.95rem;font-weight:700;color:#166534;}
.grand.unpaid .grand-label,.grand.unpaid .grand-val{color:#92400e;}
.grand.cancelled .grand-label,.grand.cancelled .grand-val{color:#991b1b;}
.grand-val{font-size:1.5rem;font-weight:800;color:#15803d;}
.s-pill{display:inline-block;padding:3px 12px;border-radius:20px;font-size:.74rem;font-weight:700;}
.s-paid{background:#dcfce7;color:#166534;}
.s-unpaid{background:#fef9c3;color:#92400e;}
.s-pending{background:#fef9c3;color:#92400e;}
.s-cancelled{background:#fee2e2;color:#991b1b;}
.s-pending_confirmation{background:#fef9c3;color:#92400e;}
.s-in_progress{background:#ede9fe;color:#6d28d9;}
.grand.in_progress{background:#ede9fe;border-color:#c4b5fd;}
.grand.in_progress .grand-label,.grand.in_progress .grand-val{color:#6d28d9;}
.foot{padding:16px 32px;border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;background:#f8fafc;}
.foot-note{font-size:.72rem;color:#94a3b8;}
.foot-ref{font-family:monospace;font-size:.72rem;color:#94a3b8;}
@media print{
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;}
  html,body{background:#fff!important;}
  .no-print{display:none!important;}
  .wrap{margin:0!important;box-shadow:none!important;border-radius:0!important;max-width:100%!important;}
}
</style>
</head>
<body>
<div class="no-print">
  <a href="javascript:history.back()">← Back</a>
  <button onclick="window.print()">🖨️ Print / Save PDF</button>
</div>
<div class="wrap">
  <div class="ticket-head">
    <div class="ticket-head-top">
      <div>
        <div class="company-name">SakayXpress</div>
        <div class="company-sub">Official Booking Receipt</div>
      </div>
      <div class="receipt-num">
        <div class="receipt-label">Receipt</div>
        <div class="receipt-id">#<?= pad_id($pb['booking_id']) ?></div>
      </div>
    </div>
    <div class="meta-row">
      <div><div class="meta-label">Date Issued</div><div class="meta-val"><?= date('F d, Y') ?></div></div>
      <div><div class="meta-label">Payment Method</div><div class="meta-val"><?= esc($pb['payment']['payment_method']??'N/A') ?></div></div>
      <div><div class="meta-label">Status</div><div class="meta-val"><span class="s-pill s-<?= $booking_class ?>"><?= esc($booking_label) ?></span></div></div>
    </div>
  </div>

  <div class="body">
    <div class="two-col">
      <div>
        <div class="sec-label">Passenger Information</div>
        <div class="info-box">
          <div class="info-row"><span class="info-k">Full Name</span><span class="info-v"><?= esc($pb['passenger']['full_name']??'N/A') ?></span></div>
          <div class="info-row"><span class="info-k">Email</span><span class="info-v"><?= esc($pb['passenger']['email']??'N/A') ?></span></div>
          <div class="info-row"><span class="info-k">Contact</span><span class="info-v"><?= esc($pb['passenger']['contact_no']??'N/A') ?></span></div>
          <div class="info-row"><span class="info-k">Address</span><span class="info-v"><?= esc($pb['passenger']['address']??'N/A') ?></span></div>
        </div>
      </div>
      <div>
        <div class="sec-label">Trip Information</div>
        <div class="info-box">
          <?php $bus = $pb['trip'] ? db()->table('bus')->where('bus_id',$pb['trip']['bus_id'])->get() : null;
                $drv = $pb['trip'] ? db()->table('driver')->where('driver_id',$pb['trip']['driver_id'])->get() : null; ?>
          <div class="info-row"><span class="info-k">Bus No.</span><span class="info-v"><?= esc($bus['bus_no']??'N/A') ?></span></div>
          <div class="info-row"><span class="info-k">Plate No.</span><span class="info-v"><?= esc($bus['plate_no']??'N/A') ?></span></div>
          <div class="info-row"><span class="info-k">Driver</span><span class="info-v"><?= esc($drv['full_name']??'N/A') ?></span></div>
          <div class="info-row"><span class="info-k">Departure Date</span><span class="info-v"><?= $pb['trip'] ? date('M d, Y',strtotime($pb['trip']['departure_date'])) : 'N/A' ?></span></div>
          <div class="info-row"><span class="info-k">Departure Time</span><span class="info-v"><?= $pb['trip'] ? date('h:i A',strtotime($pb['trip']['departure_time'])) : 'N/A' ?></span></div>
        </div>
      </div>
    </div>

    <div class="sec-label">Booking Details</div>
    <table class="items">
      <thead><tr><th>Booking #</th><th>Route</th><th>Seat</th><th>Travel Date</th><th>Booked At</th><th>Fare</th></tr></thead>
      <tbody>
        <tr>
          <td style="color:#64748b;font-weight:700;">#<?= pad_id($pb['booking_id']) ?></td>
          <td><?= $pb['route'] ? esc($pb['route']['origin']).' → '.esc($pb['route']['destination']) : 'N/A' ?></td>
          <td><span class="seat-tag">Seat <?= pad_id($pb['seat']['seat_no']??'?',2) ?></span></td>
          <td><?= $pb['trip'] ? date('M d, Y',strtotime($pb['trip']['departure_date'])) : 'N/A' ?></td>
          <td style="color:#64748b;"><?= date('M d Y · H:i',strtotime($pb['booking_date'])) ?></td>
          <td><?= money($pb['total_amount']) ?></td>
        </tr>
      </tbody>
    </table>

    <div class="totals">
      <div class="tot-row"><span class="tot-label">Subtotal</span><span><?= money($pb['total_amount']) ?></span></div>
      <div class="tot-row"><span class="tot-label">Booking Fee</span><span>₱0.00</span></div>
      <div class="tot-row"><span class="tot-label">Discount</span><span>— ₱0.00</span></div>
      <?php $gc = in_array($ps,['unpaid','pending','pending_confirmation']) ? ' unpaid' : ($ps==='cancelled' ? ' cancelled' : ''); ?>
      <div class="grand<?= $gc ?>">
        <span class="grand-label">Total Amount — <?= esc($booking_label) ?></span>
        <span class="grand-val"><?= money($pb['total_amount']) ?></span>
      </div>
    </div>
  </div>

  <div class="foot">
    <div class="foot-note">Thank you for choosing SakayXpress. Keep this receipt for your records.</div>
    <div class="foot-ref">REF: SX-<?= date('Y') ?>-<?= pad_id($pb['booking_id'],6) ?></div>
  </div>
</div>
</body></html>