@use('Illuminate\Support\Str')
<x-ob-card :title="__('dashboard.duty.title')" icon="shield-alt">
    @forelse ($duty['duty'] as $p)
        <div class="ob-duty-row">
            <a href="{{ route('personnel.show', $p->P_ID) }}">
                <img src="{{ $p->avatarSrc }}" class="ob-duty-avatar"
                     onerror="this.src='{{ asset('images/autre.png') }}'">
            </a>
            <div class="ob-duty-info">
                <div class="ob-duty-name">
                    <a href="{{ route('personnel.show', $p->P_ID) }}"
                       style="color:inherit;text-decoration:none;">
                        {{ Str::ucfirst(mb_strtolower($p->P_PRENOM)) }} {{ mb_strtoupper($p->P_NOM) }}
                    </a>
                </div>
                <div class="ob-duty-role">{{ $p->GP_DESCRIPTION }} &mdash; {{ $p->S_DESCRIPTION }}</div>
            </div>
            @if (!empty($p->P_PHONE))
                <a class="ob-duty-phone" href="tel:{{ preg_replace('/\s/', '', $p->P_PHONE) }}">
                    {{ $p->P_PHONE }}
                </a>
            @endif
        </div>
    @empty
        <p class="ob-widget-empty">{{ __('dashboard.duty.empty') }}</p>
    @endforelse
</x-ob-card>
