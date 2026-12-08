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
{{-- Replacement requests still waiting; « Demander un remplacement » opens the request slip in a modal (event/show, #replacementModal). --}}
<div id="section-remplacements" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title"><i class="fas fa-hourglass-half" aria-hidden="true"></i> {{ __('event.desk_replacement_waiting') }}</div>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#replacementModal" data-ob-url="modal=add-replacement">
            <i class="fas fa-exchange-alt me-1" aria-hidden="true"></i><span>{{ __('replacement.new') }}</span>
        </button>
    </div>
    <div class="ob-widget-card-body p-0">
        @if (($deskReplacements ?? collect())->isEmpty())
            <p class="ob-widget-empty p-3 mb-0">{{ __('event.desk_replacement_none') }}</p>
        @else
            <table class="table table-sm align-middle mb-0" style="font-size:var(--font-size-sm);">
                <thead>
                    <tr>
                        <th>{{ __('event.desk_replacement_who') }}</th>
                        <th>{{ __('event.desk_replacement_by') }}</th>
                        <th>{{ __('event.desk_replacement_slot') }}</th>
                        <th>{{ __('event.desk_replacement_asked') }}</th>
                        <th>{{ __('event.desk_replacement_state') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($deskReplacements as $rq)
                        <tr>
                            <td>{{ $rq->replaced_first }} {{ mb_strtoupper((string) $rq->replaced) }}</td>
                            <td>{{ $rq->substitute ? $rq->substitute_first.' '.mb_strtoupper($rq->substitute) : __('event.desk_replacement_nobody') }}</td>
                            <td>
                                @if ($rq->EH_DATE_DEBUT)
                                    {{ \Carbon\Carbon::parse($rq->EH_DATE_DEBUT)->locale('fr')->isoFormat('ddd D MMM') }} {{ substr((string) $rq->EH_DEBUT, 0, 5) }}-{{ substr((string) $rq->EH_FIN, 0, 5) }}
                                @endif
                            </td>
                            <td>{{ $rq->REQUEST_DATE ? \Carbon\Carbon::parse($rq->REQUEST_DATE)->format('d/m H:i') : '' }}</td>
                            <td>{{ $rq->ACCEPTED ? __('event.desk_replacement_accepted') : __('event.desk_replacement_pending') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
