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

use App\Services\CustomFieldService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin > Paramétrage > Champs personnalisés: defines extra fields (custom_field)
 * for an object type (CF_ENTITY, see CustomFieldService::ENTITIES; only members
 * so far). Legacy had no screen for this; rows were inserted by hand. Member
 * values live in custom_field_personnel and are edited on the member profile.
 */
class CustomFieldController extends Controller
{
    public function __construct(private readonly CustomFieldService $customFields) {}

    public function index(): View
    {
        $usage = $this->customFields->usageCounts();

        $items = $this->customFields->fields()->map(function ($f) use ($usage) {
            $f->nb_used = $usage[(int) $f->CF_ID] ?? 0;

            return $f;
        });

        return view('admin.references.custom-field', [
            'items' => $items,
            'types' => CustomFieldService::TYPES,
            'entities' => array_map(fn ($e) => __($e['label']), CustomFieldService::ENTITIES),
            'nextOrder' => (int) $items->max('CF_ORDER') + 10,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DB::table('custom_field')->insert($this->validated($request));

        return redirect()->route('admin.references.custom-field')
            ->with('success', __('admin.references.custom_field.created'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        abort_if(DB::table('custom_field')->where('CF_ID', $id)->doesntExist(), 404);

        DB::table('custom_field')->where('CF_ID', $id)->update($this->validated($request));

        return redirect()->route('admin.references.custom-field')
            ->with('success', __('admin.references.custom_field.updated'));
    }

    /** Deleting a field also deletes every object's value for it. */
    public function destroy(int $id): RedirectResponse
    {
        abort_if(DB::table('custom_field')->where('CF_ID', $id)->doesntExist(), 404);

        $this->customFields->delete($id);

        return redirect()->route('admin.references.custom-field')
            ->with('success', __('admin.references.custom_field.deleted'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $v = $request->validate([
            'CF_ENTITY' => ['required', Rule::in(array_keys(CustomFieldService::ENTITIES))],
            'CF_TITLE' => ['required', 'string', 'max:30'],
            'CF_COMMENT' => ['nullable', 'string', 'max:60'],
            'CF_TYPE' => ['required', Rule::in(CustomFieldService::TYPES)],
            'CF_MAXLENGTH' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'CF_ORDER' => ['nullable', 'integer', 'min:0', 'max:32000'],
        ]);

        $isText = $v['CF_TYPE'] !== 'checkbox';

        return [
            'CF_ENTITY' => $v['CF_ENTITY'],
            'CF_TITLE' => $v['CF_TITLE'],
            'CF_COMMENT' => $v['CF_COMMENT'] ?? null,
            'CF_TYPE' => $v['CF_TYPE'],
            'CF_MAXLENGTH' => $isText ? (int) ($v['CF_MAXLENGTH'] ?? 0) : 0,
            'CF_NUMERIC' => $v['CF_TYPE'] === 'text' && $request->boolean('CF_NUMERIC') ? 1 : 0,
            'CF_USER_VISIBLE' => $request->boolean('CF_USER_VISIBLE') ? 1 : 0,
            // A member cannot edit what they cannot see.
            'CF_USER_MODIFIABLE' => $request->boolean('CF_USER_VISIBLE') && $request->boolean('CF_USER_MODIFIABLE') ? 1 : 0,
            'CF_ORDER' => $v['CF_ORDER'] ?? null,
        ];
    }
}
