{{-- One entry of the activity "Notifier" menu (event/show). --}}
<i class="fas fa-{{ $item['icon'] }} me-2"></i>{{ __('event.notify_'.$action) }}
@if ($item['flag'])
    <span class="ob-badge ob-badge-actif ms-1">{{ __('event.notify_already_sent') }}</span>
@endif
<div class="text-muted text-wrap" style="font-size:var(--font-size-xs);">
    {{ $item['enabled'] ? __('event.notify_'.$action.'_hint') : $item['unavailable'] }}
</div>
