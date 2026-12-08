{{--
    ob-form-errors: Validation error summary for a form.

    Renders nothing when the bag is empty.

    Props
    ─────
    bag     string   Named error bag (default: 'default').
    first   bool     Show only the first message instead of the full list.
    inline  bool     Plain red one-liner (first message) instead of an alert box,
                     for compact forms such as matrix toolbars.
--}}

@props([
    'bag' => 'default',
    'first' => false,
    'inline' => false,
])

@php($messages = $errors->getBag($bag))

@if ($messages->any())
    @if ($inline)
        <div {{ $attributes->class(['ob-form-errors-inline', 'text-danger']) }} role="alert">{{ $messages->first() }}</div>
    @else
        <div {{ $attributes->class(['alert', 'alert-danger', 'ob-form-errors']) }} role="alert">
            @if ($first || count($messages->all()) === 1)
                {{ $messages->first() }}
            @else
                <ul>
                    @foreach ($messages->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
@endif
