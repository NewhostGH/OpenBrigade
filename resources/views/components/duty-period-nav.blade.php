@props(['active' => 'week'])

{{-- Day / Week / Month switcher shared by the three guard views (all read the
     same astreinte data). `active` = day | week | month. On phones only the
     icons show (ob-planning.css); title keeps each label available. --}}
<div class="btn-group btn-group-sm mb-3 ob-period-nav" role="group" aria-label="{{ __('duty.breadcrumb_duty') }}">
    <a href="{{ route('duty.today') }}" title="{{ __('duty.period_day') }}"
       class="btn {{ $active === 'day' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-calendar-day me-1" aria-hidden="true"></i><span class="ob-period-label">{{ __('duty.period_day') }}</span>
    </a>
    <a href="{{ route('duty.index') }}" title="{{ __('duty.period_week') }}"
       class="btn {{ $active === 'week' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-calendar-week me-1" aria-hidden="true"></i><span class="ob-period-label">{{ __('duty.period_week') }}</span>
    </a>
    <a href="{{ route('duty.on-call') }}" title="{{ __('duty.period_month') }}"
       class="btn {{ $active === 'month' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-calendar-alt me-1" aria-hidden="true"></i><span class="ob-period-label">{{ __('duty.period_month') }}</span>
    </a>
    <a href="{{ route('duty.calendar') }}" title="{{ __('duty.period_calendar') }}"
       class="btn {{ $active === 'calendar' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-calendar me-1" aria-hidden="true"></i><span class="ob-period-label">{{ __('duty.period_calendar') }}</span>
    </a>
</div>
