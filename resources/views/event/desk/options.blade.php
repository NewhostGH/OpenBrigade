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
{{-- ── Section: Options d'inscription ──────────────────────────────── --}}
@if($eventOptions->isNotEmpty() || auth()->user()->hasPermission(15))
<div id="section-options" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title">
            <i class="fas fa-sliders-h"></i> {{ __('event.section_options') }}
            @if($eventOptions->isNotEmpty())
                <span class="ob-badge ob-badge-archive ms-1">{{ $eventOptions->count() }}</span>
            @endif
        </div>
        @if(auth()->user()->hasPermission(15) && !$event->E_CLOSED && !$event->E_CANCELED)
            <div class="d-flex gap-1">
                <button type="button" class="btn btn-sm btn-outline-secondary"
                        data-bs-toggle="modal" data-bs-target="#addOptionGroupModal">
                    <i class="fas fa-layer-group me-1"></i> {{ __('event.btn_add_group') }}
                </button>
                <button type="button" class="btn btn-sm btn-success"
                        data-bs-toggle="modal" data-bs-target="#addOptionModal">
                    <i class="fas fa-plus me-1"></i> {{ __('event.btn_add_option') }}
                </button>
            </div>
        @endif
    </div>
    <div class="ob-widget-card-body p-0">
        @if($eventOptions->isEmpty())
            <p class="ob-widget-empty p-3">{{ __('event.options_empty') }}</p>
        @else
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead style="background:var(--ob-header-solid);color:var(--ob-header-text)">
                    <tr>
                        <th>{{ __('event.th_nom') }}</th>
                        <th>{{ __('event.th_groupe') }}</th>
                        <th>{{ __('event.th_type') }}</th>
                        <th class="text-center" style="width:70px">{{ __('event.th_reponses') }}</th>
                        @if(auth()->user()->hasPermission(15))<th style="width:80px"></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($eventOptions as $opt)
                    <tr>
                        <td style="font-size:var(--font-size-sm)">
                            <strong>{{ $opt->EO_TITLE }}</strong>
                            @if($opt->EO_COMMENT)
                                <br><span class="text-muted" style="font-size:0.8em">{{ $opt->EO_COMMENT }}</span>
                            @endif
                            @if($opt->EO_TYPE === 'dropdown' && $opt->dropdown_choices->isNotEmpty())
                                <br>
                                @foreach($opt->dropdown_choices->skip(1) as $dc)
                                    <span class="ob-badge ob-badge-info me-1" style="font-size:0.75em">{{ $dc->EOD_TEXTE }}</span>
                                @endforeach
                            @endif
                        </td>
                        <td style="font-size:var(--font-size-sm)">{{ $opt->EOG_TITLE ?? __('common.empty_value') }}</td>
                        <td style="font-size:var(--font-size-sm)">
                            @php $typeLabels = ['checkbox'=>__('event.opt_type_checkbox'),'text'=>__('event.opt_type_text'),'textnum'=>__('event.opt_type_textnum'),'dropdown'=>__('event.opt_type_dropdown'),'date'=>__('event.opt_type_date'),'hour'=>__('event.opt_type_hour')]; @endphp
                            <span class="ob-badge ob-badge-secondary">{{ $typeLabels[$opt->EO_TYPE] ?? $opt->EO_TYPE }}</span>
                        </td>
                        <td class="text-center">
                            <span class="ob-badge ob-badge-archive">{{ $opt->response_count }}</span>
                        </td>
                        @if(auth()->user()->hasPermission(15))
                        <td class="text-center">
                            <div class="d-flex gap-1 justify-content-center">
                                <button type="button" class="btn btn-xs btn-light"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editOptionModal-{{ $opt->EO_ID }}"
                                        title="{{ __('common.edit') }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                @if(!$event->E_CLOSED && !$event->E_CANCELED)
                                <form method="POST"
                                      action="{{ route('event.option.destroy', [$event->E_CODE, $opt->EO_ID]) }}"
                                      data-confirm="{{ __('event.confirm_delete_option') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-light text-danger" title="{{ __('common.delete') }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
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

{{-- ── Section: Groupes d'options ─────────────────────────────────── --}}
@if($optionGroups->isNotEmpty() && auth()->user()->hasPermission(15))
<div id="section-option-groups" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title">
            <i class="fas fa-layer-group"></i> {{ __('event.section_option_groups') }}
            <span class="ob-badge ob-badge-archive ms-1">{{ $optionGroups->count() }}</span>
        </div>
    </div>
    <div class="ob-widget-card-body p-0">
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead style="background:var(--ob-header-solid);color:var(--ob-header-text)">
                <tr>
                    <th>{{ __('event.th_group_name') }}</th>
                    <th class="text-center" style="width:70px">{{ __('event.th_order') }}</th>
                    <th style="width:100px"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($optionGroups as $grp)
                <tr>
                    <td style="font-size:var(--font-size-sm)">{{ $grp->EOG_TITLE }}</td>
                    <td class="text-center" style="font-size:var(--font-size-sm)">{{ $grp->EOG_ORDER }}</td>
                    <td class="text-center">
                        <div class="d-flex gap-1 justify-content-center">
                            <button type="button" class="btn btn-xs btn-light"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editGroupModal-{{ $grp->EOG_ID }}"
                                    title="{{ __('common.edit') }}">
                                <i class="fas fa-edit"></i>
                            </button>
                            @if(!$event->E_CLOSED && !$event->E_CANCELED)
                            <form method="POST"
                                  action="{{ route('event.option-group.destroy', [$event->E_CODE, $grp->EOG_ID]) }}"
                                  data-confirm="{{ __('event.confirm_delete_group') }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-light text-danger" title="{{ __('common.delete') }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
