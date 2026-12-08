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
{{--
    Notification e-mail document (NotificationEngine). Inline styles only:
    mail clients ignore stylesheets. $body, $layout->*_html are sanitised
    admin HTML (EmailHtmlSanitizer) with escaped tag values.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $organisation }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f7;font-family:Arial,Helvetica,sans-serif;color:#2d2d2d;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f7;">
<tr><td align="center" style="padding:24px 12px;">
    <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:6px;overflow:hidden;">
        <tr><td style="background:{{ $layout->accent_color ?: '#2B2350' }};padding:16px 24px;color:#ffffff;font-size:18px;font-weight:bold;">
            @if ($logo)
                <img src="{{ $logo }}" alt="" height="36" style="height:36px;vertical-align:middle;margin-right:10px;">
            @endif
            {{ $organisation }}
        </td></tr>
        @if (filled($layout->header_html))
            <tr><td style="padding:16px 24px 0;font-size:14px;line-height:1.5;">{!! $layout->header_html !!}</td></tr>
        @endif
        <tr><td style="padding:16px 24px;font-size:14px;line-height:1.5;">
            {!! $body !!}
            @if (filled($layout->signature_html))
                <div style="margin-top:16px;">{!! $layout->signature_html !!}</div>
            @endif
        </td></tr>
        <tr><td style="padding:12px 24px;background:#fafafa;border-top:1px solid #eeeeee;font-size:12px;color:#777777;line-height:1.4;">
            @if (filled($layout->footer_html))
                {!! $layout->footer_html !!}
            @else
                {{ __('notification.layout_default_footer', ['organisation' => $organisation]) }}
            @endif
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
