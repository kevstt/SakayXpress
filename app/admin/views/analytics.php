<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';
$all_bookings   = db()->table('booking')->get_all() ?: [];
$all_passengers = db()->table('passenger')->get_all() ?: [];
$all_buses      = db()->table('bus')->get_all() ?: [];
$paid_bookings  = array_filter($all_bookings,fn($b)=>$b['payment_status']==='paid');
$total_revenue  = array_sum(array_column($paid_bookings,'total_amount'));
$total_seats_sold = count($paid_bookings);
$avg_booking    = count($paid_bookings) ? $total_revenue/count($paid_bookings) : 0;

$by_payment = ['unpaid'=>0,'paid'=>0,'cancelled'=>0];
foreach($all_bookings as $b){ $s=$b['payment_status']; $by_payment[$s]=($by_payment[$s]??0)+1; }

// Monthly revenue last 6 months
$monthly=[];
for($i=5;$i>=0;$i--){ $m=date('Y-m',strtotime("-{$i} months")); $monthly[$m]=0; }
foreach($paid_bookings as $b){ $m=substr($b['booking_date'],0,7); if(isset($monthly[$m]))$monthly[$m]+=$b['total_amount']; }
$max_rev=max(max(array_values($monthly)),1);

// Top routes
$route_count=[];
foreach($all_bookings as $b){
    $t=db()->table('trip')->where('trip_id',$b['trip_id'])->get();
    if($t){ $rid=$t['route_id']; $route_count[$rid]=($route_count[$rid]??0)+1; }
}
arsort($route_count);
$top=[];
foreach(array_slice($route_count,0,5,true) as $rid=>$cnt){
    $r=db()->table('route')->where('route_id',$rid)->get();
    if($r) $top[]=['route'=>$r,'count'=>$cnt];
}

// Bus utilization
$bus_util=[];
foreach($all_buses as $bus){
    $trips=db()->table('trip')->where('bus_id',$bus['bus_id'])->get_all()?:[];
    $b_count=0;
    foreach($trips as $t){ $b_count+=db()->table('booking')->where('trip_id',$t['trip_id'])->count(); }
    $bus_util[]=array_merge($bus,['booked'=>$b_count,'trips'=>count($trips)]);
}
?>
<div class="page-header">
  <div class="page-title">Analytics</div>
  <div class="page-sub">Platform performance overview</div>
</div>

<div class="kpi-grid">
<?php $kpis=[['💰','Total Revenue',money($total_revenue),'var(--success)'],['🎫','Total Bookings',count($all_bookings),'var(--primary)'],['✅','Seats Paid',$total_seats_sold,'var(--accent)'],['💵','Avg Revenue',money($avg_booking),'var(--warning)'],['👥','Passengers',count($all_passengers),'var(--primary)'],['🚌','Buses',count($all_buses),'var(--accent)']];
foreach($kpis as $k): ?>
  <div class="kpi-card"><div class="kpi-icon"><?= $k[0] ?></div><div class="kpi-value" style="color:<?= $k[3] ?>;"><?= $k[2] ?></div><div class="kpi-label"><?= esc($k[1]) ?></div></div>
<?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:1.5fr 1fr;gap:22px;margin-bottom:22px;">
  <div class="card" style="padding:24px;">
    <h3 style="font-size:1rem;font-weight:700;margin-bottom:20px;color:var(--text);">Monthly Revenue (Last 6 Months)</h3>
    <div style="display:flex;gap:10px;align-items:flex-end;height:140px;">
    <?php foreach($monthly as $m=>$rev): $h=$max_rev>0?max(8,round(($rev/$max_rev)*120)):8; ?>
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:5px;">
        <div style="font-size:.64rem;color:var(--success);"><?= $rev>0?money($rev):'-' ?></div>
        <div style="width:100%;height:<?= $h ?>px;background:linear-gradient(to top,var(--primary),var(--accent));border-radius:4px 4px 0 0;"></div>
        <div style="font-size:.64rem;color:var(--text3);"><?= substr($m,5) ?></div>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
  <div class="card" style="padding:24px;">
    <h3 style="font-size:1rem;font-weight:700;margin-bottom:20px;color:var(--text);">Bookings by Payment Status</h3>
    <?php $total_b=array_sum($by_payment)?:1;
    $colors=['unpaid'=>'var(--warning)','paid'=>'var(--success)','cancelled'=>'var(--danger)'];
    foreach($by_payment as $s=>$cnt): $pct=round($cnt/$total_b*100); ?>
    <div style="margin-bottom:14px;">
      <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:5px;">
        <span style="text-transform:capitalize;color:var(--text);"><?= $s ?></span>
        <span style="color:<?= $colors[$s]??'var(--text3)' ?>;font-weight:700;"><?= $cnt ?> (<?= $pct ?>%)</span>
      </div>
      <div style="background:var(--bg3);border-radius:999px;height:8px;">
        <div style="width:<?= $pct ?>%;height:100%;background:<?= $colors[$s]??'var(--text3)' ?>;border-radius:999px;transition:width .5s;"></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;">
  <div class="card overflow-x">
    <div style="padding:18px 18px 0;"><h3 style="font-size:1rem;font-weight:700;color:var(--text);">Top Routes by Bookings</h3></div>
    <table>
      <thead><tr><th>Rank</th><th>Route</th><th>Distance</th><th>Bookings</th></tr></thead>
      <tbody>
      <?php if(empty($top)): ?><tr><td colspan="4" style="text-align:center;padding:24px;color:var(--text3);">No data yet.</td></tr>
      <?php else: foreach($top as $i=>$tr): ?>
      <tr>
        <td class="font-bold text-warning">#<?= $i+1 ?></td>
        <td class="font-bold" style="color:var(--text);"><?= esc($tr['route']['origin']).' → '.esc($tr['route']['destination']) ?></td>
        <td class="text-sm"><?= number_format($tr['route']['distance'],1) ?> km</td>
        <td><span style="background:rgba(14,165,233,.1);color:var(--primary);padding:3px 12px;border-radius:20px;font-size:.8rem;font-weight:700;"><?= $tr['count'] ?></span></td>
      </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="card overflow-x">
    <div style="padding:18px 18px 0;"><h3 style="font-size:1rem;font-weight:700;color:var(--text);">Bus Utilization</h3></div>
    <table>
      <thead><tr><th>Bus</th><th>Plate</th><th>Trips</th><th>Bookings</th></tr></thead>
      <tbody>
      <?php foreach($bus_util as $bu): ?>
      <tr>
        <td class="font-bold" style="color:var(--text);"><?= esc($bu['bus_no']) ?></td>
        <td class="text-sm"><?= esc($bu['plate_no']) ?></td>
        <td><?= $bu['trips'] ?></td>
        <td><span style="background:rgba(34,197,94,.1);color:var(--success);padding:3px 10px;border-radius:20px;font-size:.8rem;font-weight:700;"><?= $bu['booked'] ?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</div><script src="<?= url('/public/js/app.js') ?>"></script></body></html>
