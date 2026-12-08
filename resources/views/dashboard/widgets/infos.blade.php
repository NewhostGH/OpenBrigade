@if (!empty($infos['consignes']))
<x-ob-card :title="__('dashboard.infos.consignes_title')" icon="bullhorn">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('duty.index') }}">
            <i class="fas fa-external-link-alt"></i>
        </a>
    </x-slot:actions>
    @foreach ($infos['consignes'] as $msg)
        <div class="ob-dash-info-row">
            <div class="ob-dash-info-date">{{ $msg->FORMDATE }}</div>
            <div class="ob-dash-info-content">
                <div class="ob-dash-info-title">
                    <i class="far fa-circle" style="color:{{ $msg->TM_COLOR ?? '#666' }}"></i>
                    {{ $msg->M_OBJET }}
                </div>
                <div class="ob-dash-info-body">{!! \App\Support\Notifications\EmailHtmlSanitizer::clean($msg->M_TEXTE) !!}</div>
            </div>
        </div>
    @endforeach
</x-ob-card>
@endif

@if (!empty($infos['actualites']))
<x-ob-card :title="__('dashboard.infos.actualites_title')" icon="newspaper">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('message.index') }}">
            <i class="fas fa-external-link-alt"></i>
        </a>
    </x-slot:actions>
    @foreach ($infos['actualites'] as $msg)
        <div class="ob-dash-info-row">
            <div class="ob-dash-info-date">{{ $msg->FORMDATE }}</div>
            <div class="ob-dash-info-content">
                <div class="ob-dash-info-title">
                    <i class="far fa-circle" style="color:{{ $msg->TM_COLOR ?? '#666' }}"></i>
                    {{ $msg->M_OBJET }}
                </div>
                <div class="ob-dash-info-body">{!! \App\Support\Notifications\EmailHtmlSanitizer::clean($msg->M_TEXTE) !!}</div>
            </div>
        </div>
    @endforeach
</x-ob-card>
@endif

@if (empty($infos['consignes']) && empty($infos['actualites']))
<x-ob-card :title="__('dashboard.infos.fallback_title')" icon="newspaper">
    <p class="ob-widget-empty">{{ __('dashboard.infos.empty') }}</p>
</x-ob-card>
@endif
