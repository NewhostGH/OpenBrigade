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
{{-- Locate a member on request (#122): text, then each link with its QR code. --}}
@component('mail::message')
{!! nl2br(e($bodyText)) !!}

@foreach ($links as $link)
<table role="presentation" width="100%" style="margin:16px 0;">
<tr>
<td style="width:150px;vertical-align:top;"><img src="{{ $message->embedData(base64_decode($link['qr']), 'qr-'.$loop->index.'.png', 'image/png') }}" width="140" height="140" alt="{{ $link['label'] }}"></td>
<td style="vertical-align:top;padding-left:12px;"><strong>{{ $link['label'] }}</strong><br><a href="{{ $link['url'] }}">{{ $link['url'] }}</a></td>
</tr>
</table>
@endforeach

@component('mail::subcopy')
{{ __('Ce message vous est adressé par :app.', ['app' => config('app.name')]) }}
@endcomponent
@endcomponent
