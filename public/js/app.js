/* SakayXpress — app.js */

// ── Theme Toggle ──────────────────────────────────────────────
function toggleTheme() {
  const html    = document.documentElement;
  const current = html.getAttribute('data-theme') || 'light';
  const next    = current === 'light' ? 'dark' : 'light';
  html.setAttribute('data-theme', next);
  localStorage.setItem('sx_theme', next);
  document.cookie = 'theme=' + next + ';path=/;max-age=31536000';
  // Update toggle button text
  const btn = document.getElementById('theme-toggle');
  if (btn) btn.textContent = next === 'dark' ? '☀ Light Mode' : '◑ Dark Mode';
}

// Apply saved theme immediately on load
(function () {
  const saved = localStorage.getItem('sx_theme') || 'light';
  document.documentElement.setAttribute('data-theme', saved);
  document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('theme-toggle');
    if (btn) btn.textContent = saved === 'dark' ? '☀ Light Mode' : '◑ Dark Mode';
  });
})();

// ── Modals ────────────────────────────────────────────────────
function openModal(id) {
  const el = document.getElementById(id);
  if (el) {
    el.classList.add('open');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(id) {
  const el = document.getElementById(id);
  if (el) {
    el.classList.remove('open');
    document.body.style.overflow = '';
  }
}

// Close modal on overlay click
document.addEventListener('click', function (e) {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
});

// Close modal on Escape
document.addEventListener('keydown', function (e) {
  if (e.key === 'Escape') {
    document.querySelectorAll('.modal-overlay.open').forEach(function (el) {
      el.classList.remove('open');
      document.body.style.overflow = '';
    });
  }
});

// Open modal if URL has ?modal=addModal etc.
document.addEventListener('DOMContentLoaded', function () {
  const params = new URLSearchParams(window.location.search);
  const modal  = params.get('modal');
  if (modal) openModal(modal);
});

// ── Payment method selector ───────────────────────────────────
function selectPayMethod(el) {
  document.querySelectorAll('.pay-method-card').forEach(function (c) {
    c.classList.remove('selected');
  });
  el.classList.add('selected');
  const method = el.dataset.method;
  document.getElementById('payment_method_input').value = method;

  const banks = ['BDO', 'BPI', 'UnionBank', 'Metrobank', 'Landbank'];
  const isCash  = method === 'Cash';
  const isGcash = method === 'GCash';
  const isMaya  = method === 'Maya';
  const isBank  = banks.includes(method);

  document.getElementById('gcash-details').style.display  = isGcash ? 'block' : 'none';
  document.getElementById('maya-details').style.display   = isMaya  ? 'block' : 'none';
  document.getElementById('bank-details').style.display   = isBank  ? 'block' : 'none';
  document.getElementById('proof-upload-section').style.display = (!isCash) ? 'block' : 'none';

  if (isBank) {
    document.querySelectorAll('.bank-info').forEach(function (b) {
      b.style.display = 'none';
    });
    const bankEl = document.getElementById('bank-' + method.toLowerCase());
    if (bankEl) bankEl.style.display = 'block';
    const hidden = document.getElementById('bank_name_hidden');
    if (hidden) hidden.value = method;
  }
}

// ── Bus tracking map (Leaflet) ─────────────────────────────────
function showBusTracking(busLat, busLng, originLat, originLng, destLat, destLng) {
  const mapEl = document.getElementById('bus-track-map');
  if (!mapEl || typeof L === 'undefined') return;

  const cLat = (busLat && busLat != 0) ? parseFloat(busLat) : (parseFloat(originLat) || 12.8797);
  const cLng = (busLat && busLat != 0) ? parseFloat(busLng) : (parseFloat(originLng) || 121.774);

  const map = L.map(mapEl, { zoomControl: true }).setView([cLat, cLng], 10);

  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap'
  }).addTo(map);

  // Helper: circular div icon
  function circleIcon(label, color) {
    return L.divIcon({
      className: '',
      html: '<div style="width:28px;height:28px;border-radius:50%;background:' + color + ';border:2px solid #fff;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;box-shadow:0 2px 6px rgba(0,0,0,.35);">' + label + '</div>',
      iconSize: [28, 28],
      iconAnchor: [14, 14],
    });
  }

  // Origin marker (A — green)
  if (originLat && originLat != 0) {
    L.marker([parseFloat(originLat), parseFloat(originLng)], { icon: circleIcon('A', '#16a34a') })
      .addTo(map).bindPopup('Origin');
  }

  // Destination marker (B — red)
  if (destLat && destLat != 0) {
    L.marker([parseFloat(destLat), parseFloat(destLng)], { icon: circleIcon('B', '#dc2626') })
      .addTo(map).bindPopup('Destination');
  }

  // Bus marker (live — dark circle with 🚌)
  let busMarker = null;
  if (busLat && busLat != 0) {
    const busIcon = L.divIcon({
      className: '',
      html: '<div style="width:36px;height:36px;border-radius:50%;background:#0a0a0a;border:2px solid #fff;display:flex;align-items:center;justify-content:center;font-size:16px;box-shadow:0 2px 8px rgba(0,0,0,.4);">🚌</div>',
      iconSize: [36, 36],
      iconAnchor: [18, 18],
    });
    busMarker = L.marker([parseFloat(busLat), parseFloat(busLng)], { icon: busIcon })
      .addTo(map).bindPopup('Bus Location');

    // Auto-refresh bus location every 10 seconds
    setInterval(function () {
      const tripId = document.getElementById('tracking-trip-id');
      if (!tripId) return;
      fetch('/api/bus-location?trip_id=' + tripId.value)
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d.lat && d.lng) {
            busMarker.setLatLng([parseFloat(d.lat), parseFloat(d.lng)]);
            const upd = document.getElementById('last-update');
            if (upd && d.updated) upd.textContent = 'Updated: ' + d.updated;
          }
        })
        .catch(function () {});
    }, 10000);
  }

  // Draw straight route line if both endpoints exist
  // (OSRM routing via public API for a real road path)
  if (originLat && originLat != 0 && destLat && destLat != 0) {
    const oLat = parseFloat(originLat), oLng = parseFloat(originLng);
    const dLat = parseFloat(destLat),   dLng = parseFloat(destLng);

    // Try OSRM public routing for road-following polyline
    const osrmUrl = 'https://router.project-osrm.org/route/v1/driving/'
      + oLng + ',' + oLat + ';' + dLng + ',' + dLat
      + '?overview=full&geometries=geojson';

    fetch(osrmUrl)
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.routes && data.routes[0]) {
          L.geoJSON(data.routes[0].geometry, {
            style: { color: '#0a0a0a', weight: 4, opacity: 0.6 }
          }).addTo(map);
        } else {
          // Fallback: straight line
          L.polyline([[oLat, oLng], [dLat, dLng]], { color: '#0a0a0a', weight: 3, opacity: 0.5, dashArray: '6,6' }).addTo(map);
        }
      })
      .catch(function () {
        L.polyline([[oLat, oLng], [dLat, dLng]], { color: '#0a0a0a', weight: 3, opacity: 0.5, dashArray: '6,6' }).addTo(map);
      });
  }
}