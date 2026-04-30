<?php
$bookings_raw = db()->table('booking')->get_all() ?: [];
foreach ($bookings_raw as &$b) {
    $b['passenger'] = db()->table('passenger')->where('passenger_id',$b['passenger_id'])->get();
    $b['trip']      = db()->table('trip')->where('trip_id',$b['trip_id'])->get();
    $b['route']     = $b['trip'] ? db()->table('route')->where('route_id',$b['trip']['route_id'])->get() : null;
    $b['seat']      = db()->table('seat')->where('seat_id',$b['seat_id'])->get();
    $b['payment']   = db()->table('payment')->where('booking_id',$b['booking_id'])->get();
} unset($b);
$bookings_raw = array_reverse($bookings_raw);

// Single receipt print
if (isset($_GET['print'])) {
    $pid = (int)$_GET['print'];
    $pb  = null;
    foreach ($bookings_raw as $bk) { if ($bk['booking_id'] === $pid) { $pb = $bk; break; } }
    if ($pb) { require APP_ROOT . '/app/admin/partials/receipt-print.php'; exit; }
}

// Print report for entire period — opens as standalone page
if (isset($_GET['printreport'])) {
    $period   = $_GET['period'] ?? 'all';
    $now      = time();
    $filtered = array_filter($bookings_raw, function($b) use ($period, $now) {
        if ($period === 'all')   return true;
        $t = strtotime($b['booking_date']);
        if ($period === 'today') return date('Y-m-d',$t) === date('Y-m-d');
        if ($period === 'week')  return $t >= strtotime('monday this week') && $t <= $now;
        if ($period === 'month') return date('Y-m',$t) === date('Y-m');
        if ($period === 'year')  return date('Y',$t) === date('Y');
        return true;
    });
    $filtered  = array_values($filtered);
    $total_rev = array_sum(array_column(array_filter($filtered, fn($b) => ($b['payment']['status'] ?? '') === 'paid'), 'total_amount'));
    $paid_bk   = array_values(array_filter($filtered, fn($b) => ($b['payment']['status'] ?? '') === 'paid'));
    $pend_bk   = array_values(array_filter($filtered, fn($b) => in_array($b['payment']['status'] ?? '', ['pending','pending_confirmation'])));
    $canc_bk   = array_values(array_filter($filtered, fn($b) => ($b['payment']['status'] ?? '') === 'cancelled'));
    $cash_bk   = array_values(array_filter($filtered, fn($b) => strtolower($b['payment']['payment_method'] ?? '') === 'cash'));
    $online_bk = array_values(array_filter($filtered, fn($b) => strtolower($b['payment']['payment_method'] ?? '') !== 'cash'));
    $avg_fare  = count($paid_bk) ? array_sum(array_column($paid_bk,'total_amount'))/count($paid_bk) : 0;
    $period_label = ['all'=>'All Time','today'=>'Today','week'=>'This Week','month'=>'This Month','year'=>'This Year'][$period] ?? 'All Time';

    header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>SakayXpress &mdash; History Report (<?= esc($period_label) ?>)</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',sans-serif;font-size:13px;color:#0f172a;background:#fff;}
.pr-head{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 100%);color:#fff;padding:24px 32px 20px;}
.pr-title{font-size:1.4rem;font-weight:900;margin-bottom:3px;letter-spacing:-.3px;}
.pr-sub{font-size:.75rem;color:#94a3b8;margin-bottom:6px;}
.pr-meta{font-size:.72rem;color:#7dd3fc;letter-spacing:.3px;}
.pr-summary{display:grid;grid-template-columns:repeat(4,1fr);border-bottom:2px solid #e2e8f0;}
.pr-stat{padding:14px 18px;border-right:1px solid #e2e8f0;}
.pr-stat:last-child{border-right:none;}
.pr-stat-label{font-size:.6rem;text-transform:uppercase;letter-spacing:.8px;color:#64748b;font-weight:700;margin-bottom:4px;}
.pr-stat-val{font-size:1.2rem;font-weight:900;color:#0f172a;}
.c-green{color:#15803d!important;} .c-orange{color:#b45309!important;} .c-red{color:#991b1b!important;} .c-blue{color:#1d4ed8!important;}
table{width:100%;border-collapse:collapse;font-size:10.5px;}
thead th{background:#f1f5f9;text-transform:uppercase;letter-spacing:.5px;font-size:9px;color:#64748b;font-weight:700;padding:9px 10px;border-bottom:2px solid #e2e8f0;text-align:left;}
tbody td{padding:8px 10px;border-bottom:1px solid #f1f5f9;vertical-align:top;}
tbody tr:last-child td{border-bottom:none;}
tbody tr:nth-child(even){background:#fafafa;}
.badge{display:inline-block;padding:2px 9px;border-radius:20px;font-size:9px;font-weight:700;}
.b-paid{background:#dcfce7;color:#166534;}
.b-pending,.b-pending_confirmation{background:#fef9c3;color:#92400e;}
.b-cancelled{background:#fee2e2;color:#991b1b;}
.b-unpaid{background:#fef3c7;color:#b45309;}
.totals-row{display:flex;justify-content:space-between;align-items:center;padding:14px 32px;background:#f0fdf4;border-top:2px solid #bbf7d0;font-weight:900;font-size:1rem;color:#15803d;}
.foot{padding:12px 32px;display:flex;justify-content:space-between;align-items:center;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:10px;color:#94a3b8;}
@media print{
  *{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;}
  thead{display:table-header-group;}
  tr{page-break-inside:avoid;}
}
</style>
</head>
<body>

<div class="pr-head">
  <div class="pr-title">SakayXpress &mdash; Booking History Report</div>
  <div class="pr-sub">Official transaction record &middot; Control Center</div>
  <div class="pr-meta">Period: <?= esc($period_label) ?> &nbsp;&middot;&nbsp; Printed: <?= date('F d, Y h:i A') ?> &nbsp;&middot;&nbsp; Records: <?= count($filtered) ?></div>
</div>

<div class="pr-summary">
  <div class="pr-stat"><div class="pr-stat-label">Total Bookings</div><div class="pr-stat-val c-blue"><?= count($filtered) ?></div></div>
  <div class="pr-stat"><div class="pr-stat-label">Paid</div><div class="pr-stat-val c-green"><?= count($paid_bk) ?></div></div>
  <div class="pr-stat"><div class="pr-stat-label">Pending</div><div class="pr-stat-val c-orange"><?= count($pend_bk) ?></div></div>
  <div class="pr-stat"><div class="pr-stat-label">Cancelled</div><div class="pr-stat-val c-red"><?= count($canc_bk) ?></div></div>
  <div class="pr-stat"><div class="pr-stat-label">Cash Payments</div><div class="pr-stat-val"><?= count($cash_bk) ?></div></div>
  <div class="pr-stat"><div class="pr-stat-label">Online Payments</div><div class="pr-stat-val"><?= count($online_bk) ?></div></div>
  <div class="pr-stat"><div class="pr-stat-label">Total Revenue</div><div class="pr-stat-val c-green"><?= money($total_rev) ?></div></div>
  <div class="pr-stat"><div class="pr-stat-label">Avg Fare (Paid)</div><div class="pr-stat-val"><?= money($avg_fare) ?></div></div>
</div>

<table>
  <thead>
    <tr>
      <th>Booking #</th><th>Passenger</th><th>Route</th><th>Seat</th>
      <th>Travel Date</th><th>Fare</th><th>Status</th><th>Method</th><th>Booked At</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($filtered as $b):
    $ps  = $b['payment']['status'] ?? $b['payment_status'] ?? 'pending';
    $psk = strtolower($ps);
  ?>
  <tr>
    <td style="font-weight:700;color:#475569;">#<?= pad_id($b['booking_id']) ?></td>
    <td>
      <div style="font-weight:700;color:#0f172a;"><?= esc($b['passenger']['full_name']??'N/A') ?></div>
      <div style="color:#94a3b8;font-size:9px;"><?= esc($b['passenger']['email']??'') ?></div>
    </td>
    <td style="font-size:10px;"><?= $b['route'] ? esc($b['route']['origin']).' &rarr; '.esc($b['route']['destination']) : 'N/A' ?></td>
    <td style="font-weight:700;color:#1d4ed8;">Seat <?= pad_id($b['seat']['seat_no']??'?',2) ?></td>
    <td><?= $b['trip'] ? date('M d, Y', strtotime($b['trip']['departure_date'])) : 'N/A' ?></td>
    <td style="font-weight:800;color:#15803d;"><?= money($b['total_amount']) ?></td>
    <td><span class="badge b-<?= esc($psk) ?>"><?= esc(ucfirst(str_replace('_',' ',$ps))) ?></span></td>
    <td><?= esc($b['payment']['payment_method']??'N/A') ?></td>
    <td style="color:#94a3b8;font-size:9.5px;"><?= date('M d, Y H:i', strtotime($b['booking_date'])) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<div class="totals-row">
  <span>Total Revenue Collected &mdash; <?= esc($period_label) ?></span>
  <span><?= money($total_rev) ?></span>
</div>
<div class="foot">
  <span>SakayXpress Control Center</span>
  <span>Generated: <?= date('F d, Y h:i A') ?></span>
</div>

<script>window.onload = function(){ window.print(); }</script>
</body>
</html>
<?php
    exit;
}

require_once APP_ROOT . '/app/admin/partials/sidebar.php';

$period   = $_GET['period'] ?? 'all';
$now      = time();
$filtered = array_filter($bookings_raw, function($b) use ($period, $now) {
    if ($period === 'all')   return true;
    $t = strtotime($b['booking_date']);
    if ($period === 'today') return date('Y-m-d',$t) === date('Y-m-d');
    if ($period === 'week')  return $t >= strtotime('monday this week') && $t <= $now;
    if ($period === 'month') return date('Y-m',$t) === date('Y-m');
    if ($period === 'year')  return date('Y',$t) === date('Y');
    return true;
});
$filtered  = array_values($filtered);
$total_rev = array_sum(array_column(array_filter($filtered, fn($b) => ($b['payment']['status'] ?? $b['payment_status'] ?? '') === 'paid'), 'total_amount'));
?>

<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div class="page-header">
  <div class="page-title">Full History</div>
  <div class="page-sub">Complete log of all booking transactions — filter and print</div>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
  <div class="filter-tabs">
    <?php foreach(['all'=>'All Time','today'=>'Today','week'=>'This Week','month'=>'This Month','year'=>'This Year'] as $k=>$l): ?>
    <a href="?period=<?= $k ?>" class="filter-tab <?= $period===$k?'active':'' ?>"><?= esc($l) ?></a>
    <?php endforeach; ?>
  </div>
  <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <div style="background:rgba(34,197,94,.08);border:1px solid rgba(34,197,94,.2);padding:8px 16px;border-radius:var(--radius-sm);font-size:.88rem;">
      Revenue: <strong class="text-success"><?= money($total_rev) ?></strong>
      &nbsp;|&nbsp; Records: <strong style="color:var(--primary);"><?= count($filtered) ?></strong>
    </div>
    <a href="?printreport=1&period=<?= $period ?>" target="_blank" class="btn btn-outline btn-sm">🖨️ Print Report</a>
  </div>
</div>

<div class="card overflow-x" id="history-table">
  <table>
    <thead><tr>
      <th>Booking #</th><th>Passenger</th><th>Route</th><th>Seat</th>
      <th>Travel Date</th><th>Fare</th><th>Payment</th><th>Method</th><th>Booked At</th><th>Receipt</th>
    </tr></thead>
    <tbody>
    <?php if (empty($filtered)): ?>
      <tr><td colspan="10" style="text-align:center;padding:40px;color:var(--text3);">No records found.</td></tr>
    <?php else: foreach ($filtered as $b): ?>
    <tr>
      <td class="font-bold text-muted">#<?= pad_id($b['booking_id']) ?></td>
      <td>
        <div class="font-bold" style="color:var(--text);"><?= esc($b['passenger']['full_name']??'N/A') ?></div>
        <div class="text-xs text-muted"><?= esc($b['passenger']['email']??'') ?></div>
      </td>
      <td><?= $b['route'] ? esc($b['route']['origin']).' → '.esc($b['route']['destination']) : 'N/A' ?></td>
      <td><span style="background:rgba(14,165,233,.1);color:var(--primary);padding:2px 8px;border-radius:var(--radius-sm);font-size:.78rem;font-weight:700;">Seat <?= pad_id($b['seat']['seat_no']??'?',2) ?></span></td>
      <td class="text-sm"><?= $b['trip'] ? date('M d, Y', strtotime($b['trip']['departure_date'])) : 'N/A' ?></td>
      <td class="font-bold text-success"><?= money($b['total_amount']) ?></td>
      <td><?= badge($b['payment_status']) ?></td>
      <td class="text-sm"><?= esc($b['payment']['payment_method']??'N/A') ?></td>
      <td class="text-xs text-muted"><?= date('M d Y H:i', strtotime($b['booking_date'])) ?></td>
      <td>
        <a href="?print=<?= $b['booking_id'] ?>&period=<?= $period ?>" target="_blank" class="btn btn-primary btn-sm">🖨️ Print</a>
      </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>