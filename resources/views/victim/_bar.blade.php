{{-- Top bar of a victim / centre / intervention page: « Retour » first, then the page's header. --}}
@props(['title', 'icon', 'url'])
<div class="ob-widget-card mx-3 mt-3 noprint">
    <div class="ob-widget-card-header">
        <a href="{{ $url }}" class="btn btn-sm btn-outline-secondary me-2"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>{{ __('common.back') }}</a>
        <div class="ob-widget-card-title"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i> {{ $title }}</div>
    </div>
</div>
