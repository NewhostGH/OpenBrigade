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
@php
    $fsLabels = [ // i18n-ignore
        'ATTV' => ['label' => __('dashboard.expenses.status_waiting'),   'class' => 'ob-dash-badge-warning'], // i18n-ignore
        'VAL'  => ['label' => __('dashboard.expenses.status_approved'),  'class' => 'ob-dash-badge-info'], // i18n-ignore
        'VAL1' => ['label' => __('dashboard.expenses.status_approved1'), 'class' => 'ob-dash-badge-info'], // i18n-ignore
        'VAL2' => ['label' => __('dashboard.expenses.status_approved2'), 'class' => 'ob-dash-badge-info'], // i18n-ignore
    ];
@endphp

@if (!empty($expenses['rows']))
<x-ob-card :title="__('dashboard.expenses.title')" icon="receipt">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('expense.index') }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
{{-- i18n-ignore --}}
    @foreach ($expenses['rows'] as $row)
        @php
            $fs = $fsLabels[$row->FS_CODE] ?? ['label' => $row->FS_CODE, 'class' => 'ob-dash-badge-warning']; // i18n-ignore
        @endphp
        <div class="ob-dash-alert-item-row">
            <div class="ob-dash-alert-item-info">
                @if ($expenses['isManager'])
                    <div class="ob-dash-alert-item-label">
                        {{ $row->P_NOM }} {{ $row->P_PRENOM }}
                    </div>
                @endif
                <div class="ob-dash-alert-item-sub">
                                <a href="{{ route('expense.show', $row->NF_ID) }}"
                       style="color:inherit">{{ __('dashboard.expenses.note_ref', ['id' => $row->NF_ID]) }}</a>
                    ·
                    @if(!empty($row->NF_CREATE_DATE))
                        {{ \Carbon\Carbon::parse($row->NF_CREATE_DATE)->format('d-m-Y') }}
                    @endif
                    @if(!empty($row->TOTAL_AMOUNT))
                        · {{ \App\Support\Money::format($row->TOTAL_AMOUNT) }}
                    @endif
                </div>
            </div>
            <span class="ob-dash-alert-badge {{ $fs['class'] }}">{{ $fs['label'] }}</span>
        </div>
    @endforeach
</x-ob-card>
@else
<x-ob-card :title="__('dashboard.expenses.title')" icon="receipt">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('expense.index') }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    <p class="ob-widget-empty">{{ __('dashboard.expenses.empty') }}</p>
</x-ob-card>
@endif
