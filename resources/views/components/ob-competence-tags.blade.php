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
    ob-competence-tags: A member's competences as small status badges, as built by
    CompetenceHierarchyService::eventCompetences().

    Props
    ─────
    items   array   list of ['type' => …, 'description' => …, 'status' => valid|held|expiring|expired]

    Example
    ───────
    <x-ob-competence-tags :items="$competences[$p->P_ID] ?? []" />
--}}
@props(['items' => []])
@php
    $classes = [
        'valid' => 'ob-badge-actif',
        'held' => 'ob-badge-int',
        'expiring' => 'ob-badge-ben',
        'expired' => 'ob-badge-bloqued',
    ];
@endphp
@if (! empty($items))
    <div {{ $attributes->merge(['class' => 'd-flex flex-wrap gap-1 mt-1']) }}>
        @foreach ($items as $c)
            <span class="ob-badge {{ $classes[$c['status']] ?? 'ob-badge-int' }}"
                  title="{{ $c['description'] }} ({{ __('event.competence_status_'.$c['status']) }})">{{ $c['type'] }}</span>
        @endforeach
    </div>
@endif
