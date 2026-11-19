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
    The activity desk: every part of the activity lies on it as an object
    drawing its real content; a click lifts it on top. Pages of their own
    (SITAC, victims, billing, replacement) open on the desk too (embed).
    Expects the variables of event/show.blade.php.
--}}
@php
    $canManage = auth()->user()->hasPermission(15);
    $horaires = $event->horaires->sortBy('EH_DATE_DEBUT')->values();
    $present = collect($participants)->filter(fn ($p) => ! $p->EP_ABSENT)->count();
    $files = isset($attachments) ? $attachments['files'] : collect();
    $initial = fn ($p) => mb_strtoupper((string) $p->P_NOM).' '.mb_substr((string) $p->P_PRENOM, 0, 1).'.';
    $tally = fn (int $n) => $n > 15 ? str_repeat('<span class="ob-tally-five"></span>', 3).'<span class="ob-tally-more">'.$n.'</span>' : str_repeat('<span class="ob-tally-five"></span>', intdiv($n, 5)).str_repeat('<span class="ob-tally-one"></span>', $n % 5);
    $docs = array_filter([
        'programme' => ['label' => __('event.tab_programme'), 'icon' => 'fa-file-signature'],
        'participants' => ['label' => __('event.tab_inscrits'), 'icon' => 'fa-clipboard-list', 'count' => count($participants)],
        'crews' => $showEquipage ? ['label' => __('event.tab_equipage'), 'icon' => 'fa-chalkboard'] : null,
        'tactical-map' => ($sitacAllowed ?? false) ? ['label' => __('sitac.title'), 'icon' => 'fa-map-marked-alt', 'embed' => route('event.show', [$event->E_CODE, 'tab' => 'tactical-map'])] : null,
        'log' => $showLog ? ['label' => __('event.tab_log'), 'icon' => 'fa-book', 'count' => $eventLog->count()] : null,
        'victims' => ($victimsAllowed ?? false) ? ['label' => __('victim.title'), 'icon' => 'fa-user-injured', 'count' => count($deskVictims ?? []), 'embed' => route('event.show', [$event->E_CODE, 'tab' => 'victims'])] : null,
        'replacements' => ($canAskReplacement ?? false) ? ['label' => __('replacement.button'), 'icon' => 'fa-exchange-alt', 'count' => count($deskReplacements ?? [])] : null,
        'resources' => ['label' => __('event.tab_moyens'), 'icon' => 'fa-key', 'count' => count($vehicules) + count($materiels)],
        'billing' => ($billingAllowed ?? false) ? ['label' => __('billing.title'), 'icon' => 'fa-file-invoice-dollar', 'embed' => route('event.show', [$event->E_CODE, 'tab' => 'billing'])] : null,
        'reinforcements' => ['label' => __('event.tab_renforts'), 'icon' => 'fa-fax', 'count' => count($renforts)],
        'summary' => $showBilan ? ['label' => __('event.tab_bilan'), 'icon' => 'fa-chart-bar'] : null,
        'options' => $showOptions ? ['label' => __('event.tab_options'), 'icon' => 'fa-sliders-h', 'count' => $eventOptions->count()] : null,
        'documents' => isset($attachments) ? ['label' => __('event.tab_documents'), 'icon' => 'fa-inbox', 'count' => $files->count()] : null,
    ]);
@endphp

<x-ob-desk :label="__('event.desk_label')">
    @foreach ($docs as $key => $doc)
        <x-ob-desk-doc :key="$key" :label="$doc['label']" :icon="$doc['icon']" :count="$doc['count'] ?? null">
            @switch($key)
                @case('programme')
                    <div class="ob-face-typed">
                        <div class="ob-face-heading">{{ __('event.desk_mission') }}</div>
                        <div><b>{{ __('event.desk_mission_object') }} :</b> {{ $event->E_LIBELLE }}</div>
                        <div><b>{{ __('event.desk_mission_place') }} :</b> {{ $event->E_LIEU ?: '…' }}</div>
                        @foreach ($horaires->take(3) as $h)
                            <div>{{ \Carbon\Carbon::parse($h->EH_DATE_DEBUT)->locale('fr')->isoFormat('ddd D MMM') }} · {{ substr((string) $h->EH_DEBUT, 0, 5) }}-{{ substr((string) $h->EH_FIN, 0, 5) }}</div>
                        @endforeach
                        @if ($horaires->count() > 3)<div>{{ __('event.desk_more', ['count' => $horaires->count() - 3]) }}</div>@endif
                        @if ($event->chef)
                            <div><b>{{ __('event.desk_mission_lead') }} :</b> {{ $event->chef->P_PRENOM }} {{ mb_strtoupper($event->chef->P_NOM) }}</div>
                        @endif
                    </div>
                    @break
                @case('participants')
                    <ol class="ob-face-roster">
                        @forelse (collect($participants)->unique('P_ID')->take(7) as $p)
                            <li @class(['ob-face-absent' => $p->EP_ABSENT])><span class="ob-face-tick">{{ $p->EP_ABSENT ? '✗' : '✓' }}</span>{{ $initial($p) }}</li>
                        @empty
                            <li class="ob-face-empty">{{ trans_choice('event.desk_summary_inscrits', 0) }}</li>
                        @endforelse
                    </ol>
                    @php $people = collect($participants)->unique('P_ID')->count(); @endphp
                    @if ($people > 7)<div class="ob-face-more">{{ __('event.desk_more', ['count' => $people - 7]) }}</div>@endif
                    @break
                @case('crews')
                    <div class="ob-face-magnets">
                        @forelse ($requiredPositions->take(6) as $rp)
                            <span class="ob-face-magnet">{{ $rp->label }} <b>{{ $rp->actual }}/{{ $rp->NB }}</b></span>
                        @empty
                            <span class="ob-face-marker">{{ trans_choice('event.desk_summary_postes', 0) }}</span>
                        @endforelse
                    </div>
                    @break
                @case('tactical-map')
                    <svg class="ob-face-map" viewBox="0 0 400 240" preserveAspectRatio="xMidYMid slice">
                        <path class="ob-map-river" d="M-10 170 C 60 140, 110 200, 180 165 S 300 120, 410 150" />
                        <path class="ob-map-road" d="M40 -10 L 120 120 L 260 250" />
                        <path class="ob-map-road" d="M-10 60 L 400 95" />
                        <path class="ob-map-zone" d="M170 40 L 250 30 L 280 90 L 210 115 L 160 85 Z" />
                        <rect class="ob-map-means" x="120" y="100" width="22" height="14" />
                        <rect class="ob-map-means" x="290" y="130" width="22" height="14" />
                        <path class="ob-map-action" d="M150 107 L 200 75" marker-end="url(#ob-map-arrow)" />
                        <polygon class="ob-map-pc" points="60,40 74,64 46,64" />
                        <circle class="ob-map-water" cx="330" cy="60" r="9" />
                        <defs><marker id="ob-map-arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="5" markerHeight="5" orient="auto"><path d="M0 0 L10 5 L0 10 z" class="ob-map-action-head" /></marker></defs>
                    </svg>
                    <div class="ob-face-cartouche">{{ $event->E_LIBELLE }}<br>{{ $event->E_LIEU }}</div>
                    @break
                @case('log')
                    <ul class="ob-face-lines">
                        @forelse ($eventLog->sortByDesc('EL_DEBUT')->take(5)->reverse() as $log)
                            <li @class(['ob-face-important' => $log->EL_IMPORTANT])><span class="ob-face-time">{{ \Carbon\Carbon::parse($log->EL_DEBUT)->format('H:i') }}</span> {{ \Illuminate\Support\Str::limit($log->EL_TITLE ?: (string) $log->EL_COMMENTAIRE, 40) }}</li>
                        @empty
                            <li class="ob-face-empty">{{ __('event.desk_summary_log_empty') }}</li>
                        @endforelse
                    </ul>
                    @break
                @case('victims')
                    {{-- Triage tag colour: red = vital distress or death, yellow = evacuated, green = treated on site. --}}
                    <div class="ob-face-tags">
                        @forelse (($deskVictims ?? collect())->take(4) as $v)
                            <span @class(['ob-face-tag', 'ob-face-tag-red' => $v->VI_DETRESSE_VITALE || $v->VI_DECEDE, 'ob-face-tag-yellow' => ! $v->VI_DETRESSE_VITALE && ! $v->VI_DECEDE && $v->VI_TRANSPORT, 'ob-face-tag-green' => ! $v->VI_DETRESSE_VITALE && ! $v->VI_DECEDE && ! $v->VI_TRANSPORT])>
                                <b>N° {{ $v->VI_NUMEROTATION }}</b><br>{{ \Illuminate\Support\Str::limit(mb_strtoupper((string) $v->VI_NOM), 10) }}
                            </span>
                        @empty
                            <span class="ob-face-tag">{{ __('event.desk_victim_tag') }}</span>
                        @endforelse
                    </div>
                    @break
                @case('replacements')
                    {{-- The waiting list: requests neither approved nor rejected. --}}
                    <div class="ob-face-form">
                        <div class="ob-face-heading">{{ __('event.desk_replacement_waiting') }}</div>
                        @if (($deskReplacements ?? collect())->isEmpty())
                            <div class="ob-face-empty">{{ __('event.desk_replacement_none') }}</div>
                        @else
                            <table class="ob-face-table">
                                <tr><th>{{ __('event.desk_replacement_who') }}</th><th>{{ __('event.desk_replacement_by') }}</th><th>{{ __('event.desk_replacement_slot') }}</th></tr>
                                @foreach ($deskReplacements->take(3) as $rq)
                                    <tr>
                                        <td class="ob-face-hand">{{ mb_strtoupper((string) $rq->replaced) }} {{ mb_substr((string) $rq->replaced_first, 0, 1) }}.</td>
                                        <td class="ob-face-hand">{{ $rq->substitute ? mb_strtoupper($rq->substitute) : '…' }}</td>
                                        <td class="ob-face-hand">{{ $rq->EH_DATE_DEBUT ? \Carbon\Carbon::parse($rq->EH_DATE_DEBUT)->format('d/m') : '' }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                    </div>
                    @break
                @case('resources')
                    <div class="ob-face-keys">
                        @forelse (collect($vehicules)->take(4) as $v)
                            <span class="ob-face-keytag"><x-ob-plate>{{ $v->V_IMMATRICULATION ?: $v->V_INDICATIF }}</x-ob-plate></span>
                        @empty
                            <span class="ob-face-empty">{{ __('event.desk_no_vehicle') }}</span>
                        @endforelse
                        @foreach (collect($materiels)->take(3) as $m)
                            <span class="ob-face-label">{{ \Illuminate\Support\Str::limit((string) $m->MA_MODELE, 18) }}</span>
                        @endforeach
                    </div>
                    @break
                @case('billing')
                    <div class="ob-face-invoice">
                        <div class="ob-face-heading">{{ __('event.desk_invoice') }}</div>
                        <div class="ob-face-rule"></div><div class="ob-face-rule"></div><div class="ob-face-rule"></div>
                        @if ($billingStage ?? null)
                            <span class="ob-face-stamp">{{ __('billing.stage.'.$billingStage) }}</span>
                        @endif
                    </div>
                    @break
                @case('reinforcements')
                    <div class="ob-face-telex">
                        @forelse (collect($renforts)->take(3) as $r)
                            <div>&gt; {{ \Illuminate\Support\Str::limit((string) $r->E_LIBELLE, 34) }}</div>
                        @empty
                            <div>&gt; {{ trans_choice('event.desk_summary_renforts', 0) }}</div>
                        @endforelse
                        <div>&gt; {{ __('event.desk_telex_end') }}</div>
                    </div>
                    @break
                @case('summary')
                    <table class="ob-face-tally">
                        <tr><th>{{ __('event.tab_inscrits') }}</th><td>{!! $tally(min(count($participants), 30)) !!}</td></tr>
                        <tr><th>{{ __('event.desk_present') }}</th><td>{!! $tally(min($present, 30)) !!}</td></tr>
                        <tr><th>{{ __('event.desk_vehicles') }}</th><td>{!! $tally(min(count($vehicules), 30)) !!}</td></tr>
                        <tr><th>{{ __('event.tab_log') }}</th><td>{!! $tally(min($eventLog->count(), 30)) !!}</td></tr>
                    </table>
                    @break
                @case('options')
                    <div class="ob-face-switches">
                        @forelse ($eventOptions->take(4) as $opt)
                            <span class="ob-face-switch">{{ \Illuminate\Support\Str::limit((string) $opt->EO_TITLE, 16) }}</span>
                        @empty
                            <span class="ob-face-switch ob-face-switch-off">{{ trans_choice('event.desk_summary_options', 0) }}</span>
                        @endforelse
                    </div>
                    @break
                @case('documents')
                    <div class="ob-face-stack">
                        @forelse ($files->take(3) as $f)
                            <span class="ob-face-sheet">{{ \Illuminate\Support\Str::limit((string) $f->D_NAME, 22) }}</span>
                        @empty
                            <span class="ob-face-sheet ob-face-empty">{{ trans_choice('event.desk_summary_documents', 0) }}</span>
                        @endforelse
                    </div>
                    @break
            @endswitch
        </x-ob-desk-doc>
    @endforeach

    <x-slot:panes>
        @foreach ($docs as $key => $doc)
            <x-ob-desk-pane :key="$key" :label="$doc['label']" :icon="$doc['icon']" :embed="$doc['embed'] ?? null">
                @if ($key === 'tactical-map')
                    <x-slot:head>@include('event.desk._tactical-map-head')</x-slot:head>
                @endif
                @if (! isset($doc['embed']) || view()->exists('event.desk.'.$key))
                    @include('event.desk.'.$key)
                @endif
            </x-ob-desk-pane>
        @endforeach
    </x-slot:panes>
</x-ob-desk>
