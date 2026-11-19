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
@foreach($nodes as $node)
<li>
    <a href="{{ route('organization.sections.show', $node['section']->S_ID) }}"
       class="ob-org-card{{ $node['section']->S_ID == $currentSectionId ? ' ob-org-card--current' : '' }}">
        <span class="ob-org-card__code">{{ $node['section']->S_CODE }}</span>
        @if($node['section']->S_DESCRIPTION)
            <span class="ob-org-card__name">{{ $node['section']->S_DESCRIPTION }}</span>
        @endif
        <span class="ob-org-card__count">
            {{ trans_choice('organization.node_member', $node['count'], ['count' => $node['count']]) }}
        </span>
    </a>

    @if(!empty($node['children']))
        <ul>
            @include('organization._node', [
                'nodes'            => $node['children'],
                'currentSectionId' => $currentSectionId,
            ])
        </ul>
    @endif
</li>
@endforeach
