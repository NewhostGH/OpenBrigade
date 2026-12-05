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

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DutyTypeController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $sectionId = (int) $user->P_SECTION;

        $items = DB::table('type_garde as tg')
            ->join('section as s', 's.S_ID', '=', 'tg.S_ID')
            ->where('tg.S_ID', $sectionId)
            ->orderBy('tg.EQ_ORDER')
            ->orderBy('tg.EQ_NOM')
            ->select('tg.*', 's.S_CODE')
            ->get();

        $competences = DB::table('garde_competences')->whereIn('EQ_ID', $items->pluck('EQ_ID'))->orderBy('GC_ID')->get()->groupBy('EQ_ID');
        foreach ($items as $item) {
            $item->competences = ($competences[$item->EQ_ID] ?? collect())->groupBy('EH_ID');
        }

        $nextOrder = $items->max('EQ_ORDER') + 1;
        $postes = DB::table('poste as p')->join('equipe as e', 'e.EQ_ID', '=', 'p.EQ_ID')
            ->orderBy('e.EQ_ORDER')->orderBy('p.PS_ORDER')->get(['p.PS_ID', 'p.TYPE', 'p.DESCRIPTION', 'e.EQ_NOM'])->groupBy('EQ_NOM');
        $sections = DB::table('section')->where('S_INACTIVE', 0)->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION']);

        return view('duty.types', compact('items', 'sectionId', 'nextOrder', 'postes', 'sections'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $sectionId = (int) $user->P_SECTION;

        $v = $request->validate([
            'EQ_NOM' => ['required', 'string', 'max:60'],
            'EQ_JOUR' => ['boolean'],
            'EQ_NUIT' => ['boolean'],
            'EQ_DEBUT1' => ['nullable', 'date_format:H:i'],
            'EQ_FIN1' => ['nullable', 'date_format:H:i'],
            'EQ_DUREE1' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'EQ_DEBUT2' => ['nullable', 'date_format:H:i'],
            'EQ_FIN2' => ['nullable', 'date_format:H:i'],
            'EQ_DUREE2' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'EQ_PERSONNEL1' => ['nullable', 'integer', 'min:0', 'max:999'],
            'EQ_PERSONNEL2' => ['nullable', 'integer', 'min:0', 'max:999'],
            'EQ_VEHICULES' => ['boolean'],
            'EQ_DEFAULT' => ['boolean'],
            'EQ_LIEU' => ['nullable', 'string', 'max:100'],
            'EQ_ADDRESS' => ['nullable', 'string', 'max:255'],
            'EQ_ORDER' => ['nullable', 'integer', 'min:1'],
            'EQ_SPP' => ['boolean'],
            'EQ_REGIME_TRAVAIL' => ['nullable', 'integer', 'min:0', 'max:9'],
            'ASSURE_PAR1' => ['nullable', 'integer'],
            'ASSURE_PAR2' => ['nullable', 'integer'],
            'ASSURE_PAR_DATE' => ['nullable', 'date'],
            'comp' => ['nullable', 'array'],
        ]);

        $nextId = (int) DB::table('type_garde')->max('EQ_ID') + 1;
        $nextOrder = (int) DB::table('type_garde')->where('S_ID', $sectionId)->max('EQ_ORDER') + 1;

        if ($v['EQ_DEFAULT'] ?? false) {
            DB::table('type_garde')->where('S_ID', $sectionId)->update(['EQ_DEFAULT' => 0]);
        }

        DB::table('type_garde')->insert([
            'EQ_ID' => $nextId,
            'S_ID' => $sectionId,
            'EQ_NOM' => $v['EQ_NOM'],
            'EQ_JOUR' => (int) ($v['EQ_JOUR'] ?? false),
            'EQ_NUIT' => (int) ($v['EQ_NUIT'] ?? false),
            'EQ_DEBUT1' => $v['EQ_DEBUT1'] ?? '07:30',
            'EQ_FIN1' => $v['EQ_FIN1'] ?? '19:30',
            'EQ_DUREE1' => $v['EQ_DUREE1'] ?? 12,
            'EQ_DEBUT2' => $v['EQ_DEBUT2'] ?? '19:30',
            'EQ_FIN2' => $v['EQ_FIN2'] ?? '07:30',
            'EQ_DUREE2' => $v['EQ_DUREE2'] ?? 12,
            'EQ_PERSONNEL1' => $v['EQ_PERSONNEL1'] ?? 0,
            'EQ_PERSONNEL2' => $v['EQ_PERSONNEL2'] ?? 0,
            'EQ_VEHICULES' => (int) ($v['EQ_VEHICULES'] ?? false),
            'EQ_SPP' => (int) ($v['EQ_SPP'] ?? false),
            'EQ_DEFAULT' => (int) ($v['EQ_DEFAULT'] ?? false),
            'EQ_ORDER' => $v['EQ_ORDER'] ?? $nextOrder,
            'EQ_LIEU' => $v['EQ_LIEU'] ?? '',
            'EQ_ADDRESS' => $v['EQ_ADDRESS'] ?? '',
            'EQ_ICON' => 'images/gardes/GAR.png',
            'EQ_REGIME_TRAVAIL' => (int) ($v['EQ_REGIME_TRAVAIL'] ?? 0),
            'ASSURE_PAR1' => (int) ($v['ASSURE_PAR1'] ?? 0),
            'ASSURE_PAR2' => (int) ($v['ASSURE_PAR2'] ?? 0),
            'ASSURE_PAR_DATE' => $v['ASSURE_PAR_DATE'] ?? now()->toDateString(),
        ]);
        $this->saveCompetences($nextId, $request);

        return redirect()->route('duty.types.index')
            ->with('success', __('messages.duty_type.type_garde_cree'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = auth()->user();
        $sectionId = (int) $user->P_SECTION;

        $type = DB::table('type_garde')->where('EQ_ID', $id)->where('S_ID', $sectionId)->firstOrFail();

        $v = $request->validate([
            'EQ_NOM' => ['required', 'string', 'max:60'],
            'EQ_JOUR' => ['boolean'],
            'EQ_NUIT' => ['boolean'],
            'EQ_DEBUT1' => ['nullable', 'date_format:H:i'],
            'EQ_FIN1' => ['nullable', 'date_format:H:i'],
            'EQ_DUREE1' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'EQ_DEBUT2' => ['nullable', 'date_format:H:i'],
            'EQ_FIN2' => ['nullable', 'date_format:H:i'],
            'EQ_DUREE2' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'EQ_PERSONNEL1' => ['nullable', 'integer', 'min:0', 'max:999'],
            'EQ_PERSONNEL2' => ['nullable', 'integer', 'min:0', 'max:999'],
            'EQ_VEHICULES' => ['boolean'],
            'EQ_DEFAULT' => ['boolean'],
            'EQ_LIEU' => ['nullable', 'string', 'max:100'],
            'EQ_ADDRESS' => ['nullable', 'string', 'max:255'],
            'EQ_ORDER' => ['nullable', 'integer', 'min:1'],
            'EQ_SPP' => ['boolean'],
            'EQ_REGIME_TRAVAIL' => ['nullable', 'integer', 'min:0', 'max:9'],
            'ASSURE_PAR1' => ['nullable', 'integer'],
            'ASSURE_PAR2' => ['nullable', 'integer'],
            'ASSURE_PAR_DATE' => ['nullable', 'date'],
            'comp' => ['nullable', 'array'],
        ]);

        if ($v['EQ_DEFAULT'] ?? false) {
            DB::table('type_garde')
                ->where('S_ID', $sectionId)
                ->where('EQ_ID', '!=', $id)
                ->update(['EQ_DEFAULT' => 0]);
        }

        DB::table('type_garde')->where('EQ_ID', $id)->update([
            'EQ_NOM' => $v['EQ_NOM'],
            'EQ_JOUR' => (int) ($v['EQ_JOUR'] ?? false),
            'EQ_NUIT' => (int) ($v['EQ_NUIT'] ?? false),
            'EQ_DEBUT1' => $v['EQ_DEBUT1'] ?? $type->EQ_DEBUT1,
            'EQ_FIN1' => $v['EQ_FIN1'] ?? $type->EQ_FIN1,
            'EQ_DUREE1' => $v['EQ_DUREE1'] ?? $type->EQ_DUREE1,
            'EQ_DEBUT2' => $v['EQ_DEBUT2'] ?? $type->EQ_DEBUT2,
            'EQ_FIN2' => $v['EQ_FIN2'] ?? $type->EQ_FIN2,
            'EQ_DUREE2' => $v['EQ_DUREE2'] ?? $type->EQ_DUREE2,
            'EQ_PERSONNEL1' => $v['EQ_PERSONNEL1'] ?? 0,
            'EQ_PERSONNEL2' => $v['EQ_PERSONNEL2'] ?? 0,
            'EQ_VEHICULES' => (int) ($v['EQ_VEHICULES'] ?? false),
            'EQ_DEFAULT' => (int) ($v['EQ_DEFAULT'] ?? false),
            'EQ_ORDER' => $v['EQ_ORDER'] ?? $type->EQ_ORDER,
            'EQ_LIEU' => $v['EQ_LIEU'] ?? '',
            'EQ_ADDRESS' => $v['EQ_ADDRESS'] ?? '',
            'EQ_SPP' => (int) ($v['EQ_SPP'] ?? false),
            'EQ_REGIME_TRAVAIL' => (int) ($v['EQ_REGIME_TRAVAIL'] ?? 0),
            'ASSURE_PAR1' => (int) ($v['ASSURE_PAR1'] ?? 0),
            'ASSURE_PAR2' => (int) ($v['ASSURE_PAR2'] ?? 0),
            'ASSURE_PAR_DATE' => $v['ASSURE_PAR_DATE'] ?? $type->ASSURE_PAR_DATE,
        ]);
        $this->saveCompetences($id, $request);

        return redirect()->route('duty.types.index')
            ->with('success', __('messages.duty_type.type_garde_mis_jour'));
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = auth()->user();
        $sectionId = (int) $user->P_SECTION;

        DB::table('type_garde')->where('EQ_ID', $id)->where('S_ID', $sectionId)->firstOrFail();

        $usedCount = DB::table('evenement')->where('E_EQUIPE', $id)->count();
        if ($usedCount > 0) {
            return redirect()->route('duty.types.index')
                ->with('error', trans_choice('messages.duty_type.in_use', $usedCount, ['count' => $usedCount]));
        }

        DB::table('type_garde')->where('EQ_ID', $id)->delete();

        return redirect()->route('duty.types.index')
            ->with('success', __('messages.duty_type.type_garde_supprime'));
    }

    /** Replace the type's required competences per shift (garde_competences). */
    private function saveCompetences(int $typeId, Request $request): void
    {
        $known = DB::table('poste')->pluck('PS_ID')->map(fn ($v) => (int) $v)->all();
        DB::table('garde_competences')->where('EQ_ID', $typeId)->delete();
        foreach ([1, 2] as $shift) {
            $seen = [];
            foreach ((array) $request->input("comp.$shift", []) as $row) {
                $ps = (int) ($row['ps'] ?? 0);
                $nb = max(1, min(99, (int) ($row['nb'] ?? 1)));
                if ($ps > 0 && in_array($ps, $known, true) && ! isset($seen[$ps])) {
                    $seen[$ps] = true;
                    DB::table('garde_competences')->insert(['EQ_ID' => $typeId, 'EH_ID' => $shift, 'PS_ID' => $ps, 'NB' => $nb]);
                }
            }
        }
    }
}
