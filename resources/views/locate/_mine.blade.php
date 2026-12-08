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
{{-- Mon compte ▸ Position (#122): the member's open location requests, each one can be withdrawn. --}}
<section class="ob-slip p-3">
    <h2 class="h5 mb-3"><i class="fas fa-map-marker-alt me-2" aria-hidden="true"></i>{{ __('locate.mine_title') }}</h2>
    @forelse ($shares as $s)
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-bottom">
            <div>
                <div class="fw-semibold">{{ __('locate.page_window', ['from' => \Illuminate\Support\Carbon::parse($s->starts_at)->format('d/m/Y H:i'), 'to' => \Illuminate\Support\Carbon::parse($s->ends_at)->format('d/m/Y H:i')]) }}</div>
                <div class="small text-muted">
                    {{ __('locate.mine_by', ['name' => trim($s->asker_first.' '.mb_strtoupper((string) $s->asker_last))]) }}
                    · {{ __('locate.mine_state_'.$s->state) }}@if ($s->reason) · {{ $s->reason }}@endif
                </div>
            </div>
            <form method="POST" action="{{ route('personnel.location-requests.withdraw', [$personnel, $s->id]) }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('locate.withdraw') }}</button>
            </form>
        </div>
    @empty
        <p class="text-muted mb-0">{{ __('locate.mine_empty') }}</p>
    @endforelse
</section>
