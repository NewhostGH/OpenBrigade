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

use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\ListField;
use App\Services\ListSearch\ListRegistry;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Mass actions of a list (UI plan D2.10): « Modifier » one field, or
 * « Supprimer », on the rows ticked in the table. The list decides per row.
 */
class ListBulkController extends Controller
{
    public function __invoke(Request $request, string $list, ListRegistry $registry): RedirectResponse
    {
        $def = $registry->find($list);
        abort_unless($def instanceof HasBulkActions, 404);
        abort_unless($request->user()->hasPermission($def->bulkPermission()), 403);

        $data = $request->validate([
            'bulk' => ['required', Rule::in(['update', 'delete'])],
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            // A number, a short code (document type) or « member:competence ».
            'ids.*' => ['regex:/^(\d+(:\d+)?|[A-Za-z0-9_-]{1,20})$/'],
        ], ['ids.required' => __('components.bulk_none')]);
        // Plain keys as integers; composite keys (« member:competence ») as given.
        $ids = array_values(array_unique(array_map(fn ($id) => ctype_digit((string) $id) ? (int) $id : (string) $id, $data['ids'])));
        $user = $request->user();

        if ($data['bulk'] === 'delete') {
            $count = $def->bulkDelete($ids, $user);

            $done = method_exists($def, 'bulkDeleteLabel') ? $def->bulkDeleteLabel().'_done' : 'components.bulk_deleted';

            return redirect($this->back($request))->with('success', trans_choice($done, $count, ['count' => $count]));
        }

        $fields = collect($def->bulkFields())->keyBy('key');
        $field = $fields[(string) $request->input('field')] ?? null;
        if (! $field instanceof ListField) {
            throw ValidationException::withMessages(['field' => __('components.bulk_field_invalid')]);
        }
        $value = $this->value($field, $request->input("value.{$field->key}"));
        $count = $def->bulkUpdate($ids, $field->key, $value, $user);

        return redirect($this->back($request))->with('success', trans_choice('components.bulk_updated', $count, ['count' => $count]));
    }

    /** The new value, checked against the field type (an empty value clears). */
    private function value(ListField $field, mixed $raw): string
    {
        $value = is_scalar($raw) ? trim((string) $raw) : '';
        $ok = match (true) {
            $value === '' => $field->type !== ListField::BOOL,
            $field->options !== [] => array_key_exists($value, $field->options),
            $field->type === ListField::BOOL => in_array($value, ['0', '1'], true),
            $field->type === ListField::NUMBER => is_numeric($value),
            $field->type === ListField::DATE => (bool) strtotime($value),
            default => mb_strlen($value) <= 255,
        };
        if (! $ok) {
            throw ValidationException::withMessages(['value' => __('components.bulk_value_invalid')]);
        }

        return $field->type === ListField::DATE && $value !== '' ? Carbon::parse($value)->toDateString() : $value;
    }

    private function back(Request $request): string
    {
        $back = (string) $request->input('back', '');

        return str_starts_with($back, '/') && ! str_starts_with($back, '//') && ! str_contains($back, '\\') ? $back : '/';
    }
}
