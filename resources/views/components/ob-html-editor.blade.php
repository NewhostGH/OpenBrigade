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
    ob-html-editor: TipTap rich-text editor posting HTML in a hidden field.
    Needs resources/js/ob-notification-editor.js on the page.

    Props
    ─────
    name    string  Form field.
    value   string  Initial HTML.
    height  int     Minimum height in px (default 260).
--}}

@props(['name', 'value' => '', 'height' => 260, 'label' => null])

<div class="ob-mail-editor border rounded" data-ob-editor data-label="{{ $label ?? __('components.editor_label') }}">
    <div class="ob-mail-editor-toolbar d-flex flex-wrap gap-1 p-1 border-bottom" role="toolbar">
        @foreach ([
            ['bold', 'bold'], ['italic', 'italic'], ['underline', 'underline'], ['strike', 'strikethrough'], '|',
            ['h2', 'heading'], ['h3', 'font'], '|',
            ['bullet', 'list-ul'], ['ordered', 'list-ol'], ['quote', 'quote-right'], '|',
            ['left', 'align-left'], ['center', 'align-center'], ['right', 'align-right'], '|',
            ['link', 'link'], ['image', 'image'], ['hr', 'minus'], '|',
            ['undo', 'undo'], ['redo', 'redo'], ['source', 'code'],
        ] as $button)
            @if ($button === '|')
                <span class="vr mx-1"></span>
            @else
                <button type="button" class="btn btn-sm btn-light" data-cmd="{{ $button[0] }}"
                        title="{{ __('notification.ed_'.$button[0]) }}" aria-label="{{ __('notification.ed_'.$button[0]) }}">
                    <i class="fas fa-{{ $button[1] }}"></i>
                </button>
            @endif
        @endforeach
        <input type="color" class="form-control form-control-color form-control-sm" data-cmd="color" value="#2B2350"
               title="{{ __('notification.ed_color') }}" aria-label="{{ __('notification.ed_color') }}" style="width:2.2rem;">
    </div>
    <div class="ob-mail-editor-content p-2" data-editor-content style="min-height:{{ $height }}px;"></div>
    <textarea class="form-control border-0 font-monospace d-none" data-editor-source rows="12" style="font-size:var(--font-size-xs);" aria-label="{{ __('notification.ed_source') }}"></textarea>
    <textarea name="{{ $name }}" class="d-none" data-editor-input>{{ $value }}</textarea>
</div>
