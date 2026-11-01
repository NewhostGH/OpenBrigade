@php
    $stats ??= null;
    $consumables ??= ['lines' => collect(), 'canManage' => false, 'choices' => ['stocks' => collect(), 'types' => collect()]];
@endphp
{{-- ── Section: Statistiques (#123) ─────────────────────────────────── --}}
@if ($stats !== null)
    <div id="section-statistiques" data-evt-section data-nav-icon="fas fa-chart-bar" data-nav-label="{{ __('event.section_stats') }}" class="ob-widget-card mb-3">
        <div class="ob-widget-card-header">
            <div class="ob-widget-card-title"><i class="fas fa-chart-bar"></i> {{ __('event.section_stats') }}</div>
        </div>
        <div class="ob-widget-card-body p-3">
            @if ($stats['canEnter'])
                <form method="POST" action="{{ route('event.statistics.save', $event->E_CODE) }}" class="row g-2 align-items-end">
                    @csrf @method('PUT')
                    <p class="text-muted mb-1" style="font-size:var(--font-size-xs);">{{ __('event.stats_help') }}</p>
                    @foreach ($stats['fields'] as $f)
                        <div class="col-6 col-md-3">
                            <label class="form-label form-label-sm" for="stat{{ $f['num'] }}">{{ $f['label'] }}</label>
                            <input type="number" min="0" max="32767" id="stat{{ $f['num'] }}" name="stats[{{ $f['num'] }}]" value="{{ $f['value'] }}" class="form-control form-control-sm">
                        </div>
                    @endforeach
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
                    </div>
                </form>
            @elseif (collect($stats['fields'])->whereNotNull('value')->isEmpty())
                <p class="ob-widget-empty mb-0">{{ __('event.stats_none') }}</p>
            @else
                <ul class="list-unstyled mb-0" style="font-size:var(--font-size-sm);">
                    @foreach ($stats['fields'] as $f)
                        @if ($f['value'] !== null)<li><span class="ob-badge ob-badge-archive me-1">{{ $f['value'] }}</span>{{ $f['label'] }}</li>@endif
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif

{{-- ── Section: Consommables (#123) ─────────────────────────────────── --}}
<div id="section-consommables" data-evt-section data-nav-icon="fas fa-pills" data-nav-label="{{ __('event.section_consumables') }}" data-nav-badge="{{ count($consumables['lines']) ?: '' }}" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title"><i class="fas fa-pills"></i> {{ __('event.section_consumables') }}
            @if (count($consumables['lines']) > 0)<span class="ob-badge ob-badge-archive ms-1">{{ count($consumables['lines']) }}</span>@endif
        </div>
    </div>
    <div class="ob-widget-card-body p-0">
        @if ($consumables['canManage'])
            <form method="POST" action="{{ route('event.consumable.store', $event->E_CODE) }}" class="d-flex flex-wrap gap-2 align-items-end p-3 border-bottom">
                @csrf
                <div class="flex-grow-1">
                    <label class="form-label form-label-sm" for="consumableSource">{{ __('event.consumable_source') }}</label>
                    <select name="source" id="consumableSource" class="form-select form-select-sm" required>
                        <option value="">{{ __('event.form_choose') }}</option>
                        @if ($consumables['choices']['stocks']->isNotEmpty())
                            <optgroup label="{{ __('event.consumable_from_stock') }}">
                                @foreach ($consumables['choices']['stocks'] as $c)
                                    <option value="stock:{{ $c->C_ID }}">{{ $c->TC_DESCRIPTION }}{{ $c->C_DESCRIPTION ? ' - ' . $c->C_DESCRIPTION : '' }} ({{ $c->S_CODE }}, {{ __('event.consumable_left', ['count' => $c->C_NOMBRE]) }}){{ $c->C_DATE_PEREMPTION ? ' · ' . \Carbon\Carbon::parse($c->C_DATE_PEREMPTION)->format('d/m/Y') : '' }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                        <optgroup label="{{ __('event.consumable_type_only') }}">
                            @foreach ($consumables['choices']['types'] as $t)
                                <option value="type:{{ $t->TC_ID }}">{{ $t->TC_DESCRIPTION }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>
                <div style="width:100px;">
                    <label class="form-label form-label-sm" for="consumableQty">{{ __('event.consumable_quantity') }}</label>
                    <input type="number" name="quantity" id="consumableQty" value="1" min="1" max="99999" class="form-control form-control-sm" required>
                </div>
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>{{ __('event.consumable_add') }}</button>
            </form>
        @endif
        @if (count($consumables['lines']) === 0)
            <p class="ob-widget-empty p-3 mb-0">{{ __('event.consumables_empty') }}</p>
        @else
            <table class="table table-sm table-hover mb-0 align-middle" style="font-size:var(--font-size-sm);">
                <thead style="background:var(--table-header-bg);color:var(--table-header-text)">
                    <tr>
                        <th>{{ __('event.consumable_col_type') }}</th>
                        <th>{{ __('event.consumable_col_stock') }}</th>
                        <th>{{ __('event.consumable_col_date') }}</th>
                        <th class="text-center" style="width:110px;">{{ __('event.consumable_quantity') }}</th>
                        @if ($consumables['canManage'])<th style="width:50px;"></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($consumables['lines'] as $l)
                        <tr>
                            <td class="fw-semibold">{{ $l->TC_DESCRIPTION }}
                                @if ((int) $l->E_CODE !== (int) $event->E_CODE)<span class="ob-badge ob-badge-archive ms-1">{{ __('event.consumable_reinforcement') }}</span>@endif
                            </td>
                            <td>{{ (int) $l->C_ID > 0 ? trim(($l->C_DESCRIPTION ?? '') . ' ' . ($l->S_CODE ? '(' . $l->S_CODE . ')' : '')) : __('event.consumable_no_stock') }}</td>
                            <td>{{ $l->EC_DATE_CONSO ? \Carbon\Carbon::parse($l->EC_DATE_CONSO)->format('d/m/Y') : __('common.empty_value') }}</td>
                            <td class="text-center">
                                @if ($consumables['canManage'])
                                    <form method="POST" action="{{ route('event.consumable.update', [$event->E_CODE, $l->EC_ID]) }}">
                                        @csrf @method('PATCH')
                                        <input type="number" name="quantity" value="{{ $l->EC_NOMBRE }}" min="0" max="99999" class="form-control form-control-sm text-center d-inline-block" style="width:80px;" onchange="this.form.submit()" aria-label="{{ __('event.consumable_quantity') }}">
                                    </form>
                                @else
                                    {{ $l->EC_NOMBRE }}
                                @endif
                            </td>
                            @if ($consumables['canManage'])
                                <td class="text-end pe-2">
                                    <form method="POST" action="{{ route('event.consumable.destroy', [$event->E_CODE, $l->EC_ID]) }}" data-confirm="{{ __('event.consumable_remove_confirm') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" aria-label="{{ __('common.delete') }}"><i class="fas fa-trash"></i></button>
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
