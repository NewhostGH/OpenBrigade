{{-- Theme choice in the user menu: saved on the server, applied at once (UI migration plan §4). --}}
<li><hr class="dropdown-divider"></li>
<li><h6 class="dropdown-header">{{ __('nav.theme') }}</h6></li>
<li class="px-2">
    <div class="btn-group btn-group-sm w-100 ob-theme-picker" role="group" aria-label="{{ __('nav.theme') }}" data-url="{{ route('preferences.ui') }}">
        @foreach (['auto' => 'circle-half-stroke', 'transition' => 'sun', 'nuit' => 'moon'] as $theme => $icon)
            <button type="button" class="btn btn-outline-secondary {{ ($themePref ?? 'auto') === $theme ? 'active' : '' }}" data-theme-choice="{{ $theme }}"
                    aria-pressed="{{ ($themePref ?? 'auto') === $theme ? 'true' : 'false' }}">
                <i class="fas fa-{{ $icon }} me-1" aria-hidden="true"></i>{{ __('nav.theme_'.$theme) }}
            </button>
        @endforeach
    </div>
</li>
