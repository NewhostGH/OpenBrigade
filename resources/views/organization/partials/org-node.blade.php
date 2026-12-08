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
@php
    $hasChildren = $node['children'] !== [];
    $folded = $hasChildren && $depth >= 1 && ! in_array($node['id'], $open, true) && $open !== [];
@endphp
<li>
    <x-ob-index :title="$node['code']" :fold="$hasChildren" :tilt="['-1deg', '0deg', '1deg'][$node['id'] % 3]">
        @if ($node['name'] !== '')
            <div>
                @if ($canOpen)
                    <a href="{{ route('organization.sections.show', $node['id']) }}">{{ $node['name'] }}</a>
                @else
                    {{ $node['name'] }}
                @endif
            </div>
        @elseif ($canOpen)
            <div><a href="{{ route('organization.sections.show', $node['id']) }}">{{ $node['code'] }}</a></div>
        @endif
        @if ($node['chief'] !== '')
            <div><i class="fas fa-user-tie" aria-hidden="true"></i> {{ $node['chief'] }}</div>
        @endif
        <div>{{ trans_choice('organization.members_count', $node['count']) }}</div>
        @if ($node['members'] !== [])
            <details class="ob-org-members">
                <summary>{{ __('organization.show_members') }}</summary>
                <ul>
                    @foreach ($node['members'] as $m)
                        <li>
                            @if ($canOpenMember)
                                <a href="{{ route('personnel.show', $m['id']) }}">{{ $m['name'] }}</a>
                            @else
                                {{ $m['name'] }}
                            @endif
                            @if ($m['role'] !== '')<small>{{ $m['role'] }}</small>@endif
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </x-ob-index>
    @if ($hasChildren)
        <ul @class(['ob-folded' => $folded])>
            @foreach ($node['children'] as $child)
                @include('organization.partials.org-node', ['node' => $child, 'depth' => $depth + 1, 'canOpen' => $canOpen, 'canOpenMember' => $canOpenMember])
            @endforeach
        </ul>
    @endif
</li>
