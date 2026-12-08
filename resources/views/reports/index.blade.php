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

@include('reports._tabs', ['active' => 'reports'])

@php
    $folderUrl = fn (array $q) => route('reports.index', $q).'#dossier';
    $mayBulletin = auth()->user()->hasPermission(44);
@endphp

{{-- The filing cabinet: one steel drawer per theme; inside, a blank form per subject and the saved reports. --}}
<div class="mx-3 mt-3 noprint">
    <div class="ob-cab ob-cab-steel" data-ob-cab data-store="obReportCab" data-open="{{ json_encode($opened || $bulletin ? [$bulletin ? 'activites' : $drawer] : []) }}" aria-label="{{ __('reports.cabinet') }}">
        @foreach ($drawers as $theme => $d)
            <section class="ob-cab-unit" data-cab-unit="{{ $theme }}">
                <div class="ob-cab-tray"><div class="ob-cab-tray-in"><div class="ob-cab-pane">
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
                </div></div></div>
                <div class="ob-cab-front" role="button" tabindex="0" data-cab-toggle="{{ $theme }}" aria-expanded="false">
                    <span class="ob-cab-tag">{{ __('reports.drawers.'.$theme) }}@if ($d['count'] > 0)<span class="ob-cab-n">{{ $d['count'] }}</span>@endif</span>
                    <span class="ob-cab-handle" aria-hidden="true"></span>
                </div>
            </section>
        @endforeach
    </div>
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
                <span class="ob-ls-out noprint" role="group" aria-label="{{ __('reports.export') }}">
                    @foreach (['xls' => 'fa-file-excel', 'csv' => 'fa-file-csv', 'pdf' => 'fa-file-pdf'] as $format => $icon)
                        <a class="ob-ls-tab ob-ls-out-tab" href="{{ route('reports.export', ['format' => $format] + $query) }}"
                           title="{{ __('reports.export_'.$format) }}" aria-label="{{ __('reports.export_'.$format) }}">
                            <i class="fas {{ $icon }}" aria-hidden="true"></i>
                            <span aria-hidden="true">{{ strtoupper($format) }}</span>
                        </a>
                    @endforeach
                </span>
                <a class="ob-rdossier-close noprint" href="{{ route('reports.index') }}" title="{{ __('reports.close_folder') }}" aria-label="{{ __('reports.close_folder') }}"><i class="fas fa-xmark" aria-hidden="true"></i></a>
            </header>
            <div class="ob-rdossier-sheet">
            <form method="GET" action="{{ route('reports.index') }}" id="reportForm" class="noprint">
                <input type="hidden" name="show" value="1">
                <input type="hidden" name="subject" value="{{ $def['subject'] }}">
                @if ($current)<input type="hidden" name="report" value="{{ $current->id }}">@endif
                <p class="text-muted" style="font-size:var(--font-size-xs);">{{ __('reports.intro') }}</p>

                <div class="row g-2 mb-3">
                    @foreach ([0, 1] as $g)
                        <div class="col-md-4">
                            <label class="form-label form-label-sm" for="group{{ $g }}">{{ __('reports.group') }}{{ $g ? ' (2)' : '' }}</label>
                            <select class="form-select form-select-sm" id="group{{ $g }}" name="group[]">
                                <option value="">{{ __('reports.group_none') }}</option>
                                @foreach ($groupable as $key => $c)
                                    <option value="{{ $key }}" @selected(($def['group'][$g] ?? null) === $key)>{{ __($c['label']) }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>

                <fieldset class="mb-3" @if ($grouped) hidden @endif data-columns>
                    <legend class="form-label form-label-sm fw-semibold mb-1">{{ __('reports.columns') }}</legend>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach ($subject['columns'] as $key => $c)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="columns[]" value="{{ $key }}" id="col_{{ $key }}" @checked(in_array($key, $def['columns'], true))>
                                <label class="form-check-label" for="col_{{ $key }}" style="font-size:var(--font-size-sm);">{{ __($c['label']) }}</label>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                @if ($summable !== [])
                    <fieldset class="mb-3" @if (! $grouped) hidden @endif data-sums>
                        <legend class="form-label form-label-sm fw-semibold mb-1">{{ __('reports.sums') }}</legend>
                        <p class="text-muted mb-1" style="font-size:var(--font-size-xs);">{{ __('reports.group_hint') }}</p>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach ($summable as $key => $c)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="sums[]" value="{{ $key }}" id="sum_{{ $key }}" @checked(in_array($key, $def['sums'], true))>
                                    <label class="form-check-label" for="sum_{{ $key }}" style="font-size:var(--font-size-sm);">{{ __($c['label']) }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <div class="fw-semibold form-label-sm mb-1">{{ __('reports.filters') }}</div>
                <div class="row g-2 align-items-end mb-3">
                    @if (! empty($sectionOptions))
                        <div class="col-md-3">
                            <label class="form-label form-label-sm" for="fSection">{{ __('reports.section') }}</label>
                            <select class="form-select form-select-sm" id="fSection" name="filters[section]">
                                <option value="">{{ __('reports.all_sections') }}</option>
                                @foreach ($sectionOptions as $o)
                                    <option value="{{ $o['S_ID'] }}" @selected((int) ($f['section'] ?? -1) === (int) $o['S_ID'])>{{ str_repeat('· ', $o['depth']) }}{{ $o['S_CODE'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto form-check mb-1 ms-2">
                            <input class="form-check-input" type="checkbox" id="fSub" name="filters[sub]" value="1" @checked(($f['sub'] ?? '1') === '1')>
                            <label class="form-check-label" for="fSub" style="font-size:var(--font-size-sm);">{{ __('reports.sub') }}</label>
                        </div>
                    @endif
                    @if (count($subject['sections']) > 1)
                        <div class="col-md-2">
                            <label class="form-label form-label-sm" for="fScope">{{ __('reports.scope') }}</label>
                            <select class="form-select form-select-sm" id="fScope" name="filters[scope]">
                                @foreach (array_keys($subject['sections']) as $scope)
                                    <option value="{{ $scope }}" @selected($f['scope'] === $scope)>{{ __('reports.scopes.'.$scope) }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if ($subject['date'] !== null)
                        <div class="col-auto">
                            <label class="form-label form-label-sm" for="fFrom">{{ __('reports.from') }}</label>
                            <input type="date" class="form-control form-control-sm" id="fFrom" name="filters[from]" value="{{ $f['from'] ?? '' }}">
                        </div>
                        <div class="col-auto">
                            <label class="form-label form-label-sm" for="fTo">{{ __('reports.to') }}</label>
                            <input type="date" class="form-control form-control-sm" id="fTo" name="filters[to]" value="{{ $f['to'] ?? '' }}">
                        </div>
                    @endif
                    @foreach ($subject['filters'] as $name => $filter)
                        <div class="col-md-2">
                            <label class="form-label form-label-sm" for="f_{{ $name }}">{{ __($filter['label']) }}</label>
                            <select class="form-select form-select-sm" id="f_{{ $name }}" name="filters[{{ $name }}]">
                                @if (! isset($filter['default']))<option value="">{{ __('reports.any') }}</option>@endif
                                @foreach (($filter['options'])() as $value => $label)
                                    <option value="{{ $value }}" @selected(($f[$name] ?? null) === (string) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap gap-2 align-items-end">
                    <div>
                        <label class="form-label form-label-sm" for="sort">{{ __('reports.sort') }}</label>
                        <select class="form-select form-select-sm" id="sort" name="sort">
                            @if ($grouped)
                                @foreach ($def['group'] as $key)<option value="{{ $key }}" @selected($def['sort'] === $key)>{{ __($subject['columns'][$key]['label']) }}</option>@endforeach
                                <option value="_count" @selected($def['sort'] === '_count')>{{ __('reports.count') }}</option>
                                @foreach ($def['sums'] as $key)<option value="{{ $key }}" @selected($def['sort'] === $key)>{{ __($subject['columns'][$key]['label']) }}</option>@endforeach
                            @else
                                @foreach ($def['columns'] as $key)<option value="{{ $key }}" @selected($def['sort'] === $key)>{{ __($subject['columns'][$key]['label']) }}</option>@endforeach
                            @endif
                        </select>
                    </div>
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="dir" name="dir" value="desc" @checked($def['dir'] === 'desc')>
                        <label class="form-check-label" for="dir" style="font-size:var(--font-size-sm);">{{ __('reports.sort_desc') }}</label>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search me-1"></i>{{ __('reports.show') }}</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print me-1"></i>{{ __('reports.print') }}</button>
                    <button type="button" class="btn btn-sm btn-outline-success ms-auto" data-bs-toggle="modal" data-bs-target="#saveReport"><i class="fas fa-bookmark me-1"></i>{{ __('reports.save') }}</button>
                </div>
            </form>

            @if ($result !== null)
                <hr class="noprint">
                <p class="text-muted" style="font-size:var(--font-size-sm);">
                    {{ __('reports.subjects.'.$def['subject']) }} · {{ trans_choice('reports.rows', count($result['rows']), ['count' => count($result['rows'])]) }}
                </p>
                @if ($result['truncated'])
                    <div class="alert alert-warning py-2" style="font-size:var(--font-size-sm);">{{ __('reports.truncated', ['max' => \App\Services\ReportBuilderService::MAX_ROWS]) }}</div>
                @endif
                @if ($result['rows'] === [])
                    <p class="text-muted mb-0">{{ __('reports.empty') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle" style="font-size:var(--font-size-sm);">
                            <thead>
                                <tr>
                                    @foreach ($result['columns'] as $c)
                                        <th class="{{ in_array($c['type'], ['int', 'number'], true) ? 'text-end' : '' }} text-nowrap">{{ $c['label'] }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($result['rows'] as $row)
                                    <tr>
                                        @foreach ($result['columns'] as $c)
                                            <td class="{{ in_array($c['type'], ['int', 'number'], true) ? 'text-end' : '' }}">{{ $service->format($row[$c['key']] ?? null, $c['type']) }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                            @if ($result['totals'] !== [])
                                <tfoot>
                                    <tr class="fw-semibold">
                                        @foreach ($result['columns'] as $c)
                                            <td class="text-end">{{ $loop->first && ! isset($result['totals'][$c['key']]) ? __('reports.total') : (isset($result['totals'][$c['key']]) ? $service->format($result['totals'][$c['key']], 'number') : '') }}</td>
                                        @endforeach
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                @endif
            @endif
            </div>
        </section>
    @else
        <p class="ob-rdesk-hint">{{ __('reports.desk_hint') }}</p>
    @endif
</div>

{{-- Save --}}
<div class="modal fade" id="saveReport" tabindex="-1" aria-labelledby="saveReportTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('reports.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="definition" value="{{ json_encode($def) }}">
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
<script>
    // With a grouping, the report shows groups and sums instead of columns.
    (function () {
        var form = document.getElementById('reportForm');
        if (!form) { return; }
        var sync = function () {
            var grouped = Array.from(form.querySelectorAll('select[name="group[]"]')).some(function (s) { return s.value !== ''; });
            var cols = form.querySelector('[data-columns]');
            var sums = form.querySelector('[data-sums]');
            if (cols) { cols.hidden = grouped; }
            if (sums) { sums.hidden = !grouped; }
        };
        form.addEventListener('change', function (e) { if (e.target.name === 'group[]') { sync(); } });
    })();
</script>
@endpush
