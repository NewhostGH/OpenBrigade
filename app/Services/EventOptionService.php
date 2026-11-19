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

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * A participant's answers to an activity's registration options
 * (evenement_option_choix), from the form fields O{EO_ID}. Used by the
 * participant's « Options » dialog and by self-registration.
 */
class EventOptionService
{
    /** @param  array<string, mixed>  $input  request input, fields O{EO_ID} */
    public function saveChoices(int $code, int $pid, array $input): void
    {
        $options = DB::table('evenement_option')->where('E_CODE', $code)->get(['EO_ID', 'EO_TYPE']);
        DB::transaction(function () use ($code, $pid, $input, $options): void {
            DB::table('evenement_option_choix')->where('E_CODE', $code)->where('P_ID', $pid)->delete();
            foreach ($options as $opt) {
                $value = $input['O'.$opt->EO_ID] ?? null;
                if ($value === null || $value === '' || is_array($value)) {
                    continue;
                }
                if ($opt->EO_TYPE === 'dropdown' && (int) $value <= 0) {
                    continue;
                }
                DB::table('evenement_option_choix')->insert([
                    'E_CODE' => $code, 'P_ID' => $pid, 'EO_ID' => $opt->EO_ID, 'EOC_VALUE' => mb_substr((string) $value, 0, 255),
                ]);
            }
        });
    }
}
