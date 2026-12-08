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

use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deleting an activity removes every row keyed by its number, and new
 * activity numbers skip numbers still used anywhere.
 *
 * Activity numbers are max(E_CODE) + 1 (legacy, no auto-increment): a row
 * left behind by a deletion was inherited by the next activity (main
 * courante, competences, teams…) or made its creation fail. Members'
 * training records and expense notes are kept, detached from the activity.
 */
class EventDeletionService
{
    /** Tables whose rows belong to the activity (E_CODE), deleted with it. */
    private const OWNED = ['evenement_participation', 'evenement_vehicule', 'evenement_materiel', 'evenement_chef', 'evenement_competences',
        'evenement_equipe', 'evenement_consommable', 'evenement_option_choix', 'evenement_option', 'evenement_option_group',
        'evenement_piquets_feu', 'intervention_equipe', 'bilan_evenement', 'demande_renfort_materiel', 'demande_renfort_vehicule',
        'ob_event_convention', 'remplacement', 'evenement_horaire'];

    /** Tables that keep their rows, detached (E_CODE null). */
    private const DETACHED = ['personnel_formation', 'note_de_frais'];

    /** Tables consulted for the next free number. */
    private const NUMBERED = ['evenement', 'evenement_horaire', 'evenement_participation', 'evenement_competences', 'evenement_log', 'evenement_equipe'];

    public static function nextCode(): int
    {
        $max = 0;
        foreach (self::NUMBERED as $table) {
            if (Schema::hasTable($table)) {
                $max = max($max, (int) DB::table($table)->max('E_CODE'));
            }
        }

        return $max + 1;
    }

    public function delete(int $code): void
    {
        DB::transaction(function () use ($code): void {
            // Victims and their assessments, through the interventions and the reception centres.
            if (Schema::hasTable('victime')) {
                $victims = DB::table('victime')
                    ->where(fn ($q) => $q->whereIn('EL_ID', DB::table('evenement_log')->where('E_CODE', $code)->select('EL_ID'))
                        ->orWhereIn('CAV_ID', DB::table('centre_accueil_victime')->where('E_CODE', $code)->select('CAV_ID')))
                    ->pluck('VI_ID');
                DB::table('bilan_victime')->whereIn('V_ID', $victims)->delete();
                DB::table('victime')->whereIn('VI_ID', $victims)->delete();
            }
            foreach (['centre_accueil_victime', 'evenement_log'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->where('E_CODE', $code)->delete();
                }
            }
            foreach (self::OWNED as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->where('E_CODE', $code)->delete();
                }
            }
            foreach (self::DETACHED as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->where('E_CODE', $code)->update(['E_CODE' => null]);
                }
            }
            if (Schema::hasTable('evenement_facturation_detail')) {
                DB::table('evenement_facturation_detail')->where('e_id', $code)->delete();
            }
            if (Schema::hasTable('evenement_facturation')) {
                DB::table('evenement_facturation')->where('E_ID', $code)->delete();
            }
            if (Schema::hasTable('geolocalisation')) {
                DB::table('geolocalisation')->where('CODE', $code)->whereIn('TYPE', ['E', 'F', '1', '2', '3', '4', 'Q', 'I', 'C'])->delete();
            }
            if (Schema::hasTable('document')) {
                foreach (DB::table('document')->where('E_CODE', $code)->get() as $doc) {
                    app(AttachmentService::class)->delete($doc);
                }
            }
            // Reinforcements stay, as activities of their own.
            DB::table('evenement')->where('E_PARENT', $code)->update(['E_PARENT' => null]);
            DB::table('evenement')->where('E_CODE', $code)->delete();
        });
        Audit::activity('event.deleted', ['event' => $code]);
    }
}
