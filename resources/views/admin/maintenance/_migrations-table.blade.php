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
<div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th style="width:80px;">{{ __('admin.maintenance.col_status') }}</th>
                            <th>{{ __('admin.maintenance.col_migration') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $m)
                        <tr>
                            <td class="align-middle">
                                @if($m['ran'])
                                    <span class="ob-badge ob-badge-int"><i class="fas fa-check me-1"></i>{{ __('admin.maintenance.status_ran') }}</span>
                                @else
                                    <span class="ob-badge ob-badge-bloqued"><i class="fas fa-clock me-1"></i>{{ __('admin.maintenance.status_pending') }}</span>
                                @endif
                            </td>
                            <td class="align-middle font-monospace" style="font-size:var(--font-size-xs);">
                                {{ $m['name'] }}
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
