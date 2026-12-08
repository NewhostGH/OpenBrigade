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
    ob-flash: Session flash messages (success / error / warning / info).

    Rendered once by the layouts (layout.app, layout.popup): pages must not
    print session('success') themselves, or the message shows twice.
    Partials loaded outside a layout (AJAX fragments) render it directly.

    Props
    ─────
    class   string   Extra classes on each alert (e.g. 'mx-3 mt-2').
--}}

@foreach (['success', 'error', 'warning', 'info'] as $level)
    @if (session($level))
        <div {{ $attributes->class(['alert', 'alert-dismissible', 'fade', 'show', 'ob-flash', 'alert-'.($level === 'error' ? 'danger' : $level)]) }} role="alert">
            {{ session($level) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('layout.dismiss') }}"></button>
        </div>
    @endif
@endforeach
