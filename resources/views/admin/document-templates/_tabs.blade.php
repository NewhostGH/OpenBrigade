{{-- Paramétrage tab bar. $active: lists|conventions (Modèles de documents, diplomas included) --}}
<ul class="nav nav-tabs mx-3 mt-3">
    @if (auth()->user()->hasPermission(5))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'lists' ? 'active' : '' }}" href="{{ route('admin.references') }}">
                <i class="fas fa-list-alt me-1" aria-hidden="true"></i>{{ __('convention.templates.tab_lists') }}
            </a>
        </li>
    @endif
    @if (auth()->user()->hasPermission(14) || auth()->user()->hasPermission(54))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'conventions' ? 'active' : '' }}" href="{{ route('admin.document-templates.index') }}">
                <i class="fas fa-file-signature me-1" aria-hidden="true"></i>{{ __('convention.templates.tab_conventions') }}
            </a>
        </li>
    @endif
</ul>
