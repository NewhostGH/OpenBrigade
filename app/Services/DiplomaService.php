<?php

// project: OpenBrigade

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
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use stdClass;

/**
 * Diplomas (#8, legacy diplome_edit.php and pdf_diplome.php): per competence,
 * up to 12 fields placed on an A4 landscape page (diplome_param, legacy
 * encoding), an optional background image, and the diplomas of the trainees
 * who passed a training, drawn by ob-pdf-diploma.js.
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

    public const CUSTOM = 9;

    /** Print modes (legacy pdf_diplome.php mode 1 to 4). */
    public const MODES = ['numbered' => 1, 'preprinted' => 2, 'full' => 3, 'preview' => 4];

    private const BACKGROUND_EXTENSIONS = ['jpg', 'jpeg', 'png'];

    public function __construct(
        private readonly AttestationService $attestations,
        private readonly UploadSecurityService $uploads,
    ) {}

    /** Competences that have a diploma. @return \Illuminate\Support\Collection<int, stdClass> */
    public function competences(): Collection
    {
        return DB::table('poste')->where('PS_DIPLOMA', 1)->orderBy('TYPE')
            ->get(['PS_ID', 'TYPE', 'DESCRIPTION', 'PS_NATIONAL', 'PS_PRINTABLE', 'PS_PRINT_IMAGE', 'PS_NUMERO', 'PS_SECOURISME']);
    }

    /**
     * The 12 fields of a competence at a level: the section's own layout, else
     * the national one, else empty fields.
     *
     * @return list<array{field: int, active: bool, content: int, size: int, style: int, font: int, x: float, y: float, text: string}>
     */
    public function layout(int $psId, int $sectionId = 0): array
    {
        $rows = $this->rows($psId, $sectionId);
        if ($rows->isEmpty() && $sectionId !== 0) {
            $rows = $this->rows($psId, 0);
        }
        $out = [];
        for ($i = 1; $i <= self::FIELDS; $i++) {
            $r = $rows[$i] ?? null;
            $out[] = [
                'field' => $i,
                'active' => $r !== null && (int) $r->ACTIF === 1,
                'content' => $r !== null ? (int) $r->AFFICHAGE : 0,
                'size' => $r !== null ? (int) $r->TAILLE : 4,
                'style' => $r !== null ? (int) $r->STYLE : 0,
                'font' => $r !== null ? (int) $r->POLICE : 1,
                'x' => $r !== null ? (float) $r->POS_X : 20.0,
                'y' => $r !== null ? (float) $r->POS_Y : 20.0 + 12 * $i,
                'text' => (string) ($r->ANNEXE ?? ''),
            ];
        }

        return $out;
    }

    /** Whether a level has its own layout (the national one, or a section override). */
    public function hasLayout(int $psId, int $sectionId): bool
    {
        return DB::table('diplome_param')->where(['PS_ID' => $psId, 'S_ID' => $sectionId])->exists();
    }

    /** @param  list<array<string, mixed>>  $fields */
    public function saveLayout(int $psId, int $sectionId, array $fields): void
    {
        DB::transaction(function () use ($psId, $sectionId, $fields): void {
            DB::table('diplome_param')->where(['PS_ID' => $psId, 'S_ID' => $sectionId])->delete();
            foreach ($fields as $i => $f) {
                DB::table('diplome_param')->insert([
                    'PS_ID' => $psId, 'S_ID' => $sectionId, 'FIELD' => $i + 1,
                    'ACTIF' => ! empty($f['active']) ? 1 : 0,
                    'AFFICHAGE' => in_array((int) $f['content'], self::CONTENTS, true) ? (int) $f['content'] : 0,
                    'TAILLE' => max(0, min(count(self::SIZES) - 1, (int) $f['size'])),
                    'STYLE' => max(0, min(count(self::STYLES) - 1, (int) $f['style'])),
                    'POLICE' => max(0, min(count(self::FONTS) - 1, (int) $f['font'])),
                    'POS_X' => round(max(0, min(297, (float) $f['x'])), 1),
                    'POS_Y' => round(max(0, min(210, (float) $f['y'])), 1),
                    'ANNEXE' => mb_substr((string) ($f['text'] ?? ''), 0, 50),
                ]);
            }
        });
        Audit::activity('diploma.layout_saved', ['competence' => $psId, 'section' => $sectionId]);
    }

    /** Drop a section's own layout: it follows the national one again. */
    public function resetLayout(int $psId, int $sectionId): void
    {
        if ($sectionId !== 0) {
            DB::table('diplome_param')->where(['PS_ID' => $psId, 'S_ID' => $sectionId])->delete();
        }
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

    // ── Background image ─────────────────────────────────────────────────────

    public function backgroundPath(int $psId): ?string
    {
        foreach (self::BACKGROUND_EXTENSIONS as $ext) {
            $path = "diplomes/{$psId}.{$ext}";
            if (Storage::disk('local')->exists($path)) {
                return Storage::disk('local')->path($path);
            }
        }

        return null;
    }

    public function storeBackground(int $psId, UploadedFile $file): void
    {
        $this->uploads->assertSafe($file, self::BACKGROUND_EXTENSIONS, 5120, 'background');
        $this->deleteBackground($psId);
        $ext = strtolower($file->getClientOriginalExtension()) === 'png' ? 'png' : 'jpg';
        Storage::disk('local')->putFileAs('diplomes', $file, "{$psId}.{$ext}");
        Audit::activity('diploma.background_saved', ['competence' => $psId]);
    }

    public function deleteBackground(int $psId): void
    {
        foreach (self::BACKGROUND_EXTENSIONS as $ext) {
            Storage::disk('local')->delete("diplomes/{$psId}.{$ext}");
        }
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
     * Diploma pages of a training activity for ob-pdf-diploma.js: one page per
     * trainee who passed (or only $personId), with the text of each field.
     *
     * @return array<string, mixed>
     */
    public function printData(stdClass $event, string $mode, ?int $personId, User $by): array
    {
        $code = (int) $event->E_CODE;
        $c = DB::table('poste')->where('PS_ID', $event->PS_ID)->first();
        $layout = $this->layout((int) $event->PS_ID, $this->layoutSection((int) $event->PS_ID, (int) $event->S_ID));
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

        $pages = [];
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
            $texts = [];
            foreach ($layout as $f) {
                if ($f['active'] && $f['content'] !== self::SIGNATURE) {
                    $texts[] = $f['content'] === self::CUSTOM ? $f['text'] : ($values[$f['content']] ?? '');
                } else {
                    $texts[] = '';
                }
            }
            $pages[] = ['texts' => $texts];
        }

        if ($mode !== 'preview' && $pages !== []) {
            DB::table('personnel_formation')->where('E_CODE', $code)->where('PF_ADMIS', 1)
                ->when($personId !== null, fn ($q) => $q->where('P_ID', $personId))
                ->update(['PF_PRINT_BY' => (int) $by->P_ID, 'PF_PRINT_DATE' => now()]);
            Audit::activity('diploma.printed', ['event' => $code, 'mode' => $mode, 'count' => count($pages)]);
        }

        return [
            'fields' => array_map(fn ($f) => [
                'active' => $f['active'], 'content' => $f['content'], 'x' => $f['x'], 'y' => $f['y'],
                'size' => self::SIZES[$f['size']] ?? 11, 'bold' => str_contains(self::STYLES[$f['style']] ?? '', 'B'),
                'italic' => str_contains(self::STYLES[$f['style']] ?? '', 'I'), 'font' => self::FONTS[$f['font']] ?? 'Helvetica',
                'shrink' => in_array($f['content'], [0, 1, 2, 5, 16], true),
            ], $layout),
            'pages' => $pages,
            'background' => in_array($mode, ['full', 'preview'], true) && $this->backgroundPath((int) $event->PS_ID) !== null
                ? route('admin.diplomas.background', (int) $event->PS_ID) : null,
            'signature' => $this->signatureUrl(),
            'duplicata' => $mode === 'preview' ? __('diploma.duplicata') : null,
            'filename' => 'diplomes-'.str_replace(' ', '', (string) ($c->TYPE ?? '')).'-'.$code.'.pdf',
            'empty' => __('diploma.empty'),
        ];
    }

    /** Legacy: an antenna uses its parent's layout; the section's own, else the national one. */
    public function layoutSection(int $psId, int $sectionId): int
    {
        foreach ([$sectionId, (int) DB::table('section')->where('S_ID', $sectionId)->value('S_PARENT')] as $sid) {
            if ($sid > 0 && $this->hasLayout($psId, $sid)) {
                return $sid;
            }
        }

        return 0;
    }

    /** National signature image (legacy: section 0), when there is one. */
    private function signatureUrl(): ?string
    {
        $file = basename(trim((string) DB::table('section')->where('S_ID', 0)->value('S_IMAGE_SIGNATURE')));

        return $file !== '' && Storage::disk('local')->exists("sections/0/images/{$file}") ? route('organization.sections.signature', 0) : null;
    }

    private function first(?string $name): string
    {
        return mb_convert_case(mb_strtolower((string) $name), MB_CASE_TITLE);
    }

    /** @return Collection<int, stdClass> */
    private function rows(int $psId, int $sectionId): Collection
    {
        return DB::table('diplome_param')->where(['PS_ID' => $psId, 'S_ID' => $sectionId])->get()->keyBy('FIELD');
    }
}
