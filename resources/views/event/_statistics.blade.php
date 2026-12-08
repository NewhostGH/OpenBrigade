@php
    $stats ??= null;
@endphp
{{-- ── Section: Statistiques (#123) ─────────────────────────────────── --}}
@if ($stats !== null)
    <div id="section-statistiques" class="ob-widget-card mb-3">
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
