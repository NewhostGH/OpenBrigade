{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
@extends('layout.app')

@section('title', __('message.title') . ' | ' . config('app.name'))

@section('content')

<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="[['label' => __('message.breadcrumb')]]">
    @foreach($kinds as $k)
        <a href="{{ route('news.index', ['modal' => 'add', 'kind' => $k]) }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i><span>{{ __('message.board_new_' . $k) }}</span>
        </a>
    @endforeach
    @if($writer)
        <a href="{{ route('news.index', ['tab' => \App\Http\Controllers\MessageController::tabOf($category), 'expired' => $showExpired ? null : 1]) }}"
           class="btn btn-sm {{ $showExpired ? 'btn-secondary' : 'btn-light' }}" @if ($showExpired) aria-pressed="true" @endif>
            <i class="fas fa-history me-1" aria-hidden="true"></i><span>{{ __('message.board_show_expired') }}</span>
        </a>
    @endif
</x-ob-pagebar>

<ul class="nav nav-tabs mb-3">
    @foreach (['consigne' => ['clipboard-list', 'tab_consigne', 'instructions'], 'amicale' => ['newspaper', 'tab_amicale', 'news'], 'all' => ['th-list', 'tab_all', 'all']] as $key => [$icon, $label, $tab])
        <li class="nav-item">
            <a class="nav-link {{ $category === $key ? 'active' : '' }}" @if ($category === $key) aria-current="page" @endif
               href="{{ route('news.index', ['tab' => $tab]) }}"><i class="fas fa-{{ $icon }} me-1" aria-hidden="true"></i>{{ __('message.'.$label) }}</a>
        </li>
    @endforeach
</ul>
</div>

<div class="mx-3 mt-3">
    @if($items->isEmpty())
        <x-ob-card :title="__('message.' . ($category === 'consigne' ? 'tab_consigne' : ($category === 'amicale' ? 'tab_amicale' : 'tab_all')))" icon="thumbtack" class="ob-dash-cork" body-class="ob-dash-cork-body">
            <p class="ob-widget-empty mb-0">{{ __('message.empty') }}</p>
        </x-ob-card>
    @else
        <x-ob-card :title="__('message.' . ($category === 'consigne' ? 'tab_consigne' : ($category === 'amicale' ? 'tab_amicale' : 'tab_all')))" icon="thumbtack" class="ob-dash-cork" body-class="ob-dash-cork-body">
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
                        <a href="{{ route('news.index', ['modal' => 'edit', 'item' => $msg->M_ID]) }}" class="ob-news-btn" title="{{ __('message.board_edit') }}" aria-label="{{ __('message.board_edit') }}"><i class="fas fa-edit" aria-hidden="true"></i></a>
                        <form method="POST" action="{{ route('message.destroy', $msg->M_ID) }}" data-confirm="{{ __('message.board_delete_confirm', ['title' => $msg->M_OBJET]) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="ob-news-btn is-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
                        </form>
                    </div>
                @endif
            </x-ob-note>
        @endforeach
        </div>
        </x-ob-card>

        <div class="mt-2">{{ $items->links() }}</div>
    @endif
</div>

@endsection
