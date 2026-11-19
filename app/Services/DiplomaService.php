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
use App\Support\Documents\DocumentTypes;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use stdClass;

/**
 * Diplomas (#8, legacy diplome_edit.php and pdf_diplome.php): per competence,
 * up to 12 fields placed on an A4 landscape page (diplome_param, legacy
 * encoding), an optional background image, and the diplomas of the trainees
 * who passed a training, drawn on the server from the competence's document model (#118).
 */
class DiplomaService
{
    public const FIELDS = 12;

    /** diplome_param.TAILLE / STYLE / POLICE are indexes into these (legacy). */
    public const SIZES = [8, 9, 10, 11, 12, 14, 16, 18];

    public const STYLES = ['', 'B', 'I', 'BI'];

    public const FONTS = ['Courier', 'Helvetica', 'Times'];

    /** diplome_param.AFFICHAGE codes (legacy diplome_param_field). */
    public const CONTENTS = [0, 1, 2, 15, 6, 5, 3, 7, 17, 13, 8, 4, 16, 14, 10, 11, 18, 19, 12, 9];

    public const SIGNATURE = 12;

    /** diplome_param.AFFICHAGE code → ##tag## of the unified editor (#118); 12 is ##signature##. */
    public const TAGS = [
        0 => 'stagiaire.prenom_nom', 1 => 'stagiaire.prenom_nom_maj', 2 => 'stagiaire.prenom_nom_min', 15 => 'stagiaire.civilite_nom',
        6 => 'stagiaire.date_naissance', 5 => 'stagiaire.lieu_naissance', 3 => 'diplome.date', 7 => 'diplome.numero',
        17 => 'diplome.annee_numero', 13 => 'formation.debut', 8 => 'formation.fin', 4 => 'formation.periode',
        16 => 'formation.lieu', 14 => 'formation.formateurs', 10 => 'organisateur.nom', 11 => 'organisateur.ville',
        18 => 'activite.numero', 19 => 'president.nom', 12 => 'signature',
    ];

    public const CUSTOM = 9;

    /** Print modes (legacy pdf_diplome.php mode 1 to 4). */
    public const MODES = ['numbered' => 1, 'preprinted' => 2, 'full' => 3, 'preview' => 4];

    public function __construct(
        private readonly AttestationService $attestations,
    ) {}

    /** Competences that have a diploma. @return \Illuminate\Support\Collection<int, stdClass> */
    public function competences(): Collection
    {
        return DB::table('poste')->where('PS_DIPLOMA', 1)->orderBy('TYPE')
            ->get(['PS_ID', 'TYPE', 'DESCRIPTION', 'PS_NATIONAL', 'PS_PRINTABLE', 'PS_PRINT_IMAGE', 'PS_NUMERO', 'PS_SECOURISME']);
    }

    /** @param  array{PS_PRINTABLE?: bool, PS_NUMERO?: bool, PS_PRINT_IMAGE?: bool}  $flags */
    public function saveFlags(int $psId, array $flags): void
    {
        DB::table('poste')->where('PS_ID', $psId)->update([
            'PS_PRINTABLE' => ! empty($flags['PS_PRINTABLE']) ? 1 : 0,
            'PS_NUMERO' => ! empty($flags['PS_NUMERO']) ? 1 : 0,
            'PS_PRINT_IMAGE' => ! empty($flags['PS_PRINT_IMAGE']) ? 1 : 0,
        ]);
    }

    // ── Printing ─────────────────────────────────────────────────────────────

    /**
     * Print modes offered for a training activity (legacy evenement_display.php):
     * initial training, or initiation without numbered diploma, of a printable
     * competence with trainees who passed.
     *
     * @return list<string>
     */
    public function modes(stdClass $event): array
    {
        $c = DB::table('poste')->where('PS_ID', $event->PS_ID)->first();
        if ($c === null || ! (int) $c->PS_DIPLOMA || ! (int) $c->PS_PRINTABLE) {
            return [];
        }
        if (! ($event->TF_CODE === 'I' || ($event->TF_CODE === 'T' && (! (int) $c->PS_DIPLOMA || ! (int) $c->PS_NUMERO)))) {
            return [];
        }
        if ((int) $c->PS_PRINT_IMAGE === 1) {
            return ['full'];
        }

        return array_values(array_filter([
            (int) $c->PS_SECOURISME === 1 && (int) $c->PS_NUMERO === 1 ? 'numbered' : null,
            'preprinted',
            'preview',
        ]));
    }

    /** Legacy: permission 48 in the activity's section, or at national level for a national competence. */
    public function canPrint(User $user, stdClass $event): bool
    {
        $national = (int) DB::table('poste')->where('PS_ID', $event->PS_ID)->value('PS_NATIONAL') === 1;

        return $user->hasPermissionInSection(48, $national ? 0 : (int) $event->S_ID);
    }

    /**
     * The diplomas of a training as a server PDF (#118): the competence's model (section's own,
     * its parent's or the national one) with one page per trainee who passed (or only $personId).
     * The background is printed on white paper (full, preview); the preview says DUPLICATA.
     *
     * @return array{bytes: string, filename: string, count: int}
     */
    public function pdf(stdClass $event, string $mode, ?int $personId, User $by): array
    {
        $records = $this->records($event, $mode, $personId, $by);
        $c = DB::table('poste')->where('PS_ID', $event->PS_ID)->first();
        $models = app(DocumentModelService::class);
        $model = $models->resolve(DocumentTypes::DIPLOMA.(int) $event->PS_ID, (int) $event->S_ID);
        $bytes = $models->renderRecords($model, $records, (string) ($c->TYPE ?? ''),
            background: in_array($mode, ['full', 'preview'], true),
            watermark: $mode === 'preview' ? __('diploma.duplicata') : null,
            signature: $this->signaturePath(), empty: __('diploma.empty'));

        return [
            'bytes' => $bytes,
            'filename' => 'diplomes-'.str_replace(' ', '', (string) ($c->TYPE ?? '')).'-'.(int) $event->E_CODE.'.pdf',
            'count' => count($records),
        ];
    }

    /**
     * The ##tags## of each trainee who passed (or only $personId); numbered competences need the
     * diploma number except for a duplicata. Printing (not the preview) is recorded.
     *
     * @return list<array<string, string>>
     */
    public function records(stdClass $event, string $mode, ?int $personId, User $by): array
    {
        $code = (int) $event->E_CODE;
        $c = DB::table('poste')->where('PS_ID', $event->PS_ID)->first();
        $shifts = DB::table('evenement_horaire')->where('E_CODE', $code)->orderBy('EH_ID')->get(['EH_DATE_DEBUT', 'EH_DATE_FIN']);
        $start = $shifts->first()?->EH_DATE_DEBUT;
        $end = $shifts->last()?->EH_DATE_FIN ?: $shifts->last()?->EH_DATE_DEBUT;
        $date = fn ($d) => $d ? Carbon::parse($d)->format('d-m-Y') : '';
        $section = DB::table('section')->where('S_ID', $event->S_ID)->first(['S_DESCRIPTION', 'S_CITY']);
        $organisation = (string) (DB::table('section')->where('S_ID', 0)->value('S_DESCRIPTION') ?: config('app.name'));
        $trainers = DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->join('type_participation as tp', 'tp.TP_ID', '=', 'ep.TP_ID')->where('tp.INSTRUCTOR', 1)
            ->where(fn ($q) => $q->where('ep.E_CODE', $code)->orWhereIn('ep.E_CODE', DB::table('evenement')->where('E_PARENT', $code)->pluck('E_CODE')))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')->distinct()->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM'])
            ->map(fn ($p) => $this->first($p->P_PRENOM).' '.mb_strtoupper((string) $p->P_NOM))->implode(', ');
        $president = $this->attestations->signatory(0)['name'];

        $people = DB::table('personnel_formation as pf')->join('pompier as p', 'p.P_ID', '=', 'pf.P_ID')
            ->leftJoin('type_civilite as tc', 'tc.TC_ID', '=', 'p.P_CIVILITE')
            ->where('pf.E_CODE', $code)->where('pf.PF_ADMIS', 1)
            ->when($personId !== null, fn ($q) => $q->where('pf.P_ID', $personId))
            ->when((int) ($c->PS_NUMERO ?? 0) === 1 && $mode !== 'preview', fn ($q) => $q->whereNotNull('pf.PF_DIPLOME')->where('pf.PF_DIPLOME', '<>', ''))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_BIRTHDATE', 'p.P_BIRTHPLACE', 'p.P_BIRTH_DEP', 'tc.TC_LIBELLE', 'pf.PF_DIPLOME', 'pf.PF_DATE']);

        $records = [];
        foreach ($people as $p) {
            $values = [
                0 => $this->first($p->P_PRENOM).' '.mb_strtoupper((string) $p->P_NOM),
                1 => mb_strtoupper($p->P_PRENOM.' '.$p->P_NOM),
                2 => $this->first($p->P_PRENOM).' '.$this->first($p->P_NOM),
                3 => $date($p->PF_DATE),
                4 => $start === $end || $end === null ? 'le '.$date($start) : 'du '.$date($start).' au '.$date($end),
                5 => trim($p->P_BIRTHPLACE.($p->P_BIRTH_DEP ? ' ('.$p->P_BIRTH_DEP.')' : '')),
                6 => $date($p->P_BIRTHDATE),
                7 => $mode !== 'numbered' ? (string) $p->PF_DIPLOME : '',
                8 => $date($end),
                10 => $organisation.' ('.($section->S_DESCRIPTION ?? '').')',
                11 => (string) (($section->S_CITY ?? '') ?: $event->E_LIEU),
                13 => $date($start),
                14 => $trainers,
                15 => trim(($p->TC_LIBELLE ?? '').' '.$this->first($p->P_PRENOM).' '.mb_strtoupper((string) $p->P_NOM)),
                16 => (string) $event->E_LIEU,
                17 => $mode !== 'numbered' && $p->PF_DIPLOME ? trim(($p->PF_DATE ? Carbon::parse($p->PF_DATE)->year : '').' '.$p->PF_DIPLOME) : '',
                18 => (string) $code,
                19 => $president,
            ];
            $tags = [];
            foreach (self::TAGS as $content => $tag) {
                if ($content !== self::SIGNATURE) {
                    $tags[$tag] = $values[$content];
                }
            }
            $records[] = $tags;
        }

        if ($mode !== 'preview' && $records !== []) {
            DB::table('personnel_formation')->where('E_CODE', $code)->where('PF_ADMIS', 1)
                ->when($personId !== null, fn ($q) => $q->where('P_ID', $personId))
                ->update(['PF_PRINT_BY' => (int) $by->P_ID, 'PF_PRINT_DATE' => now()]);
            Audit::activity('diploma.printed', ['event' => $code, 'mode' => $mode, 'count' => count($records)]);
        }

        return $records;
    }

    /** National signature image (legacy: section 0), when there is one. */
    /** The national president's signature image (section 0), if any. */
    private function signaturePath(): ?string
    {
        $file = basename(trim((string) DB::table('section')->where('S_ID', 0)->value('S_IMAGE_SIGNATURE')));

        return $file !== '' && Storage::disk('local')->exists("sections/0/images/{$file}") ? Storage::disk('local')->path("sections/0/images/{$file}") : null;
    }

    private function first(?string $name): string
    {
        return mb_convert_case(mb_strtolower((string) $name), MB_CASE_TITLE);
    }
}
