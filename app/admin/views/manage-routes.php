<?php require_once APP_ROOT . '/app/admin/partials/sidebar.php';

$routes = db()->table('route')->get_all() ?: [];
$edit   = isset($_GET['edit']) ? db()->table('route')->where('route_id',(int)$_GET['edit'])->get() : null;
?>
<a href="<?= url('/admin/dashboard') ?>" class="back-btn">← Dashboard</a>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
  <div class="page-header" style="margin-bottom:0;">
    <div class="page-title">Manage Routes 🗺️</div>
    <div class="page-sub"><?= count($routes) ?> route(s) total</div>
  </div>
  <button onclick="openModal('addModal')" class="btn btn-primary">+ Add Route</button>
</div>

<div class="card overflow-x mb-4">
  <table>
    <thead><tr><th>#</th><th>Origin</th><th>Destination</th><th>Distance</th><th>Est. Time</th><th>Coordinates</th><th>Actions</th></tr></thead>
    <tbody>
    <?php if (empty($routes)): ?>
      <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text3);">No routes yet.</td></tr>
    <?php else: foreach ($routes as $r): ?>
    <tr>
      <td class="text-muted">#<?= $r['route_id'] ?></td>
      <td class="font-bold" style="color:var(--text);"><?= esc($r['origin']) ?></td>
      <td class="font-bold" style="color:var(--text);"><?= esc($r['destination']) ?></td>
      <td><?= number_format($r['distance'],2) ?> km</td>
      <td><?= $r['est_time'] ?> min</td>
      <td class="text-xs text-muted">
        <?php if ($r['origin_lat']): ?>
          A: <?= $r['origin_lat'] ?>,<?= $r['origin_lng'] ?><br>
          B: <?= $r['dest_lat'] ?>,<?= $r['dest_lng'] ?>
        <?php else: ?><span>Not set</span><?php endif; ?>
      </td>
      <td>
        <div class="flex gap-2">
          <a href="?edit=<?= $r['route_id'] ?>" class="btn btn-primary btn-sm">✏️ Edit</a>
          <a href="<?= url('/admin/manage-routes/delete/'.$r['route_id']) ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete route?')">🗑</a>
        </div>
      </td>
    </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php if ($edit): ?>
<div class="card" style="padding:28px;max-width:900px;margin-bottom:24px;">
  <h3 style="font-size:1rem;font-weight:700;margin-bottom:18px;">✏️ Edit Route #<?= $edit['route_id'] ?></h3>
  <?php /* Reuse the same map UI, pre-filled */ ?>
  <form method="POST" action="<?= url('/admin/manage-routes/update/'.$edit['route_id']) ?>" id="edit-route-form">
    <?php /* Map fields are inlined below */ ?>

    <!-- Map UI inlined for edit -->
    <div class="grid-2 mb-3">
      <div class="form-group">
        <label>Origin *</label>
        <input type="text" name="origin" id="edit_origin" value="<?= esc($edit['origin']) ?>" placeholder="Click map or type" required>
      </div>
      <div class="form-group">
        <label>Destination *</label>
        <input type="text" name="destination" id="edit_destination" value="<?= esc($edit['destination']) ?>" placeholder="Click map or type" required>
      </div>
    </div>

    <!-- Auto-filled fields -->
    <div class="grid-2 mb-3" id="edit-auto-fields">
      <div class="form-group">
        <label>Distance (km) — auto-filled</label>
        <input type="number" step="0.01" name="distance" id="edit_distance" value="<?= $edit['distance'] ?>" placeholder="Will auto-fill from map">
      </div>
      <div class="form-group">
        <label>Est. Time (minutes) — auto-filled</label>
        <input type="number" name="est_time" id="edit_est_time" value="<?= $edit['est_time'] ?>" placeholder="Will auto-fill from map">
      </div>
    </div>

    <!-- Hidden coordinate fields -->
    <input type="hidden" name="origin_lat" id="edit_origin_lat" value="<?= $edit['origin_lat'] ?>">
    <input type="hidden" name="origin_lng" id="edit_origin_lng" value="<?= $edit['origin_lng'] ?>">
    <input type="hidden" name="dest_lat"   id="edit_dest_lat"   value="<?= $edit['dest_lat'] ?>">
    <input type="hidden" name="dest_lng"   id="edit_dest_lng"   value="<?= $edit['dest_lng'] ?>">

    <!-- Map for edit -->
    <div style="margin-bottom:16px;">
      <label style="font-size:.72rem;font-weight:700;color:var(--text3);text-transform:uppercase;letter-spacing:.07em;display:block;margin-bottom:8px;">
        📍 Click map to set Origin → then Destination
      </label>
      <div id="edit-map" style="width:100%;height:340px;border-radius:var(--radius);border:1px solid var(--card-border);overflow:hidden;background:var(--bg3);"></div>
    </div>

    <!-- Route info panel (auto-filled) -->
    <div id="edit-route-info" style="display:<?= $edit['distance']?'block':'none' ?>;background:var(--bg2);border:1px solid var(--card-border);border-radius:var(--radius-sm);padding:14px 18px;margin-bottom:16px;">
      <div style="display:flex;gap:28px;flex-wrap:wrap;">
        <div><div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Distance</div><div style="font-weight:700;font-size:.95rem;" id="edit-info-distance"><?= $edit['distance'] ?> km</div></div>
        <div><div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Est. Travel Time</div><div style="font-weight:700;font-size:.95rem;" id="edit-info-duration"><?= $edit['est_time'] ?> min</div></div>
        <div><div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Suggested Fare</div><div style="font-weight:700;font-size:.95rem;color:var(--success);" id="edit-info-fare">—</div></div>
      </div>
    </div>

    <div class="flex gap-2">
      <button type="submit" class="btn btn-primary">Update Route</button>
      <a href="<?= url('/admin/manage-routes') ?>" class="btn btn-ghost">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- ── ADD MODAL ── -->
<div id="addModal" class="modal-overlay">
  <div class="modal-box" style="max-width:820px;">
    <div class="modal-header">
      <span class="modal-title">Add New Route</span>
      <button class="modal-close" onclick="closeModal('addModal')">✕</button>
    </div>
    <form method="POST" action="<?= url('/admin/manage-routes/add') ?>" id="add-route-form">

      <!-- Origin / Destination -->
      <div class="grid-2 mb-3">
        <div class="form-group">
          <label>Origin *</label>
          <input type="text" name="origin" id="add_origin" placeholder="e.g. Manila" required autocomplete="off">
        </div>
        <div class="form-group">
          <label>Destination *</label>
          <input type="text" name="destination" id="add_destination" placeholder="e.g. Calapan" required autocomplete="off">
        </div>
      </div>

      <!-- Instruction banner -->
      <div style="background:rgba(10,10,10,.04);border:1px solid var(--card-border);border-radius:var(--radius-sm);padding:10px 14px;margin-bottom:10px;font-size:.8rem;color:var(--text2);display:flex;align-items:center;gap:8px;">
        <span style="font-size:1rem;">📍</span>
        <span><strong>How to use the map:</strong> First click sets the <strong>Origin</strong> (green), second click sets the <strong>Destination</strong> (red). Distance, time &amp; suggested fare will auto-fill. You can also search in the boxes above.</span>
      </div>

      <!-- Map -->
      <div style="margin-bottom:14px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
          <label style="font-size:.72rem;font-weight:700;color:var(--text3);text-transform:uppercase;letter-spacing:.07em;">Map — Click to Pin Points</label>
          <button type="button" onclick="resetAddMap()" class="btn btn-ghost btn-sm">🔄 Reset Pins</button>
        </div>
        <div id="add-map" style="width:100%;height:360px;border-radius:var(--radius);border:1px solid var(--card-border);overflow:hidden;"></div>
      </div>

      <!-- Auto-filled info row -->
      <div id="add-route-info" style="display:none;background:var(--bg2);border:1px solid var(--card-border);border-radius:var(--radius-sm);padding:14px 18px;margin-bottom:14px;">
        <div style="display:flex;gap:28px;flex-wrap:wrap;">
          <div>
            <div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Distance</div>
            <div style="font-weight:800;font-size:1rem;" id="add-info-distance">—</div>
          </div>
          <div>
            <div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Est. Travel Time</div>
            <div style="font-weight:800;font-size:1rem;" id="add-info-duration">—</div>
          </div>
          <div>
            <div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Suggested Fare</div>
            <div style="font-weight:800;font-size:1rem;color:var(--success);" id="add-info-fare">—</div>
          </div>
          <div>
            <div style="font-size:.65rem;color:var(--text3);text-transform:uppercase;margin-bottom:3px;">Route</div>
            <div style="font-weight:600;font-size:.85rem;" id="add-info-route">—</div>
          </div>
        </div>
      </div>

      <!-- Editable overrides -->
      <div class="grid-2 mb-3">
        <div class="form-group">
          <label>Distance (km)</label>
          <input type="number" step="0.01" name="distance" id="add_distance" placeholder="Auto-filled from map">
        </div>
        <div class="form-group">
          <label>Est. Time (minutes)</label>
          <input type="number" name="est_time" id="add_est_time" placeholder="Auto-filled from map">
        </div>
      </div>

      <!-- Hidden coord fields -->
      <input type="hidden" name="origin_lat" id="add_origin_lat">
      <input type="hidden" name="origin_lng" id="add_origin_lng">
      <input type="hidden" name="dest_lat"   id="add_dest_lat">
      <input type="hidden" name="dest_lng"   id="add_dest_lng">

      <button type="submit" class="btn btn-primary btn-full">Add Route</button>
    </form>
  </div>
</div>

<!-- ══ LEAFLET + OSRM ROUTING ══ -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
// ── State ──────────────────────────────────────────────────────
var addMap, editMap;
var addClickCount  = 0;
var addOriginMark  = null, addDestMark  = null, addRouteLine = null;
var editClickCount = 0;
var editOriginMark = null, editDestMark = null, editRouteLine = null;

// ── Helper: circle div icon ─────────────────────────────────────
function circleIcon(label, color) {
  return L.divIcon({
    className: '',
    html: '<div style="width:28px;height:28px;border-radius:50%;background:' + color + ';border:2px solid #fff;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;box-shadow:0 2px 6px rgba(0,0,0,.35);">' + label + '</div>',
    iconSize: [28, 28],
    iconAnchor: [14, 14],
  });
}

// ── OSRM: calculate driving route, fill info panel ─────────────
function calcRoute(oLat, oLng, dLat, dLng, distEl, durEl, fareEl, routeEl, prefix, map, lineRef) {
  var url = 'https://router.project-osrm.org/route/v1/driving/'
    + oLng + ',' + oLat + ';' + dLng + ',' + dLat
    + '?overview=full&geometries=geojson';

  fetch(url)
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (!data.routes || !data.routes[0]) return;
      var route  = data.routes[0];
      var distKm = (route.distance / 1000).toFixed(2);
      var durMin = Math.ceil(route.duration / 60);
      var fare   = Math.ceil(50 + distKm * 12); // base ₱50 + ₱12/km

      if (distEl)  distEl.textContent  = distKm + ' km';
      if (durEl)   durEl.textContent   = durMin + ' min';
      if (fareEl)  fareEl.textContent  = '₱' + Number(fare).toLocaleString();
      if (routeEl) routeEl.textContent = document.getElementById(prefix + '_origin').value
                                       + ' → ' + document.getElementById(prefix + '_destination').value;

      document.getElementById(prefix + '_distance').value = distKm;
      document.getElementById(prefix + '_est_time').value  = durMin;

      var panel = document.getElementById(prefix + '-route-info');
      if (panel) panel.style.display = 'block';

      // Draw road-following polyline
      if (lineRef.line) { map.removeLayer(lineRef.line); }
      lineRef.line = L.geoJSON(route.geometry, {
        style: { color: '#0a0a0a', weight: 4, opacity: 0.8 }
      }).addTo(map);

      // Fit bounds
      map.fitBounds(lineRef.line.getBounds(), { padding: [30, 30] });
    })
    .catch(function() {
      // Fallback: straight line
      if (lineRef.line) { map.removeLayer(lineRef.line); }
      lineRef.line = L.polyline([[oLat,oLng],[dLat,dLng]], { color: '#0a0a0a', weight: 3, opacity: 0.5, dashArray: '6,6' }).addTo(map);
      map.fitBounds(lineRef.line.getBounds(), { padding: [30, 30] });
    });
}

// ── Nominatim reverse geocode — returns "Street, City, Province" ──
function reverseGeocode(lat, lng, cb) {
  fetch('https://nominatim.openstreetmap.org/reverse?lat=' + lat + '&lon=' + lng + '&format=json')
    .then(function(r) { return r.json(); })
    .then(function(d) {
      if (!d.address) { cb(null); return; }
      var a = d.address;
      var street   = a.road || a.street || '';
      var city     = a.city || a.town || a.municipality || a.county || '';
      var province = a.state || a.province || '';
      var parts = [street, city, province].filter(function(p){ return p && p.trim(); });
      cb(parts.length ? parts.join(', ') : null);
    })
    .catch(function() { cb(null); });
}

// ── Nominatim forward geocode ───────────────────────────────────
function geocodePlace(query, cb) {
  fetch('https://nominatim.openstreetmap.org/search?q=' + encodeURIComponent(query + ', Philippines') + '&format=json&limit=1')
    .then(function(r) { return r.json(); })
    .then(function(d) { cb(d && d[0] ? d[0] : null); })
    .catch(function() { cb(null); });
}

// ── Geocode text inputs and draw route ─────────────────────────
function geocodeAndRoute(prefix) {
  var originVal = document.getElementById(prefix + '_origin').value;
  var destVal   = document.getElementById(prefix + '_destination').value;
  if (!originVal || !destVal) return;
  var map     = prefix === 'add' ? addMap : editMap;
  var lineRef = prefix === 'add' ? addRouteLine : editRouteLine;

  geocodePlace(originVal, function(r1) {
    if (!r1) return;
    geocodePlace(destVal, function(r2) {
      if (!r2) return;
      var oLat = parseFloat(r1.lat), oLng = parseFloat(r1.lon);
      var dLat = parseFloat(r2.lat), dLng = parseFloat(r2.lon);

      document.getElementById(prefix + '_origin_lat').value = oLat;
      document.getElementById(prefix + '_origin_lng').value = oLng;
      document.getElementById(prefix + '_dest_lat').value   = dLat;
      document.getElementById(prefix + '_dest_lng').value   = dLng;

      placeMarker(prefix, 'origin', oLat, oLng, map);
      placeMarker(prefix, 'dest',   dLat, dLng, map);
      calcRoute(oLat, oLng, dLat, dLng,
        document.getElementById(prefix + '-info-distance'),
        document.getElementById(prefix + '-info-duration'),
        document.getElementById(prefix + '-info-fare'),
        document.getElementById(prefix + '-info-route'),
        prefix, map, lineRef
      );
    });
  });
}

// ── Place or move a marker ──────────────────────────────────────
function placeMarker(prefix, role, lat, lng, map) {
  var isOrigin = role === 'origin';
  var color    = isOrigin ? '#16a34a' : '#dc2626';
  var label    = isOrigin ? 'A' : 'B';

  if (prefix === 'add') {
    if (isOrigin) { if (addOriginMark) map.removeLayer(addOriginMark); }
    else          { if (addDestMark)   map.removeLayer(addDestMark); }
  } else {
    if (isOrigin) { if (editOriginMark) map.removeLayer(editOriginMark); }
    else          { if (editDestMark)   map.removeLayer(editDestMark); }
  }

  var marker = L.marker([lat, lng], { icon: circleIcon(label, color) })
    .addTo(map).bindPopup(isOrigin ? 'Origin' : 'Destination');

  if (prefix === 'add') {
    if (isOrigin) addOriginMark = marker; else addDestMark = marker;
  } else {
    if (isOrigin) editOriginMark = marker; else editDestMark = marker;
  }
}

// ── Reset add map ───────────────────────────────────────────────
function resetAddMap() {
  addClickCount = 0;
  if (addOriginMark) { addMap.removeLayer(addOriginMark); addOriginMark = null; }
  if (addDestMark)   { addMap.removeLayer(addDestMark);   addDestMark   = null; }
  if (addRouteLine && addRouteLine.line) { addMap.removeLayer(addRouteLine.line); addRouteLine.line = null; }
  document.getElementById('add-route-info').style.display = 'none';
  ['add_origin_lat','add_origin_lng','add_dest_lat','add_dest_lng','add_distance','add_est_time'].forEach(function(id){
    var el = document.getElementById(id); if (el) el.value = '';
  });
}

// ── Init both maps on DOM ready ─────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
  var philippinesCenter = [12.8797, 121.7740];

  // ── ADD MAP ──
  var addMapEl = document.getElementById('add-map');
  if (addMapEl) {
    addMap      = L.map(addMapEl).setView(philippinesCenter, 6);
    addRouteLine = { line: null };
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(addMap);
    
    // Fix for add map rendering - wait for modal to be fully visible
    setTimeout(function() { addMap.invalidateSize(); }, 100);

    addMap.on('click', function(e) {
      addClickCount++;
      var lat = e.latlng.lat, lng = e.latlng.lng;
      if (addClickCount === 1) {
        placeMarker('add', 'origin', lat, lng, addMap);
        document.getElementById('add_origin_lat').value = lat;
        document.getElementById('add_origin_lng').value = lng;
        reverseGeocode(lat, lng, function(name) {
          if (name && !document.getElementById('add_origin').value)
            document.getElementById('add_origin').value = name;
        });
      } else if (addClickCount === 2) {
        placeMarker('add', 'dest', lat, lng, addMap);
        document.getElementById('add_dest_lat').value = lat;
        document.getElementById('add_dest_lng').value = lng;
        reverseGeocode(lat, lng, function(name) {
          if (name && !document.getElementById('add_destination').value)
            document.getElementById('add_destination').value = name;
        });
        var oLat = parseFloat(document.getElementById('add_origin_lat').value);
        var oLng = parseFloat(document.getElementById('add_origin_lng').value);
        calcRoute(oLat, oLng, lat, lng,
          document.getElementById('add-info-distance'),
          document.getElementById('add-info-duration'),
          document.getElementById('add-info-fare'),
          document.getElementById('add-info-route'),
          'add', addMap, addRouteLine
        );
      } else {
        resetAddMap();
        addClickCount = 1;
        placeMarker('add', 'origin', lat, lng, addMap);
        document.getElementById('add_origin_lat').value = lat;
        document.getElementById('add_origin_lng').value = lng;
      }
    });

    // Pressing Enter on origin/destination text boxes geocodes & routes
    ['add_origin', 'add_destination'].forEach(function(id) {
      var el = document.getElementById(id);
      if (el) el.addEventListener('keydown', function(ev) {
        if (ev.key === 'Enter') { ev.preventDefault(); geocodeAndRoute('add'); }
      });
    });
  }

  // ── EDIT MAP ──
  var editMapEl = document.getElementById('edit-map');
  if (editMapEl) {
    var oLat = parseFloat('<?= $edit ? ($edit['origin_lat'] ?? 12.8797) : 12.8797 ?>') || 12.8797;
    var oLng = parseFloat('<?= $edit ? ($edit['origin_lng'] ?? 121.774) : 121.774 ?>') || 121.774;
    var dLat = parseFloat('<?= $edit ? ($edit['dest_lat'] ?? 0) : 0 ?>');
    var dLng = parseFloat('<?= $edit ? ($edit['dest_lng'] ?? 0) : 0 ?>');

    editMap      = L.map(editMapEl).setView([oLat, oLng], oLat !== 12.8797 ? 8 : 6);
    editRouteLine = { line: null };
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(editMap);
    
    // Fix for edit map rendering on page load
    setTimeout(function() { editMap.invalidateSize(); }, 100);

    // Pre-populate existing route
    if (oLat && dLat) {
      placeMarker('edit', 'origin', oLat, oLng, editMap);
      placeMarker('edit', 'dest',   dLat, dLng, editMap);
      calcRoute(oLat, oLng, dLat, dLng,
        document.getElementById('edit-info-distance'),
        document.getElementById('edit-info-duration'),
        document.getElementById('edit-info-fare'),
        null,
        'edit', editMap, editRouteLine
      );
    }

    editMap.on('click', function(e) {
      editClickCount++;
      var lat = e.latlng.lat, lng = e.latlng.lng;
      if (editClickCount % 2 === 1) {
        placeMarker('edit', 'origin', lat, lng, editMap);
        document.getElementById('edit_origin_lat').value = lat;
        document.getElementById('edit_origin_lng').value = lng;
        reverseGeocode(lat, lng, function(name) {
          if (name) document.getElementById('edit_origin').value = name;
        });
        if (editDestMark) { editMap.removeLayer(editDestMark); editDestMark = null; }
        if (editRouteLine.line) { editMap.removeLayer(editRouteLine.line); editRouteLine.line = null; }
        document.getElementById('edit-route-info').style.display = 'none';
      } else {
        placeMarker('edit', 'dest', lat, lng, editMap);
        document.getElementById('edit_dest_lat').value = lat;
        document.getElementById('edit_dest_lng').value = lng;
        reverseGeocode(lat, lng, function(name) {
          if (name) document.getElementById('edit_destination').value = name;
        });
        var oLt = parseFloat(document.getElementById('edit_origin_lat').value);
        var oLg = parseFloat(document.getElementById('edit_origin_lng').value);
        if (oLt && oLg) {
          calcRoute(oLt, oLg, lat, lng,
            document.getElementById('edit-info-distance'),
            document.getElementById('edit-info-duration'),
            document.getElementById('edit-info-fare'),
            null,
            'edit', editMap, editRouteLine
          );
        }
      }
    });
  }
});
</script>

</div>
<script src="<?= url('/public/js/app.js') ?>"></script>
</body></html>