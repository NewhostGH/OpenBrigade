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

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Administration ▸ Paramétrage ▸ Types de frais (note_de_frais_type_frais).
 * The unit price (TF_PRIX_UNITAIRE) prices a line from its quantity, e.g. the mileage rate.
 * eBrigade had no screen for it.
 */
class ExpenseTypeController extends Controller
{
    public function index(): View
    {
        $items = DB::table('note_de_frais_type_frais as t')
            ->leftJoin('note_de_frais_detail as d', 'd.TF_CODE', '=', 't.TF_CODE')
            ->groupBy('t.TF_CODE', 't.TF_DESCRIPTION', 't.TF_CATEGORIE', 't.TF_PRIX_UNITAIRE', 't.TF_UNITE')
            ->orderBy('t.TF_CATEGORIE')->orderBy('t.TF_DESCRIPTION')
            ->selectRaw('t.TF_CODE, t.TF_DESCRIPTION, t.TF_CATEGORIE, t.TF_PRIX_UNITAIRE, t.TF_UNITE, COUNT(d.NFD_ID) as nb_used')
            ->get();
        $categories = $items->pluck('TF_CATEGORIE')->unique()->values();

        return view('admin.references.expense-type', compact('items', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $v = $request->validate(['TF_CODE' => ['required', 'string', 'max:5', 'alpha_dash', Rule::unique('note_de_frais_type_frais', 'TF_CODE')]] + $this->rules());
        DB::table('note_de_frais_type_frais')->insert(['TF_CODE' => mb_strtoupper($v['TF_CODE'])] + $this->columns($v));

        return redirect()->route('admin.references.expense-type')->with('success', __('expense.types.created'));
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        abort_if(DB::table('note_de_frais_type_frais')->where('TF_CODE', $code)->doesntExist(), 404);
        DB::table('note_de_frais_type_frais')->where('TF_CODE', $code)->update($this->columns($request->validate($this->rules())));

        return redirect()->route('admin.references.expense-type')->with('success', __('expense.types.updated'));
    }

    public function destroy(string $code): RedirectResponse
    {
        abort_if(DB::table('note_de_frais_type_frais')->where('TF_CODE', $code)->doesntExist(), 404);
        $used = DB::table('note_de_frais_detail')->where('TF_CODE', $code)->count();
        if ($used > 0) {
            return redirect()->route('admin.references.expense-type')->with('error', __('expense.types.in_use', ['count' => $used]));
        }
        DB::table('note_de_frais_type_frais')->where('TF_CODE', $code)->delete();

        return redirect()->route('admin.references.expense-type')->with('success', __('expense.types.deleted'));
    }

    /** @return array<string, list<mixed>> */
    private function rules(): array
    {
        return [
            'TF_DESCRIPTION' => ['required', 'string', 'max:40'],
            'TF_CATEGORIE' => ['required', 'string', 'max:30'],
            'TF_PRIX_UNITAIRE' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'TF_UNITE' => ['nullable', 'string', 'max:6'],
        ];
    }

    /**
     * @param  array<string, mixed>  $v
     * @return array<string, mixed>
     */
    private function columns(array $v): array
    {
        $price = isset($v['TF_PRIX_UNITAIRE']) && $v['TF_PRIX_UNITAIRE'] !== '' ? round((float) $v['TF_PRIX_UNITAIRE'], 3) : null;

        return [
            'TF_DESCRIPTION' => $v['TF_DESCRIPTION'],
            'TF_CATEGORIE' => $v['TF_CATEGORIE'],
            'TF_PRIX_UNITAIRE' => $price ?: null,
            'TF_UNITE' => $price ? ($v['TF_UNITE'] ?? null) : null,
        ];
    }
}
