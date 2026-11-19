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

use App\Models\User;
use App\Support\Audit;
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Training results (#119, legacy evenement_display.php tab 5 and
 * evenement_diplome.php): per trainee of a training activity, passed or not,
 * diploma number and validity of the competence. Saving writes the training
 * record (personnel_formation), grants the competence for an initial training,
 * moves expiry dates (and the lower ones of the hierarchy) and notifies.
 */
class TrainingResultService
{
    public function __construct(
        private readonly CompetenceHierarchyService $hierarchy,
        private readonly EventNotificationService $eventNotifications,
        private readonly NotificationEngine $engine,
    ) {}

    /** A training activity with a competence and a training type. */
    public function applies(stdClass $event): bool
    {
        return $event->TE_CODE === 'FOR' && (int) ($event->PS_ID ?? 0) > 0 && trim((string) ($event->TF_CODE ?? '')) !== '';
    }

    public function canView(User $user, stdClass $event): bool
    {
        return $this->isChief($user, $event)
            || $user->hasPermissionInSection(4, (int) $event->S_ID)
            || $user->hasPermissionInSection(15, (int) $event->S_ID);
    }

    /** Legacy: once the activity is closed, by its responsables or permission 4 in its section. */
    public function canEdit(User $user, stdClass $event): bool
    {
        return (int) $event->E_CLOSED === 1
            && ($this->isChief($user, $event) || $user->hasPermissionInSection(4, (int) $event->S_ID));
    }

    /** The competence and training type of the activity. */
    public function training(stdClass $event): ?stdClass
    {
        $training = DB::table('poste')->where('PS_ID', $event->PS_ID)
            ->first(['PS_ID', 'TYPE', 'DESCRIPTION', 'PS_EXPIRABLE', 'PS_DIPLOMA', 'PS_NUMERO', 'PS_NATIONAL', 'PS_PRINTABLE']);
        if ($training !== null) {
            $training->TF_LIBELLE = (string) DB::table('type_formation')->where('TF_CODE', $event->TF_CODE)->value('TF_LIBELLE');
        }

        return $training;
    }

    /** Diploma numbers are entered for an initial training of a numbered competence. */
    public function numbered(stdClass $event, stdClass $training): bool
    {
        return $event->TF_CODE === 'I' && (int) $training->PS_NUMERO === 1;
    }

    /** Hierarchy prolongation of the competence: none, optional or mandatory. */
    public function prolongationMode(int $psId): string
    {
        return $this->hierarchy->prolongationMode($psId);
    }

    /**
     * Trainees (participants without a function), with their result, presence
     * and current competence.
     *
     * @return list<array<string, mixed>>
     */
    public function trainees(stdClass $event): array
    {
        $code = (int) $event->E_CODE;
        $shifts = DB::table('evenement_horaire')->where('E_CODE', $code)->count();
        $rows = DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->where('ep.E_CODE', $code)
            ->where(fn ($q) => $q->whereNull('ep.TP_ID')->orWhere('ep.TP_ID', 0))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_STATUT', 'p.P_BIRTHDATE', 's.S_CODE', 'ep.EH_ID', 'ep.EP_ABSENT']);
        $results = DB::table('personnel_formation')->where('E_CODE', $code)->get()->keyBy('P_ID');
        $competences = DB::table('qualification')->where('PS_ID', $event->PS_ID)->whereIn('P_ID', $rows->pluck('P_ID'))->get()->keyBy('P_ID');

        $out = [];
        foreach ($rows->groupBy('P_ID') as $pid => $parts) {
            $p = $parts->first();
            $present = $parts->filter(fn ($r) => (int) $r->EP_ABSENT !== 1)->pluck('EH_ID')->unique()->count();
            if ($present === 0) {
                continue; // absent from every part: not a trainee of the session
            }
            $result = $results[$pid] ?? null;
            $q = $competences[$pid] ?? null;
            $out[] = [
                'id' => (int) $pid,
                'name' => mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM,
                'section' => (string) $p->S_CODE,
                'external' => $p->P_STATUT === 'EXT',
                'minor' => $p->P_BIRTHDATE !== null && Carbon::parse($p->P_BIRTHDATE)->age < 18,
                'partial' => $present < $shifts,
                'passed' => $result !== null && (int) $result->PF_ADMIS === 1,
                'number' => (string) ($result->PF_DIPLOME ?? ''),
                'expiry' => $result?->PF_EXPIRATION ? Carbon::parse($result->PF_EXPIRATION)->toDateString() : '',
                'competence' => $q === null ? null : [
                    'main' => (string) $q->Q_VAL !== '2',
                    'expiry' => $q->Q_EXPIRATION ? Carbon::parse($q->Q_EXPIRATION)->format('d/m/Y') : null,
                    'expired' => $q->Q_EXPIRATION !== null && Carbon::parse($q->Q_EXPIRATION)->isPast(),
                ],
            ];
        }

        return $out;
    }

    /**
     * Save the results. $results: P_ID => [passed, number, expiry (Y-m-d)].
     * Trainees not passed lose their training record of this activity
     * (legacy); a competence already granted is kept.
     *
     * @param  array<int, array{passed: bool, number: ?string, expiry: ?string}>  $results
     * @return int trainees who passed
     */
    public function save(stdClass $event, array $results, ?string $comment, bool $prolong, User $by): int
    {
        $code = (int) $event->E_CODE;
        $training = $this->training($event);
        abort_if($training === null, 404);
        $trainees = collect($this->trainees($event))->keyBy('id');
        $numbered = $this->numbered($event, $training);
        $expirable = (int) $training->PS_EXPIRABLE === 1;
        $grants = $event->TF_CODE === 'I' || ($event->TF_CODE === 'T' && ((int) $training->PS_DIPLOMA === 0 || (int) $training->PS_NUMERO === 0));
        $responsable = $this->responsableName($event);
        $passedNames = [];

        DB::transaction(function () use ($event, $code, $training, $trainees, $results, $numbered, $expirable, $grants, $responsable, $comment, $prolong, $by, &$passedNames): void {
            foreach ($trainees as $pid => $t) {
                $r = $results[$pid] ?? ['passed' => false, 'number' => null, 'expiry' => null];
                if (! $r['passed']) {
                    DB::table('personnel_formation')->where(['E_CODE' => $code, 'P_ID' => $pid])->delete();

                    continue;
                }
                $expiry = $expirable && ! empty($r['expiry']) ? Carbon::parse($r['expiry'])->toDateString() : null;
                $values = [
                    'PS_ID' => (int) $training->PS_ID, 'TF_CODE' => (string) $event->TF_CODE, 'PF_ADMIS' => 1,
                    'PF_DIPLOME' => $numbered && trim((string) $r['number']) !== '' ? mb_substr(trim((string) $r['number']), 0, 25) : null,
                    'PF_EXPIRATION' => $expiry, 'PF_RESPONSABLE' => mb_substr($responsable, 0, 60), 'PF_LIEU' => mb_substr((string) $event->E_LIEU, 0, 40),
                    'PF_COMMENT' => $comment !== null ? mb_substr($comment, 0, 100) : null,
                    'PF_UPDATE_BY' => (int) $by->P_ID, 'PF_UPDATE_DATE' => now(),
                ];
                $existing = DB::table('personnel_formation')->where(['E_CODE' => $code, 'P_ID' => $pid])->first(['PF_ID']);
                if ($existing !== null) {
                    DB::table('personnel_formation')->where('PF_ID', $existing->PF_ID)->update($values);
                } else {
                    DB::table('personnel_formation')->insert($values + ['P_ID' => $pid, 'E_CODE' => $code, 'PF_DATE' => now()->toDateString()]);
                }

                $held = DB::table('qualification')->where(['P_ID' => $pid, 'PS_ID' => $training->PS_ID])->exists();
                if (! $held && $grants) {
                    DB::table('qualification')->insert([
                        'P_ID' => $pid, 'PS_ID' => (int) $training->PS_ID, 'Q_VAL' => '1', 'Q_EXPIRATION' => $expiry,
                        'Q_UPDATED_BY' => (int) $by->P_ID, 'Q_UPDATE_DATE' => now(),
                    ]);
                    Audit::activity('competence.granted', ['person' => $pid, 'competence' => $training->TYPE, 'event' => $code]);
                } elseif ($held && $expiry !== null) {
                    DB::table('qualification')->where(['P_ID' => $pid, 'PS_ID' => $training->PS_ID])
                        ->where(fn ($q) => $q->whereNull('Q_EXPIRATION')->orWhere('Q_EXPIRATION', '<>', $expiry))
                        ->update(['Q_EXPIRATION' => $expiry, 'Q_UPDATED_BY' => (int) $by->P_ID, 'Q_UPDATE_DATE' => now()]);
                }
                if ($expiry !== null) {
                    $this->hierarchy->prolongLowerExpiries($pid, (int) $training->PS_ID, $expiry, $prolong);
                }
                $passedNames[] = $t['name']
                    .($values['PF_DIPLOME'] ? ' · '.__('training.notify_number', ['number' => $values['PF_DIPLOME']]) : '')
                    .($expiry ? ' · '.__('training.notify_expiry', ['date' => Carbon::parse($expiry)->format('d/m/Y')]) : '');
            }
            DB::table('evenement')->where('E_CODE', $code)->update(['F_COMMENT' => $comment !== null ? mb_substr($comment, 0, 255) : null]);
        });
        Audit::activity('training.results', ['event' => $code, 'passed' => count($passedNames)]);

        if ($passedNames !== [] && in_array($event->TF_CODE, ['I', 'R', 'M'], true)) {
            $this->notify($event, $training, $passedNames, $by);
        }

        return count($passedNames);
    }

    /** @param  list<string>  $passedNames */
    private function notify(stdClass $event, stdClass $training, array $passedNames, User $by): void
    {
        $fresh = DB::table('evenement')->where('E_CODE', $event->E_CODE)->first();
        $context = $this->eventNotifications->context($fresh, $by)
            ->tags([
                'formation.competence' => Typography::join($training->TYPE, $training->DESCRIPTION),
                'formation.type' => (string) $training->TF_LIBELLE,
            ])
            ->list('resultats', array_map(fn ($n) => ['resultat.texte' => $n], $passedNames))
            ->role('stagiaires_admis', DB::table('personnel_formation as pf')->join('pompier as p', 'p.P_ID', '=', 'pf.P_ID')
                ->where('pf.E_CODE', $event->E_CODE)->where('pf.PF_ADMIS', 1)->where('p.P_STATUT', '<>', 'EXT')->pluck('pf.P_ID'))
            ->scope('racine', [0]);
        $this->engine->raise('activite.formation_resultats', $context);
        if ($event->TF_CODE === 'I' && (int) $training->PS_NATIONAL === 1 && (int) $training->PS_PRINTABLE === 1) {
            $this->engine->raise('activite.diplomes_a_imprimer', $context);
        }
    }

    private function isChief(User $user, stdClass $event): bool
    {
        return (int) $event->E_CHEF === (int) $user->P_ID
            || DB::table('evenement_chef')->where(['E_CODE' => $event->E_CODE, 'E_CHEF' => $user->P_ID])->exists();
    }

    /** Legacy: the first responsable, else the first trainer of the first part. */
    private function responsableName(stdClass $event): string
    {
        $pid = $event->E_CHEF ?: DB::table('evenement_chef')->where('E_CODE', $event->E_CODE)->value('E_CHEF');
        if (! $pid) {
            $pid = DB::table('evenement_participation as ep')->join('type_participation as tp', 'tp.TP_ID', '=', 'ep.TP_ID')
                ->where('ep.E_CODE', $event->E_CODE)->where('tp.INSTRUCTOR', 1)->orderBy('ep.EH_ID')->value('ep.P_ID');
        }
        $p = $pid ? DB::table('pompier')->where('P_ID', $pid)->first(['P_NOM', 'P_PRENOM']) : null;

        return $p ? trim($p->P_PRENOM.' '.mb_strtoupper((string) $p->P_NOM)) : '';
    }
}
