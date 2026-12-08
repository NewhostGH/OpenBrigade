{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
{{--
    ob-map-sources: the map sources (Configuration ▸ Localisation) as JSON for the map scripts,
    once per page (js/ob-map-sources.js reads it). Put it next to any map.
--}}
@once
<script type="application/json" data-ob-map-sources>@json(app(\App\Services\MapSourceService::class)->clientConfig())</script>
@endonce
