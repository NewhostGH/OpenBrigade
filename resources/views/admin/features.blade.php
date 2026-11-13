@extends('layout.app')

@section('title', 'Fonctionnalités | ' . config('app.name'))

@push('scripts')
    <script>
        (function () {
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('.ob-feature-toggle').forEach(function (el) {
                    el.addEventListener('change', function () {
                        this.closest('form').submit();
                    });
                });
            });
        })();
    </script>
@endpush

@section('content')

    <x-ob-breadcrumb :items="[
            ['label' => __('admin.administration')], {{-- i18n-ignore --}}
            ['label' => __('admin.features.title')],
        ]" />

    <div class="px-3 px-md-4 mt-3">
        @foreach($groups as $key => $group)
            @if($features->has($key))
                <section class="ob-panel mb-3">
                    <h2 class="ob-panel-plate">
                        <i class="fas fa-{{ $group['icon'] }} me-2" aria-hidden="true"></i>{{ $group['label'] }}
                    </h2>

                    <div class="ob-panel-grid">
                        @foreach($features->get($key) as $feature)
                            <div class="ob-panel-cell">
                                <form method="POST" action="{{ route('admin.features.toggle', $feature) }}">
                                    @csrf @method('PATCH')
                                    <x-ob-switch name="enabled" :label="$feature->name" :checked="$feature->enabled"
                                        class="ob-feature-toggle" :id="'feature_'.$feature->id" />
                                </form>
                                <div class="ob-panel-meta">
                                    @if($feature->icon)
                                        <i class="fas fa-{{ $feature->icon }} me-1" aria-hidden="true"></i>
                                    @endif
                                    @if($feature->status === 'wip')
                                        <span class="ob-badge ob-badge-ext me-1"
                                            title="{{ __('admin.features.wip_title') }}">WIP</span>
                                    @endif
                                    {{ $feature->description }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach
    </div>

@endsection
