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
