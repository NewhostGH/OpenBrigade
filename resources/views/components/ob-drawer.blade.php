{{--
    ob-drawer: filing drawer, hanging-folder tabs on top; the chosen folder
    slides forward (ob-objects.js). Tabs are links (one URL each) or, with
    `local`, switch panes in the page ([data-folder-pane="key"]).

    Props
    ─────
    tabs     array    [key => ['label' => …, 'url' => …?]]
    active   string   Key of the open folder.
    label    string   Text on the drawer label (front).
    local    bool     Tabs switch panes instead of loading a page.
    pressboard bool   Grey pressboard (activity dossier) instead of manila.
    Slot              The open folder's content (or every pane, when local).
--}}
@props(['tabs' => [], 'active' => null, 'label' => null, 'local' => false, 'pressboard' => false])

<div {{ $attributes->class(['ob-drawer', 'ob-dossier' => $pressboard]) }} @if ($local) data-ob-drawer @endif>
    <div class="ob-folder-tabs" role="{{ $local ? 'tablist' : 'navigation' }}">
        @foreach ($tabs as $key => $tab)
            @if ($local)
                <button type="button" class="ob-folder-tab {{ $key === $active ? 'active' : '' }}" role="tab" data-folder="{{ $key }}"
                        aria-selected="{{ $key === $active ? 'true' : 'false' }}">{{ $tab['label'] }}</button>
            @else
                <a class="ob-folder-tab {{ $key === $active ? 'active' : '' }}" href="{{ $tab['url'] }}" @if ($key === $active) aria-current="page" @endif>{{ $tab['label'] }}</a>
            @endif
        @endforeach
    </div>
    <div class="ob-folder">{{ $slot }}</div>
    @if ($label)
        <div class="ob-drawer-front" aria-hidden="true"><span class="ob-drawer-label">{{ $label }}</span><span class="ob-drawer-handle"></span></div>
    @endif
</div>
