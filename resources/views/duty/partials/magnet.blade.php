{{--
    One name magnet of a duty board.
    $person ['id', 'name' => 'NOM Prénom'] · $from place it sits on (DutyBoardController kinds)
    $can   whether the viewer may move it · $role optional role printed above the name
--}}
@php
    $parts = preg_split('/\s+/u', trim($person['name']));
    $first = count($parts) > 1 ? array_pop($parts) : '';
    $short = ($first !== '' ? mb_substr($first, 0, 1).'. ' : '').implode(' ', $parts);
    $label = ($role ?? null) ? $role.' · '.$person['name'] : $person['name'];
@endphp
@if ($can)
    <button type="button" class="ob-magnet" draggable="true" data-person="{{ $person['id'] }}" data-from="{{ json_encode($from) }}"
            title="{{ $label }}">@if ($role ?? null)<span class="ob-magnet-role">{{ $role }}</span>@endif<span class="ob-magnet-name">{{ $short }}</span><span class="visually-hidden"> ({{ $person['name'] }})</span></button>
@else
    <span class="ob-magnet ob-magnet-fixed" title="{{ $label }}">@if ($role ?? null)<span class="ob-magnet-role">{{ $role }}</span>@endif<span class="ob-magnet-name">{{ $short }}</span></span>
@endif
