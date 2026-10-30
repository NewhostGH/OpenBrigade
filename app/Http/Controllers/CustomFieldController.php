<?php

namespace App\Http\Controllers;

use App\Services\CustomFieldService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin > Paramétrage > Champs personnalisés: defines the extra member fields
 * (custom_field). Legacy had no screen for this; rows were inserted by hand.
 * Values live in custom_field_personnel and are edited on the member profile.
 */
class CustomFieldController extends Controller
{
    public function __construct(private readonly CustomFieldService $customFields) {}

    public function index(): View
    {
        $usage = DB::table('custom_field_personnel')
            ->groupBy('CF_ID')
            ->selectRaw('CF_ID, COUNT(*) as nb')
            ->pluck('nb', 'CF_ID');

        $items = $this->customFields->fields()->map(function ($f) use ($usage) {
            $f->nb_used = (int) ($usage[$f->CF_ID] ?? 0);

            return $f;
        });

        return view('admin.references.custom-field', [
            'items' => $items,
            'types' => CustomFieldService::TYPES,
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

    /** Deleting a field also deletes every member's value for it. */
    public function destroy(int $id): RedirectResponse
    {
        abort_if(DB::table('custom_field')->where('CF_ID', $id)->doesntExist(), 404);

        DB::transaction(function () use ($id): void {
            DB::table('custom_field_personnel')->where('CF_ID', $id)->delete();
            DB::table('custom_field')->where('CF_ID', $id)->delete();
        });

        return redirect()->route('admin.references.custom-field')
            ->with('success', __('admin.references.custom_field.deleted'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $v = $request->validate([
            'CF_TITLE' => ['required', 'string', 'max:30'],
            'CF_COMMENT' => ['nullable', 'string', 'max:60'],
            'CF_TYPE' => ['required', Rule::in(CustomFieldService::TYPES)],
            'CF_MAXLENGTH' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'CF_ORDER' => ['nullable', 'integer', 'min:0', 'max:32000'],
        ]);

        $isText = $v['CF_TYPE'] !== 'checkbox';

        return [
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
