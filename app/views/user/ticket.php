<?php
require_once APP_ROOT . '/app/middleware/auth_passenger.php';
auth_passenger();
$booking_id = (int)segment(2);
$b = db()->table('booking')->where('booking_id',$booking_id)->where('passenger_id',$_SESSION['passenger']['passenger_id'])->get();
if (!$b) { flash('error','Ticket not found.'); header('Location:'.url('/profile')); exit; }
$passenger = db()->table('passenger')->where('passenger_id',$b['passenger_id'])->get();
$trip      = db()->table('trip')->where('trip_id',$b['trip_id'])->get();
$route     = $trip ? db()->table('route')->where('route_id',$trip['route_id'])->get() : null;
$seat      = db()->table('seat')->where('seat_id',$b['seat_id'])->get();
$bus       = $trip ? db()->table('bus')->where('bus_id',$trip['bus_id'])->get() : null;
$driver    = $trip ? db()->table('driver')->where('driver_id',$trip['driver_id'])->get() : null;
$payment   = db()->table('payment')->where('booking_id',$b['booking_id'])->get();
$ref       = ticket_ref($b['booking_id']);
$ps        = $b['payment_status'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ticket <?= esc($ref) ?> — SakayXpress</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
html,body{background:#f1f5f9;font-family:'Inter',sans-serif;font-size:14px;color:#0f172a;}
.no-print{padding:14px 28px;background:#1e293b;display:flex;justify-content:space-between;align-items:center;}
.no-print a{text-decoration:none;font-size:.82rem;color:#94a3b8;border:1px solid #475569;padding:6px 14px;border-radius:7px;}
.no-print button{background:#0ea5e9;color:#fff;border:none;padding:8px 20px;border-radius:7px;font-size:.82rem;cursor:pointer;font-weight:600;}
.wrap{max-width:680px;margin:32px auto 48px;}

/* Ticket shape */
.ticket{background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,.12);position:relative;}
.ticket-top{background:linear-gradient(135deg,#0ea5e9,#7c3aed);padding:30px 32px;color:#fff;}
.ticket-ref{font-family:monospace;font-size:.75rem;opacity:.75;margin-bottom:8px;}
.ticket-route{font-size:1.6rem;font-weight:800;margin-bottom:6px;}
.ticket-date{font-size:.9rem;opacity:.85;}
/* Dotted separator */
.ticket-sep{display:flex;align-items:center;padding:0 24px;}
.ticket-sep-line{flex:1;border-top:2px dashed #e2e8f0;}
.ticket-sep-dot{width:36px;height:36px;border-radius:50%;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;margin:0 8px;}
.ticket-bottom{padding:24px 32px;}
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;}
.info-item{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;}
.info-label{font-size:.65rem;text-transform:uppercase;letter-spacing:.07em;color:#94a3b8;margin-bottom:4px;}
.info-value{font-size:.9rem;font-weight:700;color:#0f172a;}
.seat-big{background:linear-gradient(135deg,#0ea5e9,#7c3aed);color:#fff;border-radius:12px;padding:16px 20px;text-align:center;}
.seat-label{font-size:.7rem;text-transform:uppercase;opacity:.8;margin-bottom:4px;}
.seat-no{font-size:2.2rem;font-weight:800;}
.status-row{display:flex;justify-content:space-between;align-items:center;padding:14px 18px;background:#f8fafc;border-top:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;margin-bottom:20px;}
.s-pill{display:inline-block;padding:4px 14px;border-radius:20px;font-size:.74rem;font-weight:700;}
.s-paid{background:#dcfce7;color:#166534;}
.s-unpaid{background:#fef9c3;color:#92400e;}
.s-pending{background:#fef9c3;color:#92400e;}
.s-cancelled{background:#fee2e2;color:#991b1b;}
.driver-row{display:flex;align-items:center;gap:12px;padding:14px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;margin-bottom:18px;}
.driver-avatar{width:42px;height:42px;background:linear-gradient(135deg,#0ea5e9,#7c3aed);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.1rem;font-weight:700;flex-shrink:0;}
.total-row{display:flex;justify-content:space-between;align-items:center;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px 18px;}
.total-label{font-size:.95rem;font-weight:700;color:#166534;}
.total-value{font-size:1.5rem;font-weight:800;color:#15803d;}
.footer-note{padding:16px 32px;border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;background:#f8fafc;font-size:.72rem;color:#94a3b8;}
@media print{
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;}
  html,body{background:#fff!important;}
  .no-print{display:none!important;}
  .wrap{margin:0!important;}
  .ticket{box-shadow:none!important;border-radius:0!important;}
}
</style>
</head>
<body>
<div class="no-print">
  <a href="javascript:history.back()">← Back to Profile</a>
  <button onclick="window.print()">🖨️ Print Ticket / Save PDF</button>
</div>

<div class="wrap">
  <div class="ticket">
    <!-- Top: Route & date -->
    <div class="ticket-top">
      <div class="ticket-ref"><?= esc($ref) ?></div>
      <div class="ticket-route">
        <?= esc($route['origin']??'?') ?> → <?= esc($route['destination']??'?') ?>
      </div>
      <div class="ticket-date">
        📅 <?= $trip ? date('l, F d Y', strtotime($trip['departure_date'])) : 'N/A' ?>
        &nbsp;&nbsp; 🕐 <?= $trip ? date('h:i A', strtotime($trip['departure_time'])) : 'N/A' ?>
      </div>
    </div>

    <!-- Separator -->
    <div class="ticket-sep" style="padding:12px 24px;">
      <div class="ticket-sep-line"></div>
      <div class="ticket-sep-dot">🎟️</div>
      <div class="ticket-sep-line"></div>
    </div>

    <!-- Bottom: Details -->
    <div class="ticket-bottom">
      <!-- Status -->
      <div class="status-row">
        <div>
          <div style="font-size:.7rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:3px;">Payment Status</div>
          <span class="s-pill s-<?= $ps ?>"><?= ucfirst($ps) ?></span>
        </div>
        <div style="text-align:right;">
          <div style="font-size:.7rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em;margin-bottom:3px;">Payment Method</div>
          <div style="font-size:.88rem;font-weight:700;"><?= esc($payment['payment_method']??'N/A') ?></div>
        </div>
      </div>

      <!-- Info Grid -->
      <div class="info-grid">
        <div class="info-item">
          <div class="info-label">Passenger</div>
          <div class="info-value"><?= esc($passenger['full_name']??'N/A') ?></div>
        </div>
        <div class="seat-big">
          <div class="seat-label">Your Seat</div>
          <div class="seat-no"><?= pad_id($seat['seat_no']??'?',2) ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Bus No.</div>
          <div class="info-value"><?= esc($bus['bus_no']??'N/A') ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Plate No.</div>
          <div class="info-value"><?= esc($bus['plate_no']??'N/A') ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Contact</div>
          <div class="info-value"><?= esc($passenger['contact_no']??'N/A') ?></div>
        </div>
        <div class="info-item">
          <div class="info-label">Distance</div>
          <div class="info-value"><?= number_format($route['distance']??0,1) ?> km</div>
        </div>
      </div>

      <!-- Driver -->
      <div class="driver-row">
        <div class="driver-avatar"><?= strtoupper(substr($driver['full_name']??'D',0,1)) ?></div>
        <div>
          <div style="font-size:.7rem;color:#0ea5e9;text-transform:uppercase;letter-spacing:.07em;margin-bottom:2px;">Your Driver</div>
          <div style="font-weight:700;color:#0f172a;"><?= esc($driver['full_name']??'N/A') ?></div>
          <div style="font-size:.78rem;color:#64748b;">
            License: <?= esc($driver['license_no']??'N/A') ?>
            <?php if($driver['contact_no']??''): ?>&nbsp;· 📞 <?= esc($driver['contact_no']) ?><?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Total -->
      <div class="total-row">
        <span class="total-label">Total Fare <?= $ps==='unpaid'?'(Unpaid)':'' ?></span>
        <span class="total-value"><?= money($b['total_amount']) ?></span>
      </div>
    </div>

    <div class="footer-note">
      <span>Thank you for choosing SakayXpress. Present this ticket to the driver.</span>
      <span style="font-family:monospace;"><?= esc($ref) ?></span>
    </div>
  </div>
</div>
</body></html>
