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
    Duty roster shifts (Garde ▸ Tableau de garde) for the duty views.
    $rosterShifts: DutyRosterService::shiftsBetween() · $showDate: show the date column
--}}
@if (! empty($rosterShifts))
    <x-ob-card :title="__('duty.roster_title')" icon="th" class="mb-3">
        <x-slot:actions>
            <a href="{{ route('duty.roster') }}" class="btn btn-sm btn-light"><i class="fas fa-external-link-alt me-1"></i>{{ __('duty.roster_open_full') }}</a>
        </x-slot:actions>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0" style="font-size:var(--font-size-sm);">
                <tbody>
                    @foreach ($rosterShifts as $s)
                        @php($short = $s['required'] > 0 && $s['filled'] < $s['required'])
                        <tr>
                            @if ($showDate ?? true)
                                <td class="text-nowrap fw-semibold" style="width:8rem;">{{ ucfirst($s['start']->translatedFormat('D j M')) }}</td>
                            @endif
                            <td class="text-nowrap" style="width:14rem;">
                                <i class="fas fa-{{ $s['shift'] === 2 ? 'moon' : 'sun' }} me-1 text-muted"></i>{{ $s['type'] }}
                                <div class="text-muted" style="font-size:var(--font-size-xs);">{{ $s['start']->format('H:i') }} - {{ $s['end']->format('H:i') }}@if (! $s['published']) · {{ __('duty.roster_status_hidden') }}@endif</div>
                            </td>
                            <td style="width:6rem;">
                                <span class="ob-badge {{ $short ? 'ob-badge-bloqued' : 'ob-badge-actif' }}" @if ($short) title="{{ __('duty.roster_understaffed') }}" @endif>
                                    {{ __('duty.roster_staffing', ['filled' => $s['filled'], 'required' => $s['required'] ?: '-']) }}
                                </span>
                            </td>
                            <td>
                                @forelse ($s['people'] as $p)
                                    <a href="{{ route('personnel.show', $p['id']) }}" class="text-decoration-none">{{ $p['name'] }}</a>@if ($p['phone'])<span class="text-muted" style="font-size:var(--font-size-xs);"> {{ $p['phone'] }}</span>@endif{{ $loop->last ? '' : ',' }}
                                @empty
                                    <span class="text-muted">{{ __('duty.roster_empty_shift') }}</span>
                                @endforelse
                            </td>
                            <td class="text-end" style="width:3rem;">
                                <a href="{{ route('event.show', $s['code']) }}" class="btn btn-xs btn-light py-0 px-1" title="{{ __('duty.roster_open') }}"><i class="fas fa-external-link-alt"></i></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ob-card>
@endif
