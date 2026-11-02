@extends('layout.app')

@section('title', vocab('main_courante') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[['label' => vocab('main_courante')]]"/>

<div class="mx-3 mt-3">
    @if ($canCreate)
        <div class="d-flex justify-content-end mb-2">
            <a href="{{ route('event.create', ['type' => 'MC']) }}" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>{{ __('main_courante.new') }}</a>
        </div>
    @endif
    <x-ob-card :title="vocab('main_courante')" icon="clipboard-list" body-class="p-0">
        @if ($logs->isEmpty())
            <p class="ob-widget-empty p-3 mb-0">{{ __('main_courante.empty') }}</p>
        @else
            <table class="table table-sm table-hover align-middle mb-0" style="font-size:var(--font-size-sm);">
                <thead>
                    <tr>
                        <th>{{ __('main_courante.col_date') }}</th>
                        <th>{{ __('main_courante.col_title') }}</th>
                        <th>{{ __('main_courante.col_section') }}</th>
                        <th class="text-center">{{ __('main_courante.col_interventions') }}</th>
                        <th class="text-center">{{ __('main_courante.col_entries') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>{{ $log->d1 ? \Carbon\Carbon::parse($log->d1)->locale('fr')->isoFormat('ddd D MMM YYYY') : '' }}</td>
                            <td><a href="{{ route('event.show', $log->E_CODE) }}#section-log">{{ $log->E_LIBELLE }}</a>
                                @if ($log->E_CLOSED)<span class="ob-badge ob-badge-archive ms-1">{{ __('main_courante.closed') }}</span>@endif
                            </td>
                            <td>{{ $log->S_CODE }}</td>
                            <td class="text-center">{{ (int) $log->interventions }}</td>
                            <td class="text-center">{{ (int) $log->entries }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-ob-card>
    <div class="mt-2">{{ $logs->links() }}</div>
</div>

@endsection
