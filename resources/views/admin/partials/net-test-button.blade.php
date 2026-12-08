{{-- Test button of one outbound flow (Sécurité ▸ Réseau); the page script posts to data-url. --}}
<button type="button" class="btn btn-xs btn-outline-secondary net-test-btn" data-url="{{ $test['url'] }}" data-result="net-result-{{ $test['id'] }}">
    <i class="fas fa-plug me-1" aria-hidden="true"></i>{{ __('admin.test') }}
</button>
<div id="net-result-{{ $test['id'] }}" class="d-none mt-1"></div>
