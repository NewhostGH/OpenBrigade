<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

namespace App\View\Components;

use App\Services\FeatureService;
use App\Services\SectionScopeService;
use App\Support\Typography;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Section dropdown, scoped by SectionScopeService: the user only ever sees
 * sections inside their visible set (memberships + descendants, narrowed by
 * the navbar switcher). Renders nothing when the multi_site feature is off.
 *
 * Filter usage (with an "all" option, submits on change):
 *   <x-ob-section-select :selected="$sectionId" all-label="Toutes sections" :auto-submit="true" />
 *
 * Form usage (required field, no "all" option):
 *   <x-ob-section-select name="P_SECTION" :selected="$current" required
 *                        class="@error('P_SECTION') is-invalid @enderror" />
 *
 * Extra HTML attributes (id, class, data-*) pass through to the <select>.
 */
class ObSectionSelect extends Component
{
    /** Depth → option background, mirroring the section tree indent colours. */
    private const DEPTH_BG = ['#FFCC33', '#FFFF99', '#B7D8FB', '#D4F1C0', '#F0E6FF'];

    public bool $multiSite;

    public ?int $selected;

    /** @var array<int,array{id:int,label:string,style:string}> */
    public array $options = [];

    public function __construct(
        SectionScopeService $scope,
        FeatureService $features,
        public string $name = 'section',
        int|string|null $selected = null,
        public ?string $allLabel = null,
        public bool $autoSubmit = false,
        public bool $required = false,
    ) {
        $this->multiSite = $features->isEnabled('multi_site');
        $this->selected = ($selected !== null && $selected !== '') ? (int) $selected : null;

        if (! $this->multiSite) {
            return;
        }

        // Always offer the full base set (memberships + descendants, or every
        // section for a super-admin). The navbar choice is a view filter, not a
        // cap on which section may be picked, so it must not hide ancestors
        // (e.g. the root section) from this dropdown.
        foreach ($scope->options(ignoreChosen: true) as $opt) {
            $label = (string) $opt['S_CODE'];
            if ($opt['S_DESCRIPTION']) {
                $label .= ($label !== '' ? Typography::dash() : '').Str::limit($opt['S_DESCRIPTION'], 22);
            }

            $this->options[] = [
                'id' => $opt['S_ID'],
                'label' => $label,
                'style' => sprintf(
                    'padding-left:%srem; background:%s;',
                    round(1.2 + $opt['depth'] * 0.5, 1),
                    self::DEPTH_BG[min($opt['depth'], count(self::DEPTH_BG) - 1)]
                ),
            ];
        }
    }

    public function render(): View
    {
        return view('components.ob-section-select');
    }
}
