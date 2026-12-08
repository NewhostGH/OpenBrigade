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

namespace App\Http\Controllers;

use App\Models\ObFeature;
use App\Services\FeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeatureController extends Controller
{
    public function index(): View
    {
        $features = app(FeatureService::class)->all()->groupBy('group');

        $groups = [
            'logistique' => ['label' => 'Logistique',     'icon' => 'boxes'],
            'personnel' => ['label' => 'Personnel & RH', 'icon' => 'users'],
            'planning' => ['label' => 'Planning',       'icon' => 'calendar-alt'],
            'operations' => ['label' => __('messages.feature.operations'),     'icon' => 'ambulance'],
            'finances' => ['label' => 'Finances',       'icon' => 'euro-sign'],
            'geographie' => ['label' => __('messages.feature.geographie'),     'icon' => 'map'],
            'systeme' => ['label' => __('messages.feature.systeme'),        'icon' => 'cog'],
        ];

        return view('admin.features', compact('features', 'groups'));
    }

    public function toggle(Request $request, ObFeature $feature): RedirectResponse
    {
        $enabled = $request->boolean('enabled');

        app(FeatureService::class)->setEnabled($feature, $enabled);

        return redirect()->back()
            ->with('success', __('messages.feature.fonctionnalite_mise_jour'));
    }
}
