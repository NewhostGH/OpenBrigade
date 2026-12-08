import 'leaflet/dist/leaflet.css';
import L from 'leaflet';

// Fix default marker icon paths broken by Vite's asset hashing
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon   from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl:       markerIcon,
    shadowUrl:     markerShadow,
});

window.updateParam = function (key, value) {
    var url = new URL(window.location.href);
    url.searchParams.set(key, value);
    window.location.href = url.toString();
};

// ── Map initialisation ──────────────────────────────────────────────────────
// Markers are injected by the Blade template into window.GEO_MARKERS before
// this deferred module executes.
document.addEventListener('DOMContentLoaded', function () {
    var mapEl = document.getElementById('geoMap');
    if (!mapEl) return; // not on this page

    var markers = window.GEO_MARKERS || [];

    var cfg = window.GEO_CONFIG || {};
    var defaultCenter = cfg.center || [46.5, 2.5]; // centre of France
    var defaultZoom   = cfg.zoom   || 6;

    if (markers.length > 0) {
        defaultCenter = [markers[0].lat, markers[0].lng];
        defaultZoom   = cfg.zoomFit || 8;
    }

    var map = L.map('geoMap').setView(defaultCenter, defaultZoom);

    // OpenStreetMap tile layer: free, no API key required
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19,
    }).addTo(map);

    // Pins: activities by category, members at home or at a shared position.
    var colors = { activity: '#2B2350', home: '#FA7070', shared: '#16a34a' };
    var icons = { activity: 'calendar-alt', home: 'home', shared: 'location-arrow' };
    function pin(kind) {
        return L.divIcon({
            className: '',
            html: '<div style="background:' + (colors[kind] || colors.home) + ';color:#fff;border-radius:50% 50% 50% 0;'
                + 'width:28px;height:28px;transform:rotate(-45deg);border:2px solid #fff;'
                + 'box-shadow:0 1px 4px rgba(0,0,0,.3);display:flex;align-items:center;justify-content:center;">'
                + '<i class="fas fa-' + (icons[kind] || 'user') + '" style="transform:rotate(45deg);font-size:11px;"></i></div>',
            iconSize: [28, 28], iconAnchor: [14, 28], popupAnchor: [0, -30],
        });
    }

    // Popups are built with DOM nodes: names and addresses are never parsed as HTML.
    function popup(m) {
        var box = document.createElement('div');
        box.className = 'ob-geo-popup';
        if (m.photo) {
            var img = document.createElement('img');
            img.src = m.photo; img.alt = '';
            img.onerror = function () { img.style.display = 'none'; };
            box.appendChild(img);
        }
        var title = document.createElement('strong');
        title.textContent = m.title;
        box.appendChild(title);
        (m.lines || []).forEach(function (line) {
            var small = document.createElement('small');
            small.textContent = line;
            box.appendChild(small);
        });
        if (m.kind !== 'activity') {
            var kind = document.createElement('small');
            kind.className = 'text-muted';
            kind.textContent = m.kind === 'shared' ? mapEl.dataset.shared : mapEl.dataset.home;
            box.appendChild(kind);
        }
        var clear = document.createElement('div');
        clear.className = 'clearfix';
        box.appendChild(clear);
        var link = document.createElement('a');
        link.href = m.url; link.target = '_blank';
        link.innerHTML = '<i class="fas fa-external-link-alt me-1"></i>';
        link.appendChild(document.createTextNode(mapEl.dataset.open));
        box.appendChild(link);
        return box;
    }

    markers.forEach(function (m) {
        L.marker([m.lat, m.lng], { icon: pin(m.kind) }).addTo(map).bindPopup(popup(m));
    });

    // Fit map to all markers
    if (markers.length > 1) {
        var bounds = L.latLngBounds(markers.map(function (m) { return [m.lat, m.lng]; }));
        map.fitBounds(bounds, { padding: [30, 30] });
    }
});
