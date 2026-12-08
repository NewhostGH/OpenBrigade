/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
import { leafletBase, leafletWorldBase } from './ob-map-sources';

// Wall map (<x-ob-wallmap>): markers and settings come from the map element's data attributes.
// Static points are push pins, live positions are figurines; both are drawn by CSS (.ob-mappin).
window.updateParam = function (key, value) {
    const url = new URL(window.location.href);
    url.searchParams.set(key, value);
    window.location.href = url.toString();
};

const ICONS = { activity: 'calendar-alt', home: 'home', section: 'flag', shared: 'chess-pawn' };

function pin(kind) {
    const known = ICONS[kind] ? kind : 'home';
    const live = known === 'shared';
    return L.divIcon({
        className: '',
        html: `<span class="ob-mappin ob-mappin-${known}${live ? ' ob-figurine' : ''}"><i class="fas fa-${ICONS[known]}" aria-hidden="true"></i></span>`,
        iconSize: [26, 34],
        iconAnchor: live ? [13, 30] : [13, 34],
        popupAnchor: [0, -32],
    });
}

// Popups are built with DOM nodes: names and addresses are never parsed as HTML.
function popup(m, mapEl) {
    const box = document.createElement('div');
    box.className = 'ob-geo-popup';
    if (m.photo) {
        const img = document.createElement('img');
        img.src = m.photo;
        img.alt = '';
        img.onerror = () => { img.hidden = true; };
        box.appendChild(img);
    }
    const title = document.createElement('strong');
    title.textContent = m.title;
    box.appendChild(title);
    (m.lines || []).forEach((line) => {
        const small = document.createElement('small');
        small.textContent = line;
        box.appendChild(small);
    });
    if (m.kind === 'home' || m.kind === 'shared') {
        const kind = document.createElement('small');
        kind.className = 'text-muted';
        kind.textContent = mapEl.dataset[m.kind === 'shared' ? 'kindShared' : 'kindHome'];
        box.appendChild(kind);
    }
    const clear = document.createElement('div');
    clear.className = 'clearfix';
    box.appendChild(clear);
    if (m.url) {
        const link = document.createElement('a');
        link.href = m.url;
        const icon = document.createElement('i');
        icon.className = 'fas fa-external-link-alt me-1';
        icon.setAttribute('aria-hidden', 'true');
        link.append(icon, document.createTextNode(mapEl.dataset.open));
        box.appendChild(link);
    }
    return box;
}

document.addEventListener('DOMContentLoaded', () => {
    const mapEl = document.getElementById('geoMap');
    if (!mapEl) return;

    const markers = JSON.parse(mapEl.dataset.markers || '[]');
    const cfg = JSON.parse(mapEl.dataset.config || 'null') || {};
    let center = cfg.center || [46.5, 2.5]; // centre of France
    let zoom = cfg.zoom || 6;
    const world = mapEl.hasAttribute('data-world');
    if (world) {
        center = [20, 0];
        zoom = 2;
    } else if (markers.length > 0) {
        center = [markers[0].lat, markers[0].lng];
        zoom = cfg.zoomFit || 8;
    }

    // The world map stays one world: no endless sideways panning, no zooming out past it.
    const worldBounds = [[-85, -180], [85, 180]];
    const map = L.map(mapEl, world ? { maxBounds: worldBounds, maxBoundsViscosity: 1, worldCopyJump: false } : {}).setView(center, zoom);
    if (world) {
        // Whole zoom levels (fractional ones show tile seams): the one whose world best fits the frame's
        // width. A frame a little wider than the world shows the edges of the next copy, never grey.
        const fill = Math.max(1, Math.round(Math.log2(mapEl.clientWidth / 256)));
        map.setMinZoom(fill);
        map.setView(center, fill);
    }
    if (world) leafletWorldBase(L, map); else leafletBase(L, map); // map sources of Configuration ▸ Localisation

    // Figurines stand above pins: a live position is what one looks for.
    markers.forEach((m) => {
        L.marker([m.lat, m.lng], { icon: pin(m.kind), title: m.title, alt: m.title, zIndexOffset: m.kind === 'shared' ? 500 : 0 })
            .addTo(map).bindPopup(popup(m, mapEl));
    });

    if (world) import('./ob-world-outlines.js').then((m) => m.drawOutlines(L, map, markers));

    if (!world && markers.length > 1) {
        map.fitBounds(L.latLngBounds(markers.map((m) => [m.lat, m.lng])), { padding: [30, 30] });
    }
});
