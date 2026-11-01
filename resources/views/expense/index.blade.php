@extends('layout.app')

@section('title', __('expense.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[['label' => __('expense.title')]]"/>

@php($badge = ['CRE' => 'ob-badge-archive', 'ATTV' => 'ob-badge-int', 'VAL' => 'ob-badge-int', 'VAL1' => 'ob-badge-int', 'VAL2' => 'ob-badge-int', 'REMB' => 'ob-badge-actif', 'REJ' => 'ob-badge-bloqued', 'ANN' => 'ob-badge-archive'])

<div class="mx-3 mt-3">
    <x-ob-card :title="__('expense.title')" icon="file-invoice">
        <x-slot:actions>
            <div class="d-flex gap-2">
                <form method="GET" action="{{ route('expense.index') }}">
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="{{ __('expense.col_status') }}">
                        <option value="">{{ __('expense.all_statuses') }}</option>
                        @foreach ($statuses as $code => $label)
                            <option value="{{ $code }}" @selected($status === $code)>{{ __('expense.status.'.$code) }}</option>
                        @endforeach
                    </select>
                </form>
                @if ($canCreate)
                    <a href="{{ route('expense.create') }}" class="btn btn-sm btn-success text-nowrap"><i class="fas fa-plus me-1"></i>{{ __('expense.new') }}</a>
                @endif
            </div>
        </x-slot:actions>

        @if ($notes->isEmpty())
            <p class="text-muted mb-0">{{ __('expense.empty') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle" style="font-size:var(--font-size-sm);">
                    <thead>
                        <tr>
                            <th>{{ __('expense.col_number') }}</th>
                            <th>{{ __('expense.col_date') }}</th>
                            <th>{{ __('expense.col_person') }}</th>
                            <th>{{ __('expense.col_section') }}</th>
                            <th>{{ __('expense.col_status') }}</th>
                            <th class="text-end">{{ __('expense.col_amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($notes as $n)
                            <tr>
                                <td><a href="{{ route('expense.show', $n->NF_ID) }}" class="fw-semibold text-decoration-none">{{ sprintf('%04d / %02d / %03d', $n->NF_CODE1, $n->NF_CODE2, $n->NF_CODE3) }}</a></td>
                                <td>{{ \Carbon\Carbon::parse($n->NF_CREATE_DATE)->format('d/m/Y') }}</td>
                                <td>{{ mb_strtoupper($n->P_NOM) }} {{ $n->P_PRENOM }}</td>
                                <td>{{ $n->S_CODE }}</td>
                                <td>
                                    <span class="ob-badge {{ $badge[$n->FS_CODE] ?? 'ob-badge-int' }}">{{ __('expense.status.'.$n->FS_CODE) }}</span>
                                    @if ($n->NF_DON)<span class="text-muted ms-1" style="font-size:var(--font-size-xs);">({{ __('expense.donation') }})</span>@endif
                                </td>
                                <td class="text-end text-nowrap">{{ number_format((float) $n->TOTAL_AMOUNT, 2, ',', ' ') }} €</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ob-card>
</div>
@endsection
