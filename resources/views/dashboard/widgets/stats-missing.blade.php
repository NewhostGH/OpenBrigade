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
@if (!empty($missingStats['rows']))
<x-ob-card :title="__('dashboard.stats_missing.title')" icon="chart-bar">
    @foreach ($missingStats['rows'] as $row)
        <div class="ob-dash-alert-item-row">
            <div class="ob-dash-alert-item-info">
                <div class="ob-dash-alert-item-label">
                    <a href="{{ route('event.show', $row->E_CODE) }}"
                       style="color:inherit">{{ $row->E_LIBELLE }}</a>
                </div>
                <div class="ob-dash-alert-item-sub">
                    {{ $row->TE_LIBELLE }}
                    @if($row->E_LIEU) · {{ $row->E_LIEU }}@endif
                    · {{ $row->FORMDATE }}
                </div>
            </div>
            <span class="ob-dash-alert-badge ob-dash-badge-warning">{{ $row->TERMINE_DEPUIS }} j</span>
        </div>
    @endforeach
</x-ob-card>
@endif
