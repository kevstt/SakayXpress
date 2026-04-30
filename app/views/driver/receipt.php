<?php
require_once APP_ROOT . '/app/middleware/auth_driver.php';
auth_driver();

$booking_id = (int)segment(3);
$b = db()->table('booking')->where('booking_id', $booking_id)->get();
if (!$b) { flash('error','Booking not found.'); header('Location:'.url('/driver/dashboard')); exit; }

$trip      = db()->table('trip')->where('trip_id', $b['trip_id'])->get();
$route     = $trip ? db()->table('route')->where('route_id', $trip['route_id'])->get() : null;
$seat      = db()->table('seat')->where('seat_id', $b['seat_id'])->get();
$bus       = $trip ? db()->table('bus')->where('bus_id', $trip['bus_id'])->get() : null;
$driver    = $trip ? db()->table('driver')->where('driver_id', $trip['driver_id'])->get() : null;
$passenger = db()->table('passenger')->where('passenger_id', $b['passenger_id'])->get();
$payment   = db()->table('payment')->where('booking_id', $b['booking_id'])->get();
$ref       = 'TKT-' . str_pad($booking_id, 6, '0', STR_PAD_LEFT);
$issued_at = date('F d, Y h:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Receipt <?= esc($ref) ?> — SakayXpress</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
html,body{background:#f0f4f8;font-family:'Inter',sans-serif;font-size:13px;color:#0f172a;}

/* Toolbar */
.toolbar{padding:10px 20px;background:#0f172a;display:flex;justify-content:space-between;align-items:center;gap:12px;}
.toolbar a{text-decoration:none;font-size:.8rem;color:#94a3b8;border:1px solid #334155;padding:6px 14px;border-radius:6px;transition:all .2s;}
.toolbar a:hover{background:#1e293b;color:#e2e8f0;}
.toolbar .btn-print{background:linear-gradient(135deg,#0ea5e9,#6366f1);color:#fff;border:none;padding:7px 18px;border-radius:6px;font-size:.8rem;cursor:pointer;font-weight:700;letter-spacing:.3px;}
.toolbar .btn-print:hover{opacity:.9;}

/* Wrap - compact for single page print */
.wrap{max-width:420px;margin:20px auto 30px;}

/* Receipt card */
.receipt{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,.12);}

/* Header - compact */
.rh{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 50%,#0c4a6e 100%);padding:20px 22px 18px;color:#fff;position:relative;overflow:hidden;}
.rh::before{content:'';position:absolute;top:-30px;right:-30px;width:120px;height:120px;background:rgba(14,165,233,.12);border-radius:50%;}
.rh::after{content:'';position:absolute;bottom:-20px;left:-15px;width:90px;height:90px;background:rgba(99,102,241,.1);border-radius:50%;}
.rh-logo{display:flex;align-items:center;gap:8px;margin-bottom:12px;position:relative;z-index:1;}
.rh-logo svg{flex-shrink:0;width:26px;height:26px;}
.rh-logo-text{font-size:1.1rem;font-weight:900;letter-spacing:-.5px;}
.rh-logo-sub{font-size:.6rem;opacity:.6;letter-spacing:1px;text-transform:uppercase;}
.rh-ref{font-family:'DM Mono',monospace;font-size:.7rem;color:#7dd3fc;letter-spacing:1.5px;margin-bottom:4px;position:relative;z-index:1;}
.rh-title{font-size:1.3rem;font-weight:900;margin-bottom:2px;position:relative;z-index:1;}
.rh-sub{font-size:.75rem;color:#94a3b8;position:relative;z-index:1;}

/* Route banner */
.route-banner{background:#0ea5e9;padding:10px 22px;display:flex;align-items:center;justify-content:center;gap:10px;}
.route-city{font-size:.95rem;font-weight:800;color:#fff;}
.route-arrow{color:rgba(255,255,255,.7);font-size:1rem;}
.route-badge{background:rgba(255,255,255,.15);border-radius:16px;padding:2px 10px;font-size:.65rem;color:rgba(255,255,255,.9);font-weight:600;}

/* Ticket perf - compact */
.perf{display:flex;align-items:center;padding:0 10px;}
.perf-line{flex:1;border-top:2px dashed #e2e8f0;}
.perf-circle{width:18px;height:18px;background:#f0f4f8;border-radius:50%;flex-shrink:0;}

/* Body - compact */
.rb{padding:16px 22px;}

/* Info grid */
.info-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:12px;}
.info-box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;}
.info-box.full{grid-column:1/-1;}
.info-label{font-size:.6rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.8px;font-weight:600;margin-bottom:2px;}
.info-value{font-size:.85rem;font-weight:700;color:#0f172a;}
.info-value.big{font-size:1.1rem;color:#0ea5e9;}
.info-value.mono{font-family:'DM Mono',monospace;}

/* Divider */
.divider{border:none;border-top:1px solid #e2e8f0;margin:12px 0;}

/* Fare box */
.fare-box{background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:2px solid #86efac;border-radius:10px;padding:12px 16px;display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;}
.fare-label{font-size:.8rem;font-weight:700;color:#15803d;}
.fare-value{font-size:1.6rem;font-weight:900;color:#15803d;}
.fare-sub{font-size:.6rem;color:#4ade80;margin-top:2px;}

/* Paid stamp */
.paid-stamp{display:inline-flex;align-items:center;gap:4px;background:#dcfce7;color:#15803d;border:2px solid #86efac;border-radius:6px;padding:4px 10px;font-size:.7rem;font-weight:800;letter-spacing:.5px;}

/* Pending stamp */
.pending-stamp{display:inline-flex;align-items:center;gap:4px;background:#fef3c7;color:#b45309;border:2px solid #f59e0b;border-radius:6px;padding:4px 10px;font-size:.7rem;font-weight:800;letter-spacing:.5px;}

/* Passenger section */
.pax-card{background:#fafafa;border:1px solid #e2e8f0;border-radius:10px;padding:12px 16px;margin-bottom:10px;}
.pax-name{font-size:.95rem;font-weight:800;color:#0f172a;margin-bottom:3px;}
.pax-detail{font-size:.75rem;color:#64748b;}

/* Driver section */
.driver-card{background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:12px 16px;}
.driver-label{font-size:.6rem;color:#3b82f6;text-transform:uppercase;letter-spacing:.8px;font-weight:700;margin-bottom:3px;}
.driver-name{font-size:.9rem;font-weight:700;color:#1e40af;}
.driver-contact{font-size:.75rem;color:#3b82f6;margin-top:2px;}

/* Footer - compact */
.rf{background:#f8fafc;border-top:1px solid #e2e8f0;padding:12px 22px;text-align:center;}
.rf-thanks{font-size:.8rem;font-weight:700;color:#0f172a;margin-bottom:2px;}
.rf-issued{font-size:.65rem;color:#94a3b8;}
.rf-barcode{margin-top:6px;font-family:'DM Mono',monospace;font-size:.6rem;color:#cbd5e1;letter-spacing:2px;}

@media print{
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;}
  html,body{background:#fff!important;}
  .toolbar{display:none!important;}
  .wrap{margin:0!important;max-width:100%!important;padding:10px!important;}
  .receipt{box-shadow:none!important;border-radius:0!important;}
  .rh{padding:14px 16px!important;}
  .rb{padding:12px 16px!important;}
  .fare-box{padding:10px 12px!important;}
  .info-grid{gap:6px!important;margin-bottom:8px!important;}
  .info-box{padding:8px 10px!important;}
  .pax-card{padding:10px 12px!important;margin-bottom:8px!important;}
  .driver-card{padding:10px 12px!important;}
  .rf{padding:10px 16px!important;}
}
</style>
</head>
<body>

<div class="toolbar">
  <a href="javascript:history.back()">← Back</a>
  <button class="btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
</div>

<div class="wrap">
  <div class="receipt">

    <!-- Header -->
    <div class="rh">
      <div class="rh-logo">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="#0ea5e9" xmlns="http://www.w3.org/2000/svg">
          <path d="M4 16c0 .88.39 1.67 1 2.22V20a1 1 0 001 1h1a1 1 0 001-1v-1h8v1a1 1 0 001 1h1a1 1 0 001-1v-1.78A2.99 2.99 0 0020 16V6c0-3.5-3.58-4-8-4s-8 .5-8 4v10zm3.5 1a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm9 0a1.5 1.5 0 110-3 1.5 1.5 0 010 3zM6 6h12v5H6V6z"/>
        </svg>
        <div>
          <div class="rh-logo-text">SakayXpress</div>
          <div class="rh-logo-sub">Transport Services</div>
        </div>
      </div>
      <div class="rh-ref"><?= esc($ref) ?></div>
      <div class="rh-title">Passenger Ticket</div>
      <?php 
        $payStatus = $payment['status'] ?? 'pending';
        $isPaid = $payStatus === 'paid';
        $isOnline = in_array(strtolower($payment['payment_method'] ?? ''), ['gcash', 'maya', 'bdo', 'bpi', 'unionbank', 'metrobank', 'landbank', 'credit card', 'debit card', 'bank transfer']);
        
        if ($isPaid) {
            $paymentType = '✓ PAID';
        } elseif ($isOnline) {
            $paymentType = '⏳ PENDING - AWAITING CONFIRMATION';
        } else {
            $paymentType = '⏳ CASH - COLLECT ON BOARD';
        }
      ?>
      <div class="rh-sub"><?= esc($paymentType) ?></div>
    </div>

    <!-- Route Banner -->
    <div class="route-banner">
      <span class="route-city"><?= esc($route['origin'] ?? '?') ?></span>
      <span class="route-arrow">→</span>
      <span class="route-city"><?= esc($route['destination'] ?? '?') ?></span>
      <?php if($route['distance'] ?? 0): ?>
      <span class="route-badge"><?= number_format($route['distance'],1) ?> km</span>
      <?php endif; ?>
    </div>

    <!-- Perforation -->
    <div class="perf">
      <div class="perf-circle"></div>
      <div class="perf-line"></div>
      <div class="perf-circle"></div>
    </div>

    <!-- Body -->
    <div class="rb">

      <!-- Trip Info Grid -->
      <div class="info-grid">
        <div class="info-box">
          <div class="info-label">Date</div>
          <div class="info-value"><?= date('M d, Y', strtotime($trip['departure_date'] ?? 'now')) ?></div>
        </div>
        <div class="info-box">
          <div class="info-label">Departure</div>
          <div class="info-value"><?= date('h:i A', strtotime($trip['departure_time'] ?? '00:00')) ?></div>
        </div>
        <div class="info-box">
          <div class="info-label">Seat No.</div>
          <div class="info-value big"><?= str_pad($seat['seat_no'] ?? '?', 2, '0', STR_PAD_LEFT) ?></div>
        </div>
        <div class="info-box">
          <div class="info-label">Bus</div>
          <div class="info-value"><?= esc($bus['bus_no'] ?? 'N/A') ?></div>
          <div style="font-size:.72rem;color:#94a3b8;margin-top:2px;"><?= esc($bus['plate_no'] ?? '') ?></div>
        </div>
        <?php if($b['boarding_point'] ?? ''): ?>
        <div class="info-box full">
          <div class="info-label">Boarding Point</div>
          <div class="info-value"><?= esc($b['boarding_point']) ?></div>
        </div>
        <?php endif; ?>
        <?php if($route['est_time'] ?? 0): ?>
        <div class="info-box">
          <div class="info-label">Est. Travel Time</div>
          <div class="info-value"><?= $route['est_time'] ?> min</div>
        </div>
        <?php endif; ?>
        <div class="info-box">
          <div class="info-label">Payment Method</div>
          <div class="info-value"><?= esc(ucfirst($payment['payment_method'] ?? 'Cash')) ?></div>
        </div>
        <div class="info-box">
          <div class="info-label">Payment Status</div>
          <?php 
            $isPaid = ($payment['status'] ?? 'pending') === 'paid';
            $isOnline = in_array(strtolower($payment['payment_method'] ?? ''), ['gcash', 'maya', 'credit card', 'debit card', 'bank transfer']);
          ?>
          <?php if($isPaid || $isOnline): ?>
          <div class="info-value" style="color:#15803d;">✓ PAID</div>
          <?php else: ?>
          <div class="info-value" style="color:#b45309;">⏳ PENDING</div>
          <?php endif; ?>
        </div>
      </div>

      <hr class="divider">

      <!-- Passenger -->
      <div style="font-size:.6rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.8px;font-weight:600;margin-bottom:6px;">Passenger</div>
      <div class="pax-card">
        <div class="pax-name"><?= esc($passenger['full_name'] ?? 'N/A') ?></div>
        <?php if($passenger['contact_no'] ?? ''): ?>
        <div class="pax-detail">📞 <?= esc($passenger['contact_no']) ?></div>
        <?php endif; ?>
        <?php if($passenger['email'] ?? ''): ?>
        <div class="pax-detail" style="margin-top:2px;">✉️ <?= esc($passenger['email']) ?></div>
        <?php endif; ?>
      </div>

      <!-- Fare -->
      <div class="fare-box">
        <div>
          <div class="fare-label">Total Fare</div>
          <?php if($isPaid || $isOnline): ?>
          <div class="fare-sub">ONLINE PAYMENT — PAID</div>
          <?php else: ?>
          <div class="fare-sub" style="color:#b45309;">CASH — COLLECT ON BOARD</div>
          <?php endif; ?>
        </div>
        <div style="text-align:right;">
          <div class="fare-value"><?= money($b['total_amount']) ?></div>
          <div style="margin-top:4px;">
            <?php if($isPaid || $isOnline): ?>
            <span class="paid-stamp">✓ PAID</span>
            <?php else: ?>
            <span class="pending-stamp">⏳ PENDING</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Driver -->
      <div class="driver-card">
        <div class="driver-label">🚌 Driver</div>
        <div class="driver-name"><?= esc($driver['full_name'] ?? 'N/A') ?></div>
        <?php if($driver['contact_no'] ?? ''): ?>
        <div class="driver-contact">📞 <?= esc($driver['contact_no']) ?></div>
        <?php endif; ?>
      </div>

    </div><!-- /rb -->

    <!-- Footer -->
    <div class="rf">
      <?php if($isPaid || $isOnline): ?>
      <div class="rf-thanks">Thank you for riding with SakayXpress! 🚌</div>
      <?php else: ?>
      <div class="rf-thanks" style="color:#b45309;">⚠️ Collect ₱<?= number_format($b['total_amount'],2) ?> from passenger</div>
      <?php endif; ?>
      <div class="rf-issued">Issued: <?= $issued_at ?></div>
      <div class="rf-barcode"><?= esc($ref) ?> · <?= esc($bus['plate_no'] ?? '') ?> · SEAT <?= str_pad($seat['seat_no'] ?? '?', 2, '0', STR_PAD_LEFT) ?></div>
    </div>

  </div><!-- /receipt -->
</div><!-- /wrap -->
</body>
</html>