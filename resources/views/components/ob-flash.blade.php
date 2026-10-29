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
