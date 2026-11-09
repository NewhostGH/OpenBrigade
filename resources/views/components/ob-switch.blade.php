{{--
    ob-switch: physical rocker switch with a pilot lamp, for on / off settings
    (control panels: Fonctionnalités, Options, Sécurité). A real checkbox with
    role="switch": forms, keyboard (Space) and screen readers work as usual.

    Props
    ─────
    name     string        Field name.
    label    string        Visible label, right of the switch.
    checked  bool          On.
    value    string        Value sent when on (default "1").
    id       string|null   Input id (default: generated).
    hint     string|null   Small line under the label.
    Other attributes (class, data-*, disabled, form, onchange…) go to the input.
--}}
@props(['name', 'label', 'checked' => false, 'value' => '1', 'id' => null, 'hint' => null])

@php $id = $id ?? 'sw_'.\Illuminate\Support\Str::slug($name, '_').'_'.substr(md5($name.$value.$label), 0, 5); @endphp

<span class="ob-rocker">
    <input type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes->class(['ob-rocker-input']) }}>
    <label class="ob-rocker-body" for="{{ $id }}">
        <span class="ob-rocker-plate" aria-hidden="true"><span class="ob-rocker-key"></span></span>
        <span class="ob-rocker-lamp" aria-hidden="true"></span>
        <span class="ob-rocker-text">
            <span class="ob-rocker-label">{{ $label }}</span>
            @if ($hint)<span class="ob-rocker-hint">{{ $hint }}</span>@endif
        </span>
    </label>
</span>
