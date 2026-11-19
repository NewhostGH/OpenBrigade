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

// A small OpenStreetMap map of one place (#60, replaces eBrigade's map.php):
// <div data-mini-map data-lat="…" data-lng="…">.
import 'leaflet/dist/leaflet.css';
import L from 'leaflet';
import { leafletBase } from './ob-map-sources';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({ iconRetinaUrl: markerIcon2x, iconUrl: markerIcon, shadowUrl: markerShadow });

document.querySelectorAll('[data-mini-map]').forEach((el) => {
    const point = [Number(el.dataset.lat), Number(el.dataset.lng)];
    const map = L.map(el, { scrollWheelZoom: false }).setView(point, 15);
    leafletBase(L, map); // map sources of Configuration ▸ Localisation
    L.marker(point).addTo(map);
});
