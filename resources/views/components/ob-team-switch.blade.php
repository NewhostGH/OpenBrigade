{{--
    ob-team-switch: « Moi / Mon équipe » on the Mon planning pages (UI plan item 4).
    Shown only to managers; keeps the other query parameters (week, month, section).

    Props
    ─────
    team    bool   The page shows the team.
--}}
@props(['team' => false])

<nav class="nav nav-tabs" aria-label="{{ __('components.team_switch_label') }}">
    <a href="{{ request()->fullUrlWithQuery(['vue' => 'moi']) }}" class="nav-link {{ $team ? '' : 'active' }}" @unless ($team) aria-current="page" @endunless>
        <i class="fas fa-user me-1" aria-hidden="true"></i>{{ __('components.team_switch_me') }}
    </a>
    <a href="{{ request()->fullUrlWithQuery(['vue' => 'equipe']) }}" class="nav-link {{ $team ? 'active' : '' }}" @if ($team) aria-current="page" @endif>
        <i class="fas fa-users me-1" aria-hidden="true"></i>{{ __('components.team_switch_team') }}
    </a>
</nav>
