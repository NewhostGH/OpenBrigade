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
{{-- ── Section: Main courante ──────────────────────────────────────────── --}}
@if($eventLog->isNotEmpty() || auth()->user()->hasPermission(15))
<div id="section-log" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title">
            <i class="fas fa-clipboard-list"></i> {{ __('event.section_log') }}
            @if($eventLog->isNotEmpty())
                <span class="badge bg-secondary ms-1">{{ $eventLog->count() }}</span>
            @endif
        </div>
        @if(auth()->user()->hasPermission(15))
        <button type="button" class="btn btn-sm btn-outline-secondary"
                data-bs-toggle="modal" data-bs-target="#addLogModal">
            <i class="fas fa-plus me-1"></i> {{ __('common.add') }}
        </button>
        @endif
    </div>
    <div class="ob-widget-card-body p-0">
        @if($eventLog->isEmpty())
            <p class="text-muted px-3 py-2 mb-0" style="font-size:var(--font-size-sm)">{{ __('event.log_empty') }}</p>
        @else
        <table class="table table-sm table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:120px">{{ __('event.th_debut') }}</th>
                    <th style="width:130px">{{ __('event.th_type') }}</th>
                    <th>{{ __('event.th_titre') }}</th>
                    <th style="width:130px">{{ __('event.th_auteur') }}</th>
                    @if(auth()->user()->hasPermission(15))
                    <th style="width:60px"></th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($eventLog as $log)
                <tr @if($log->EL_IMPORTANT) class="table-warning" @endif>
                    <td style="font-size:var(--font-size-sm);white-space:nowrap">
                        {{ $log->EL_DEBUT ? \Carbon\Carbon::parse($log->EL_DEBUT)->format('d/m H:i') : __('common.empty_value') }}
                        @if($log->EL_IMPORTANT)
                            <i class="fas fa-exclamation-circle text-danger ms-1" title="{{ __('event.log_important_title') }}"></i>
                        @endif
                    </td>
                    <td style="font-size:var(--font-size-sm)">
                        {{ $log->TEL_DESCRIPTION ?? $log->TEL_CODE ?? __('common.empty_value') }}
                    </td>
                    <td style="font-size:var(--font-size-sm)">
                        @if($log->TEL_CODE === 'I')
                            @if ($victimsAllowed ?? false)
                                <button type="button" class="btn btn-link p-0 fw-semibold align-baseline" data-desk-open="victims"
                                        data-desk-src="{{ route('event.show', [$event->E_CODE, 'tab' => 'victims', 'modal' => 'edit-intervention', 'item' => $log->EL_ID]) }}">{{ $log->EL_TITLE ?: __('victim.intervention') }}</button>
                            @else
                                <span class="fw-semibold">{{ $log->EL_TITLE ?: __('victim.intervention') }}</span>
                            @endif
                        @elseif($log->EL_TITLE)
                            <span class="fw-semibold">{{ $log->EL_TITLE }}</span>
                        @endif
                        @if($log->EL_COMMENTAIRE)
                            @if($log->EL_TITLE)<br>@endif
                            <span class="ob-log-comment">{{ $log->EL_COMMENTAIRE }}</span>
                        @endif
                    </td>
                    <td style="font-size:var(--font-size-sm)">
                        {{ $log->P_PRENOM ? $log->P_PRENOM.' '.$log->P_NOM : __('common.empty_value') }}
                    </td>
                    @if(auth()->user()->hasPermission(15))
                    <td>
                        <button type="button" class="btn btn-xs btn-outline-secondary"
                                onclick="openEditLogModal({{ json_encode($log) }})"
                                title="{{ __('common.edit') }}"><i class="fas fa-edit"></i></button>
                        <form method="POST"
                              action="{{ route('event.log.destroy', [$event->E_CODE, $log->EL_ID]) }}"
                              class="d-inline"
                              data-confirm="{{ __('event.confirm_delete_log') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-outline-danger" title="{{ __('common.delete') }}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>
@endif
