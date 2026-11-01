{{-- Administration ▸ Modèles de documents tab bar. $active: conventions|diplomas --}}
<ul class="nav nav-tabs mx-3 mt-3">
    @if (auth()->user()->hasPermission(14))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'conventions' ? 'active' : '' }}" href="{{ route('admin.document-templates.index') }}">
                <i class="fas fa-file-signature me-1"></i>{{ __('convention.templates.tab_conventions') }}
            </a>
        </li>
    @endif
    @if (auth()->user()->hasPermission(54))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'diplomas' ? 'active' : '' }}" href="{{ route('admin.diplomas') }}">
                <i class="fas fa-certificate me-1"></i>{{ __('convention.templates.tab_diplomas') }}
            </a>
        </li>
    @endif
</ul>
