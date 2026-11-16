@extends('layout.app')

@section('title', __('message.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('message.breadcrumb')],
]"/>

<div class="ob-toolbar mx-3 mt-3">
    <div class="ob-toolbar-title">
        <h1>{{ __('message.page_title') }}</h1>
    </div>

    {{-- Category tabs --}}
    <div class="d-flex flex-wrap gap-2 mt-2">
        <a href="{{ route('message.index', ['category' => 'consigne']) }}"
           class="btn btn-sm {{ $category === 'consigne' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="fas fa-clipboard-list me-1"></i> {{ __('message.tab_consigne') }}
        </a>
        <a href="{{ route('message.index', ['category' => 'amicale']) }}"
           class="btn btn-sm {{ $category === 'amicale' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="fas fa-newspaper me-1"></i> {{ __('message.tab_amicale') }}
        </a>
        <a href="{{ route('message.index', ['category' => 'all']) }}"
           class="btn btn-sm {{ $category === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">
            {{ __('message.tab_all') }}
        </a>
        @foreach($kinds as $k)
            <a href="{{ route('message.create', ['kind' => $k]) }}" class="btn btn-sm btn-success">
                <i class="fas fa-plus me-1"></i> {{ __('message.board_new_' . $k) }}
            </a>
        @endforeach
        @if($writer)
            <a href="{{ route('message.index', ['category' => $category, 'expired' => $showExpired ? null : 1]) }}"
               class="btn btn-sm {{ $showExpired ? 'btn-secondary' : 'btn-outline-secondary' }}">
                <i class="fas fa-history me-1"></i> {{ __('message.board_show_expired') }}
            </a>
        @endif
    </div>
</div>

<div class="mx-3 mt-3">
    @if($items->isEmpty())
        <div class="text-muted fst-italic p-3">{{ __('message.empty') }}</div>
    @else
        <div class="ob-noticeboard ob-noticeboard-stack">
        @foreach($items as $msg)
            <x-ob-note :title="$msg->M_OBJET ?: __('message.no_subject')" @class(['ob-news-note', 'is-expired' => ! $msg->current])>
                <div class="ob-news-meta">
                    <i class="fas fa-{{ $msg->TM_ICON ?: ($msg->M_TYPE === 'consigne' ? 'clipboard-list' : 'newspaper') }} fa-sm" aria-hidden="true"></i>
                    {{ $msg->author ?? __('common.empty_value') }}
                    @if($msg->S_CODE) · {{ $msg->S_CODE }} @endif
                    &mdash;
                    {{ $msg->M_DATE ? \Carbon\Carbon::parse($msg->M_DATE)->locale('fr')->isoFormat('D MMM YYYY') : '' }}
                    @if((int) $msg->M_DUREE > 0)
                        ({{ __('message.board_until', ['date' => \Carbon\Carbon::parse($msg->M_DATE)->addDays((int) $msg->M_DUREE)->format('d/m/Y')]) }})
                    @endif
                    @if((int) $msg->TM_ID === 2)<x-ob-stamp>{{ __('message.board_urgent') }}</x-ob-stamp>@endif
                    @if(! $msg->current)<span class="ob-badge ob-badge-archive ms-1">{{ __('message.board_expired') }}</span>@endif
                </div>
                @if($msg->M_TEXTE || $msg->M_FILE)
                    <div class="ob-news-body">
                        {!! \App\Support\Notifications\EmailHtmlSanitizer::clean($msg->M_TEXTE) !!}
                        @if($msg->M_FILE)
                            <div class="mt-2"><a href="{{ route('message.file', $msg->M_ID) }}"><i class="fas fa-paperclip me-1" aria-hidden="true"></i>{{ __('message.board_attachment') }} : {{ $msg->M_FILE }}</a></div>
                        @endif
                    </div>
                @endif
                @if($msg->editable)
                    <div class="ob-news-actions">
                        <a href="{{ route('message.edit', $msg->M_ID) }}" class="ob-news-btn" title="{{ __('message.board_edit') }}" aria-label="{{ __('message.board_edit') }}"><i class="fas fa-edit" aria-hidden="true"></i></a>
                        <form method="POST" action="{{ route('message.destroy', $msg->M_ID) }}" data-confirm="{{ __('message.board_delete_confirm', ['title' => $msg->M_OBJET]) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="ob-news-btn is-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
                        </form>
                    </div>
                @endif
            </x-ob-note>
        @endforeach
        </div>

        <div class="mt-2">{{ $items->links() }}</div>
    @endif
</div>

@endsection
