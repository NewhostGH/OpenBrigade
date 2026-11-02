@extends('layout.app')

@section('title', __('duty.title_on_call') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('duty.breadcrumb_duty'), 'url' => route('duty.index')],
    ['label' => __('duty.title_on_call')],
]"/>

@include('duty._tabs')

<div class="mx-3 mt-3">
    <x-duty-period-nav active="month" />
</div>

<div class="mx-3 mt-3">
    @include('duty.partials.roster-shifts', ['rosterShifts' => $rosterShifts ?? [], 'showDate' => true])
</div>

<div class="mx-3 d-flex flex-wrap align-items-center gap-2 gap-md-3">
    @if(auth()->user()->hasPermission(26))
        <a href="{{ route('duty.on-call.create') }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> {{ __('duty.new_on_call') }}
        </a>
    @endif
    <a href="{{ route('duty.on-call', ['month' => $prevMonth, 'year' => $prevYear]) }}"
       class="btn btn-sm btn-outline-secondary" title="{{ __('common.previous') }}" aria-label="{{ __('common.previous') }}">
        <i class="fas fa-chevron-left"></i>
    </a>
    <span class="fw-semibold" style="font-size:var(--font-size-sm)">
        {{ ucfirst($first->locale('fr')->isoFormat('MMMM YYYY')) }}
    </span>
    <a href="{{ route('duty.on-call', ['month' => $nextMonth, 'year' => $nextYear]) }}"
       class="btn btn-sm btn-outline-secondary" title="{{ __('common.next') }}" aria-label="{{ __('common.next') }}">
        <i class="fas fa-chevron-right"></i>
    </a>
    <a href="{{ route('duty.on-call.print', ['month' => $month, 'year' => $year] + request()->only('section')) }}"
       class="btn btn-sm btn-outline-secondary ms-auto" title="{{ __('duty.export_pdf_title') }}" target="_blank">
        <i class="fas fa-file-pdf me-1"></i> PDF
    </a>
    <a href="{{ route('duty.on-call.export.xls', ['month' => $month, 'year' => $year]) }}"
       class="btn btn-sm btn-outline-secondary" title="{{ __('duty.export_xls_title') }}">
        <i class="fas fa-file-excel me-1"></i> XLS
    </a>
    <a href="{{ route('duty.on-call.export.csv', ['month' => $month, 'year' => $year]) }}"
       class="btn btn-sm btn-outline-secondary" title="{{ __('duty.export_csv_title') }}">
        <i class="fas fa-file-csv me-1"></i> CSV
    </a>
</div>

<x-ob-commandbar table-id="astreintesTable" :total="$slots->total()" total-label="astreinte">
    <x-ob-table
        :columns="$columns"
        :items="$slots"
        storage-key="astreintesColsV2"
        :row-actions="[
            ['url' => '/duty/monthly/{AS_ID}/edit', 'icon' => 'fas fa-edit', 'title' => __('duty.on_call_edit')],
        ]"
        :show-select="false"
        table-id="astreintesTable"
    />
    <x-slot:pagination>{{ $slots->links() }}</x-slot:pagination>
</x-ob-commandbar>

@endsection
