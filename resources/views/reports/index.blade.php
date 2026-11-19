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
@extends('layout.app')

@section('title', __('reports.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[['label' => __('reports.title')]]"/>

@php
    $service = app(\App\Services\ReportBuilderService::class);
    $grouped = $def['group'] !== [];
    $groupable = array_filter($subject['columns'], fn ($c) => $c['group']);
    $summable = array_filter($subject['columns'], fn ($c) => $c['sum']);
    $f = $def['filters'];
    $canManage = $current !== null && $service->canManage($current, auth()->user());
@endphp

@php
    $folderUrl = fn (array $q) => route('reports.index', $q);
    $mayBulletin = auth()->user()->hasPermission(44);
@endphp

{{-- The filing cabinet: one steel drawer per theme; inside, a blank form per subject and the saved reports. --}}
<div class="mx-3 mt-3 noprint">
    <x-ob-cabinet :steel="true" store="obReportCab" :open="$opened || $bulletin ? [$bulletin ? 'activites' : $drawer] : []" :label="__('reports.cabinet')">
        @foreach ($drawers as $theme => $d)
            <x-ob-cabinet-drawer :id="$theme" :label="__('reports.drawers.'.$theme)" :count="$d['count']">
                <div class="ob-cab-pane">
                    <ul class="ob-rfolders">
                        @foreach ($d['subjects'] as $key)
                            <li @class(['ob-rfolder', 'is-blank', 'is-current' => $opened && $current === null && $def['subject'] === $key])>
                                <span class="ob-rfolder-tab">{{ __('reports.subjects.'.$key) }}</span>
                                <a class="ob-rfolder-open" href="{{ $folderUrl(['subject' => $key]) }}">
                                    <i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('reports.new_report') }}
                                </a>
                            </li>
                            @foreach ($d['reports'][$key] as $r)
                                <li @class(['ob-rfolder', 'is-current' => $current?->id === $r->id])>
                                    <span class="ob-rfolder-tab">{{ __('reports.subjects.'.$key) }}
                                        @if ($r->owner_id === null)
                                            <i class="fas fa-star ms-1" title="{{ __('reports.predefined') }}" aria-label="{{ __('reports.predefined') }}"></i>
                                        @elseif ($r->shared)
                                            <i class="fas fa-users ms-1" title="{{ __('reports.shared_badge') }}" aria-label="{{ __('reports.shared_badge') }}"></i>
                                        @endif
                                    </span>
                                    <a class="ob-rfolder-open" href="{{ $folderUrl(['report' => $r->id]) }}">{{ $r->name }}</a>
                                    @if ($service->canManage($r, auth()->user()))
                                        <span class="ob-rfolder-tools"><x-ob-delete-button :action="route('reports.destroy', $r->id)" :confirm="__('reports.delete_confirm', ['name' => $r->name])"/></span>
                                    @endif
                                </li>
                            @endforeach
                        @endforeach
                        @if ($theme === 'activites' && $mayBulletin)
                            <li @class(['ob-rfolder', 'is-current' => $bulletin])>
                                <span class="ob-rfolder-tab">{{ __('reports.subjects.activites') }} <i class="fas fa-star ms-1" title="{{ __('reports.predefined') }}" aria-label="{{ __('reports.predefined') }}"></i></span>
                                <a class="ob-rfolder-open" href="{{ $folderUrl(['bulletin' => 1]) }}" data-bulletin>{{ __('bulletin.title') }}</a>
                            </li>
                        @endif
                    </ul>
                </div>
            </x-ob-cabinet-drawer>
        @endforeach
    </x-ob-cabinet>
</div>

<div class="mx-3 mt-3" id="dossier">
    @if ($bulletin)
        {{-- Bulletin de renseignement: the period picker downloads the PDF. --}}
        <section class="ob-rdossier">
            <header class="ob-rdossier-head">
                <h2 class="ob-rdossier-tab">{{ __('bulletin.title') }}</h2>
                <a class="ob-rdossier-close noprint" href="{{ route('reports.index') }}" title="{{ __('reports.close_folder') }}" aria-label="{{ __('reports.close_folder') }}"><i class="fas fa-xmark" aria-hidden="true"></i></a>
            </header>
            <div class="ob-rdossier-sheet">
                <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('bulletin.button_hint') }}</p>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.bulletin') }}">
                        <i class="fas fa-file-pdf me-1 text-danger" aria-hidden="true"></i>{{ __('bulletin.today') }}
                    </a>
                    <x-ob-timepicker :from="now()->startOfMonth()->toDateString()" :to="now()->toDateString()" :action="route('reports.bulletin')" />
                </div>
            </div>
        </section>
    @elseif ($opened)
        {{-- The open folder: criteria on the sheet, exports as tabs on its edge. --}}
        <section class="ob-rdossier">
            <header class="ob-rdossier-head">
                <h2 class="ob-rdossier-tab">{{ $current->name ?? __('reports.subjects.'.$def['subject']).' : '.mb_strtolower(__('reports.new_report')) }}</h2>
                <a class="ob-rdossier-close noprint" href="{{ route('reports.index') }}" title="{{ __('reports.close_folder') }}" aria-label="{{ __('reports.close_folder') }}"><i class="fas fa-xmark" aria-hidden="true"></i></a>
            </header>
            <div class="ob-rdossier-sheet">
            @if ($subject['date'] !== null)
                {{-- Outside the form: the picker is a form of its own (forms do not nest). --}}
                <section class="ob-rpanel ob-rperiod noprint mb-2" aria-labelledby="rpPeriod">
                    <h3 class="ob-rpanel-title" id="rpPeriod">{{ __('reports.builder.period') }}</h3>
                    <div class="ob-rcard">
                        <x-ob-timepicker :from="$def['from'] ?? now()->subYear()->toDateString()" :to="$def['to'] ?? now()->toDateString()" :action="route('reports.index')" />
                        @if (! isset($def['from']) && ! isset($def['to']))<span class="text-muted" style="font-size:var(--font-size-xs);">{{ __('reports.builder.no_period') }}</span>@endif
                    </div>
                </section>
            @endif
            <form method="GET" action="{{ route('reports.index') }}" id="reportForm" class="ob-rbuilder noprint" data-subject-url="{{ route('reports.index', ['subject' => '__subject__']) }}#dossier">
                <input type="hidden" name="show" value="1">
                <input type="hidden" name="q" value="">
                @if ($current)<input type="hidden" name="report" value="{{ $current->id }}">@endif
                <p class="text-muted mb-2" style="font-size:var(--font-size-xs);">{{ __('reports.intro') }}</p>

                {{-- 1. Source and period --}}
                <section class="ob-rpanel" aria-labelledby="rpSource">
                    <h3 class="ob-rpanel-title" id="rpSource">{{ __('reports.builder.source') }}</h3>
                    <div class="ob-rcard">
                        <label class="visually-hidden" for="rSubject">{{ __('reports.subject') }}</label>
                        <select class="form-select form-select-sm w-auto" id="rSubject">
                            @foreach ($subjects as $key => $sub)
                                <option value="{{ $key }}" @selected($def['subject'] === $key)>{{ __('reports.subjects.'.$key) }}</option>
                            @endforeach
                        </select>
                        @if (! empty($sectionOptions))
                            <label class="visually-hidden" for="fSection">{{ __('reports.section') }}</label>
                            <select class="form-select form-select-sm w-auto" id="fSection">
                                <option value="">{{ __('reports.all_sections') }}</option>
                                @foreach ($sectionOptions as $o)
                                    <option value="{{ $o['S_ID'] }}" @selected((int) ($def['section'] ?? -1) === (int) $o['S_ID'])>{{ str_repeat('· ', $o['depth']) }}{{ $o['S_CODE'] }}</option>
                                @endforeach
                            </select>
                            <span class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="fSub" @checked(($def['sub'] ?? '1') === '1')>
                                <label class="form-check-label" for="fSub" style="font-size:var(--font-size-sm);">{{ __('reports.sub') }}</label>
                            </span>
                        @endif
                        @if (count($subject['sections']) > 1)
                            <label class="form-label-sm mb-0" for="fScope">{{ __('reports.scope') }}</label>
                            <select class="form-select form-select-sm w-auto" id="fScope">
                                @foreach (array_keys($subject['sections']) as $scope)
                                    <option value="{{ $scope }}" @selected($def['scope'] === $scope)>{{ __('reports.scopes.'.$scope) }}</option>
                                @endforeach
                            </select>
                        @endif
                        @if ($subject['filters'] !== [])<span class="w-100"></span>@endif
                        @foreach ($subject['filters'] as $name => $filter)
                            <label class="form-label-sm mb-0" for="f_{{ $name }}">{{ __($filter['label']) }}</label>
                            <select class="form-select form-select-sm w-auto" id="f_{{ $name }}" data-option="{{ $name }}">
                                @if (! isset($filter['default']))<option value="">{{ __('reports.any') }}</option>@endif
                                @foreach (($filter['options'])() as $value => $label)
                                    <option value="{{ $value }}" @selected(($def['options'][$name] ?? null) === (string) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @endforeach
                    </div>
                </section>

                {{-- 2-5. Fields, filters, grouping, sorting: rows drawn by ob-report-builder.js --}}
                <div id="obReportBuilder" class="ob-rbuilder-rows"></div>
                <script type="application/json" id="obReportBlueprint">{!! json_encode($blueprint, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

                <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search me-1" aria-hidden="true"></i>{{ __('reports.show') }}</button>
                    <button type="button" class="btn btn-sm btn-outline-success ms-auto" data-bs-toggle="modal" data-bs-target="#saveReport"><i class="fas fa-bookmark me-1" aria-hidden="true"></i>{{ __('reports.save') }}</button>
                </div>
            </form>

            @if ($result !== null)
                <hr class="noprint">
                <p class="text-muted" style="font-size:var(--font-size-sm);">
                    {{ __('reports.subjects.'.$def['subject']) }} · {{ trans_choice('reports.rows', count($result['rows']), ['count' => count($result['rows'])]) }}
                </p>
                @if ($result['truncated'])
                    <div class="alert alert-warning py-2" style="font-size:var(--font-size-sm);">{{ __('reports.truncated', ['max' => $def['limit']]) }}</div>
                @endif
                @if ($result['rows'] === [])
                    <p class="text-muted mb-0">{{ __('reports.empty') }}</p>
                @else
                    <div class="ob-rpanels" id="obReportOut" data-panel="{{ $def['panel'] }}" data-chart="{{ $chart !== null ? json_encode($chart, JSON_UNESCAPED_UNICODE) : '' }}">
                        <div class="ob-rchart" data-view="chart" hidden>
                            @if ($chart === null)<p class="text-muted mb-0">{{ __('reports.builder.no_number') }}</p>@endif
                            <div class="ob-rchart-host" role="img" aria-label="{{ __('reports.builder.chart') }}"></div>
                        </div>
                        <div class="ob-rstat" data-view="stat" hidden>
                            @if ($chart !== null)
                                <span class="ob-rstat-value">{{ $service->format($chart['values'][0] ?? 0, 'number') }}</span>
                                <span class="ob-rstat-label">{{ $chart['label'] }}</span>
                            @else
                                <p class="text-muted mb-0">{{ __('reports.builder.no_number') }}</p>
                            @endif
                        </div>
                        <div data-view="table" class="ob-rtable">
                            <span class="ob-ls-out ob-rtable-out noprint" role="group" aria-label="{{ __('reports.export') }}">
                                @foreach (['xls' => 'fa-file-excel', 'csv' => 'fa-file-csv', 'pdf' => 'fa-file-pdf'] as $format => $icon)
                                    <a class="ob-ls-tab ob-ls-out-tab" href="{{ route('reports.export', ['format' => $format] + $query) }}"
                                       title="{{ __('reports.export_'.$format) }}" aria-label="{{ __('reports.export_'.$format) }}">
                                        <i class="fas {{ $icon }}" aria-hidden="true"></i>
                                        <span aria-hidden="true">{{ strtoupper($format) }}</span>
                                    </a>
                                @endforeach
                            </span>
                            @php
                                $tableColumns = array_map(fn ($c) => ['key' => $c['key'], 'label' => $c['label'], 'type' => 'text', 'alwaysVisible' => true,
                                    'value' => fn ($row) => $service->format($row->{$c['key']} ?? null, $c['type'])], $result['columns']);
                                $tableRows = collect($result['rows'])->map(fn ($r) => (object) $r);
                            @endphp
                            <x-ob-commandbar table-id="reportTable" :total="$tableRows->count()" total-label="ligne">
                                <x-ob-table :columns="$tableColumns" :items="$tableRows" table-id="reportTable" storage-key="obReportCols" />
                            </x-ob-commandbar>
                            @if ($result['totals'] !== [])
                                <p class="ob-rtotals">
                                    <strong>{{ __('reports.total') }}</strong>
                                    @foreach ($result['columns'] as $c)
                                        @if (isset($result['totals'][$c['key']]))
                                            · {{ $c['label'] }} : {{ $service->format($result['totals'][$c['key']], 'number') }}
                                        @endif
                                    @endforeach
                                </p>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- 7. The query that ran, read-only, in the words of the report --}}
                <section class="ob-rsql noprint" aria-labelledby="rpSql">
                    <h3 class="ob-rpanel-title" id="rpSql">{{ __('reports.builder.query') }}</h3>
                    <pre class="ob-rsql-text" id="obReportSql" tabindex="0">{{ $sql }}</pre>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="obReportSqlCopy" data-done="{{ __('reports.builder.copied') }}"><i class="fas fa-copy me-1" aria-hidden="true"></i><span>{{ __('reports.builder.copy') }}</span></button>
                </section>
            @endif
            </div>
        </section>
    @else
        <p class="ob-rdesk-hint">{{ __('reports.desk_hint') }}</p>
    @endif
</div>

{{-- Save --}}
<div class="modal fade" id="saveReport" tabindex="-1" aria-labelledby="saveReportTitle" aria-hidden="true" data-ob-url="modal=save-report">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('reports.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="definition" value="{{ json_encode($def, JSON_UNESCAPED_UNICODE) }}">
            <div class="modal-header">
                <h5 class="modal-title" id="saveReportTitle">{{ __('reports.save') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="reportName">{{ __('reports.name') }}</label>
                <input type="text" class="form-control form-control-sm" id="reportName" name="name" maxlength="100" required value="{{ $canManage ? $current->name : '' }}">
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="reportShared" name="shared" value="1" @checked($canManage && $current->shared)>
                    <label class="form-check-label" for="reportShared">{{ __('reports.shared') }}</label>
                </div>
                @if ($canManage)
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="reportOverwrite" name="id" value="{{ $current->id }}" checked>
                        <label class="form-check-label" for="reportOverwrite">{{ __('reports.save') }} « {{ $current->name }} »</label>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@if ($opened && ! $bulletin)
    @vite(['resources/js/ob-report-builder.js'])
@endif
@endpush
