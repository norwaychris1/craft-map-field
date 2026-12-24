/* Map Field: the control panel pin input and the front-end map tag. Draws with Leaflet. Makes no request of its own except the map tiles. */
(function () {
  'use strict';
  if (typeof L === 'undefined') { return; }

  function num(v) {
    if (typeof v === 'number') { return isFinite(v) ? v : null; }
    v = String(v == null ? '' : v).trim().replace(',', '.');
    return /^[+-]?(\d+(\.\d*)?|\.\d+)$/.test(v) ? parseFloat(v) : null;
  }
  function tiles(el) {
    return L.tileLayer(el.getAttribute('data-tiles'), {
      attribution: el.getAttribute('data-attribution') || '',
      maxZoom: parseInt(el.getAttribute('data-max-zoom') || '19', 10)
    });
  }
  function watchSize(map, el) {
    if (window.ResizeObserver) { new ResizeObserver(function () { map.invalidateSize(); }).observe(el); }
  }

  /* ---------- Control panel input ---------- */
  function initInput(root) {
    if (root.__mapfield) { return; }
    root.__mapfield = true;
    var mapEl = root.querySelector('.urgesta-mapinput__map');
    var part = function (n) { return root.querySelector('[data-part=' + n + ']'); };
    var latIn = part('lat'), lngIn = part('lng'), zoomIn = part('zoom'), addrIn = part('address');
    var maxZoom = parseInt(root.getAttribute('data-max-zoom') || '19', 10);
    var lat = num(root.getAttribute('data-lat')), lng = num(root.getAttribute('data-lng'));
    var zoom = num(root.getAttribute('data-zoom')); if (zoom === null) { zoom = 12; }
    var startLat = num(root.getAttribute('data-start-lat')), startLng = num(root.getAttribute('data-start-lng'));
    if (startLat === null) { startLat = 20; } if (startLng === null) { startLng = 0; }
    var hasPin = lat !== null && lng !== null;
    var map = L.map(mapEl, { keyboard: false, scrollWheelZoom: true, maxZoom: maxZoom })
      .setView(hasPin ? [lat, lng] : [startLat, startLng], Math.min(zoom, maxZoom));
    tiles(root).addTo(map);
    watchSize(map, mapEl);
    var marker = null;
    var errBox = document.createElement('p');
    errBox.className = 'urgesta-mapinput__error'; errBox.setAttribute('role', 'alert'); errBox.hidden = true;
    root.querySelector('.urgesta-mapinput__row').after(errBox);
    root.__marker = function () { return marker; };

    function round(n) { return Math.round(n * 1e6) / 1e6; }
    function wrapLng(x) { return ((x + 180) % 360 + 360) % 360 - 180; }
    function fire() {
      [latIn, lngIn, zoomIn].forEach(function (i) { i.dispatchEvent(new Event('input', { bubbles: true })); });
    }
    function show(ll) {
      latIn.value = ll ? String(round(ll.lat)) : '';
      lngIn.value = ll ? String(round(ll.lng)) : '';
      zoomIn.value = String(map.getZoom());
      fire();
    }
    function setError(msg) {
      root.classList.toggle('has-error', !!msg);
      [latIn, lngIn].forEach(function (i) { if (msg) { i.setAttribute('aria-invalid', 'true'); } else { i.removeAttribute('aria-invalid'); } });
      errBox.hidden = !msg; errBox.textContent = msg || '';
    }
    function place(ll, pan) {
      ll = L.latLng(ll.lat, wrapLng(ll.lng));
      if (!marker) {
        marker = L.marker(ll, { draggable: true, keyboard: false, title: 'Pin' }).addTo(map);
        marker.on('dragend', function () { show(marker.getLatLng()); setError(''); });
      } else { marker.setLatLng(ll); }
      if (pan) { map.panTo(ll); }
      show(ll); setError('');
    }
    function clear() {
      if (marker) { map.removeLayer(marker); marker = null; }
      show(null); setError('');
    }
    function fromBoxes() {
      var a = latIn.value.trim(), o = lngIn.value.trim();
      if (a === '' && o === '') { clear(); return; }
      var la = num(a), lo = num(o);
      if (la === null || lo === null) { setError('Latitude and longitude must both be numbers.'); return; }
      if (la < -90 || la > 90) { setError('Latitude must be between -90 and 90.'); return; }
      if (lo < -180 || lo > 180) { setError('Longitude must be between -180 and 180.'); return; }
      place({ lat: la, lng: lo }, true);
    }

    if (hasPin) { place({ lat: lat, lng: lng }, false); show(marker.getLatLng()); }
    map.on('click', function (e) { place(e.latlng, false); });
    map.on('zoomend', function () { zoomIn.value = String(map.getZoom()); fire(); });
    [latIn, lngIn].forEach(function (i) { i.addEventListener('change', fromBoxes); });
    zoomIn.addEventListener('change', function () {
      var z = num(zoomIn.value);
      if (z === null) { zoomIn.value = String(map.getZoom()); return; }
      map.setZoom(Math.max(0, Math.min(maxZoom, Math.round(z))));
    });
    part('clear').addEventListener('click', clear);

    mapEl.addEventListener('keydown', function (e) {
      var k = e.key, step = 20 * (e.shiftKey ? 10 : 1);
      if (k === 'ArrowUp' || k === 'ArrowDown' || k === 'ArrowLeft' || k === 'ArrowRight') {
        e.preventDefault();
        if (!marker) { return; }
        var p = map.latLngToContainerPoint(marker.getLatLng());
        var d = { ArrowUp: [0, -1], ArrowDown: [0, 1], ArrowLeft: [-1, 0], ArrowRight: [1, 0] }[k];
        var ll = map.containerPointToLatLng(L.point(p.x + d[0] * step, p.y + d[1] * step));
        ll = L.latLng(Math.max(-90, Math.min(90, ll.lat)), ll.lng);
        place(ll, false);
        if (!map.getBounds().contains(ll)) { map.panTo(ll); }
      } else if (k === '+' || k === '=') { e.preventDefault(); map.zoomIn(); }
      else if (k === '-' || k === '_') { e.preventDefault(); map.zoomOut(); }
      else if (k === 'Enter') { e.preventDefault(); place(map.getCenter(), false); }
      else if (k === 'Delete' || k === 'Backspace') { e.preventDefault(); clear(); }
    });
    // A form that stays hidden (a tab, a Matrix block, a slideout) gets its size right when it shows.
    setTimeout(function () { map.invalidateSize(); }, 0);
  }

  /* ---------- Front-end map tag ---------- */
  function initMap(el) {
    if (el.__mapfield) { return; }
    el.__mapfield = true;
    var lat = num(el.getAttribute('data-lat')), lng = num(el.getAttribute('data-lng'));
    if (lat === null || lng === null) { return; }
    var canvas = document.createElement('div');
    canvas.className = 'urgesta-map__canvas';
    el.appendChild(canvas);
    var map = L.map(canvas, { scrollWheelZoom: false })
      .setView([lat, lng], parseInt(el.getAttribute('data-zoom') || '12', 10));
    tiles(el).addTo(map);
    L.marker([lat, lng], { keyboard: false, title: el.getAttribute('aria-label') || 'Location' }).addTo(map);
    watchSize(map, el);
    el.classList.add('is-drawn');
  }

  function scan(scope) {
    scope.querySelectorAll('.urgesta-mapinput').forEach(initInput);
    scope.querySelectorAll('.urgesta-map').forEach(initMap);
  }
  function start() {
    scan(document);
    // Craft adds fields later (Matrix blocks, slideouts, new rows): watch for them.
    if (window.MutationObserver) {
      new MutationObserver(function (list) {
        list.forEach(function (m) {
          m.addedNodes.forEach(function (n) {
            if (n.nodeType === 1) { if (n.matches('.urgesta-mapinput, .urgesta-map')) { scan(n.parentNode); } else { scan(n); } }
          });
        });
      }).observe(document.body, { childList: true, subtree: true });
    }
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
