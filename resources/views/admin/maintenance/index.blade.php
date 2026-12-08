@extends('layout.app')

@section('title', 'Maintenance | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('admin.maintenance.title')],
]"/>

<script>
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('ob-setting-row-toggle')) {
            e.target.closest('form').submit();
        }
    });
</script>

<div class="mx-3 mt-3">
    @include('admin.maintenance._tabs', ['active' => 'maintenance'])

    {{-- Maintenance settings (hidden configuration rows rendered here) --}}
    <x-ob-card class="mb-3" :title="__('admin.maintenance.settings_section')" icon="toggle-on" body-class="table-responsive">
        <table class="table table-sm mb-0 align-middle">
            <tbody>
                @include('admin.partials.setting-toggle', [
                    's' => $maintSettings->get('maintenance_mode'),
                    'label' => 'admin.maintenance.setting_mode',
                    'hint' => 'admin.maintenance.setting_mode_hint',
                    'default' => '0',
                    'back' => 'maintenance',
                ])
                @php($text = $maintSettings->get('maintenance_text'))
                <tr>
                    <td class="ps-3" style="width:40%;vertical-align:top;font-size:var(--font-size-sm);">
                        {{ __('admin.maintenance.setting_text') }}
                        <div class="text-muted" style="font-size:var(--font-size-xs);">{{ __('admin.maintenance.setting_text_hint') }}</div>
                    </td>
                    <td style="vertical-align:middle;">
                        @if ($text)
                            <form method="POST" action="{{ route('admin.settings.save', $text->ID) }}" class="d-flex align-items-start gap-2">
                                @csrf @method('PATCH')
                                <input type="hidden" name="_back" value="maintenance">
                                <textarea name="VALUE" rows="3" class="form-control form-control-sm" style="min-width:280px;">{{ $text->VALUE }}</textarea>
                                <button type="submit" class="btn btn-sm btn-outline-primary" title="{{ __('common.save') }}" aria-label="{{ __('common.save') }}"><i class="fas fa-save"></i></button>
                            </form>
                        @else
                            <span class="text-muted">{{ __('common.empty_value') }}</span>
                        @endif
                    </td>
                </tr>
                @include('admin.partials.setting-toggle', [
                    's' => $maintSettings->get('auto_optimize'),
                    'label' => 'admin.maintenance.setting_optimize',
                    'hint' => 'admin.maintenance.setting_optimize_hint',
                    'default' => '0',
                    'back' => 'maintenance',
                ])
            </tbody>
        </table>
    </x-ob-card>

    {{-- Actions --}}
    <div class="ob-widget-card mb-3">
        <div class="ob-widget-card-header">
            <div class="ob-widget-card-title"><i class="fas fa-bolt me-2"></i>{{ __('admin.maintenance.actions_section') }}</div>
        </div>
        <div class="p-3 d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.maintenance.clear-caches') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-broom me-1"></i> {{ __('admin.maintenance.btn_clear_caches') }}
                </button>
            </form>
            <form method="POST" action="{{ route('admin.maintenance.optimize-db') }}"
                  data-confirm="{{ __('admin.maintenance.confirm_optimize') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-database me-1"></i> {{ __('admin.maintenance.btn_optimize') }}
                </button>
            </form>
            <form method="POST" action="{{ route('admin.maintenance.prune-logs') }}"
                  data-confirm="{{ __('admin.maintenance.confirm_prune') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-scissors me-1"></i> {{ __('admin.maintenance.btn_prune_logs') }}
                </button>
            </form>
        </div>
        <div class="text-muted px-3 pb-3" style="font-size:var(--font-size-xs);">
            {{ __('admin.maintenance.actions_hint') }}
        </div>
    </div>

    {{-- System info --}}
    <x-ob-card class="mb-3" :title="__('admin.maintenance.system_section')" icon="server" body-class="table-responsive">
        <table class="table table-sm mb-0">
            <tbody>
                <tr>
                    <td style="width:35%;font-size:var(--font-size-sm);" class="fw-semibold">{{ __('admin.maintenance.row_app_version') }}</td>
                    <td><span class="ob-badge ob-badge-int">{{ $appVersion }}</span>
                        @if (($codeVersion ?? $appVersion) !== $appVersion)
                            <span class="ms-2 text-warning" style="font-size:var(--font-size-xs);"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('admin.maintenance.code_version', ['version' => $codeVersion]) }}</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="font-size:var(--font-size-sm);" class="fw-semibold">{{ __('admin.maintenance.row_laravel') }}</td>
                    <td style="font-size:var(--font-size-sm);">{{ $laravelVersion }}</td>
                </tr>
                <tr>
                    <td style="font-size:var(--font-size-sm);" class="fw-semibold">{{ __('admin.maintenance.row_php') }}</td>
                    <td style="font-size:var(--font-size-sm);">{{ $phpVersion }}</td>
                </tr>
                <tr>
                    <td style="font-size:var(--font-size-sm);" class="fw-semibold">{{ __('admin.maintenance.row_db') }}</td>
                    <td style="font-size:var(--font-size-sm);">{{ $dbVersion }}</td>
                </tr>
                <tr>
                    <td style="font-size:var(--font-size-sm);" class="fw-semibold">{{ __('admin.maintenance.row_env') }}</td>
                    <td><span class="ob-badge {{ $env === 'production' ? 'ob-badge-bloqued' : 'ob-badge-ext' }}">{{ $env }}</span></td>
                </tr>
                <tr>
                    <td style="font-size:var(--font-size-sm);" class="fw-semibold">{{ __('admin.maintenance.row_debug') }}</td>
                    <td>
                        <span class="ob-badge {{ $debugMode === 'Activé' ? 'ob-badge-bloqued' : 'ob-badge-int' }}">
                            {{ $debugMode }}
                        </span>
                        @if($debugMode === 'Activé')
                            <span class="ms-2 text-danger" style="font-size:var(--font-size-xs);">
                                <i class="fas fa-exclamation-triangle me-1"></i>{{ __('admin.maintenance.debug_warn') }}
                            </span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </x-ob-card>

    {{-- Migration status --}}
    <div class="ob-widget-card mb-3">
        <div class="ob-widget-card-header">
            <div class="ob-widget-card-title"><i class="fas fa-database me-2"></i>{{ __('admin.maintenance.migration_section') }}</div>
            <div class="ob-widget-card-actions" style="font-size:var(--font-size-xs);color:var(--ob-muted);">
                {!! __('admin.maintenance.migration_hint') !!}
            </div>
        </div>
        @if(($pending ?? 0) > 0)
            <form method="POST" action="{{ route('admin.maintenance.migrate') }}" class="d-flex flex-wrap align-items-center gap-3 p-3 border-bottom"
                  data-confirm="{{ __('admin.maintenance.migrate_confirm') }}">
                @csrf
                <span class="text-danger fw-semibold" style="font-size:var(--font-size-sm);">{{ trans_choice('admin.maintenance.migrate_pending', $pending, ['count' => $pending]) }}</span>
                <div class="form-check mb-0">
                    <input type="hidden" name="backup" value="0">
                    <input type="checkbox" class="form-check-input" name="backup" value="1" id="migrateBackup" checked>
                    <label class="form-check-label" for="migrateBackup" style="font-size:var(--font-size-sm);">{{ __('admin.maintenance.migrate_backup') }}</label>
                </div>
                <button type="submit" class="btn btn-sm btn-primary ms-auto"><i class="fas fa-play me-1"></i>{{ __('admin.maintenance.migrate_run') }}</button>
            </form>
        @endif
        @if(empty($status))
            <div class="p-3 text-muted" style="font-size:var(--font-size-sm);">
                {{ __('admin.maintenance.migration_unavail') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width:80px;">{{ __('admin.maintenance.col_status') }}</th>
                            <th>{{ __('admin.maintenance.col_migration') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($status as $m)
                        <tr>
                            <td class="align-middle">
                                @if($m['ran'])
                                    <span class="ob-badge ob-badge-int"><i class="fas fa-check me-1"></i>{{ __('admin.maintenance.status_ran') }}</span>
                                @else
                                    <span class="ob-badge ob-badge-bloqued"><i class="fas fa-clock me-1"></i>{{ __('admin.maintenance.status_pending') }}</span>
                                @endif
                            </td>
                            <td class="align-middle font-monospace" style="font-size:var(--font-size-xs);">
                                {{ $m['name'] }}
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Telemetry (legacy push_monitor.php / "Envoyer feedback") --}}
    @php($last = $telemetry->last())
    <x-ob-card class="mb-3" :title="__('admin.maintenance.telemetry_section')" icon="chart-line" body-class="p-0">
        <table class="table table-sm mb-0 align-middle">
            <tbody>
                @include('admin.partials.setting-toggle', [
                    's' => $maintSettings->get('ameliorations'),
                    'label' => 'admin.maintenance.telemetry_optin',
                    'hint' => 'admin.maintenance.telemetry_optin_hint',
                    'default' => '0',
                    'back' => 'maintenance',
                ])
                <tr>
                    <td class="ps-3" style="width:40%;font-size:var(--font-size-sm);">{{ __('admin.maintenance.telemetry_endpoint') }}</td>
                    <td class="font-monospace" style="font-size:var(--font-size-sm);">{{ $telemetry->endpoint() ?: __('common.empty_value') }}</td>
                </tr>
                <tr>
                    <td class="ps-3" style="font-size:var(--font-size-sm);">{{ __('admin.maintenance.telemetry_last') }}</td>
                    <td style="font-size:var(--font-size-sm);">
                        @if ($last)
                            {{ \Carbon\Carbon::parse($last['at'])->format('d/m/Y H:i') }}
                            <span class="ob-badge {{ $last['ok'] ? 'ob-badge-actif' : 'ob-badge-bloqued' }} ms-1">{{ __($last['ok'] ? 'admin.maintenance.telemetry_ok' : 'admin.maintenance.telemetry_ko') }}</span>
                        @else
                            {{ __('admin.maintenance.telemetry_never') }}
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="ps-3" style="vertical-align:top;font-size:var(--font-size-sm);">
                        {{ __('admin.maintenance.telemetry_payload') }}
                        <div class="text-muted" style="font-size:var(--font-size-xs);">{{ __('admin.maintenance.telemetry_payload_hint') }}</div>
                    </td>
                    <td><pre class="mb-0 p-2 rounded" style="font-size:var(--font-size-xs);background:var(--ob-header-solid);">{{ json_encode($telemetry->payload(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></td>
                </tr>
            </tbody>
        </table>
        <div class="p-3 text-end">
            <form method="POST" action="{{ route('admin.maintenance.telemetry') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary" @disabled(! $telemetry->enabled())>
                    <i class="fas fa-paper-plane me-1"></i>{{ __('admin.maintenance.telemetry_send') }}
                </button>
            </form>
        </div>
    </x-ob-card>

    {{-- Cache / storage --}}
    <x-ob-card class="mb-3" :title="__('admin.maintenance.commands_section')" icon="broom" body-class="p-3">
        <table class="table table-sm mb-0" style="font-size:var(--font-size-sm);">
            <tbody>
                <tr>
                    <td class="font-monospace" style="width:50%;">php artisan migrate</td> {{-- i18n-ignore --}}
                    <td>{{ __('admin.maintenance.cmd_migrate') }}</td>
                </tr>
                <tr>
                    <td class="font-monospace">php artisan cache:clear</td> {{-- i18n-ignore --}}
                    <td>{{ __('admin.maintenance.cmd_cache_clear') }}</td>
                </tr>
                <tr>
                    <td class="font-monospace">php artisan view:clear</td> {{-- i18n-ignore --}}
                    <td>{{ __('admin.maintenance.cmd_view_clear') }}</td>
                </tr>
                <tr>
                    <td class="font-monospace">php artisan config:clear</td> {{-- i18n-ignore --}}
                    <td>{{ __('admin.maintenance.cmd_config_clear') }}</td>
                </tr>
                <tr>
                    <td class="font-monospace">php artisan route:clear</td> {{-- i18n-ignore --}}
                    <td>{{ __('admin.maintenance.cmd_route_clear') }}</td>
                </tr>
                <tr>
                    <td class="font-monospace">npm run build</td> {{-- i18n-ignore --}}
                    <td>{{ __('admin.maintenance.cmd_npm_build') }}</td>
                </tr>
            </tbody>
        </table>
    </x-ob-card>

</div>

@endsection
