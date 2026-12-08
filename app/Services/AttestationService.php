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

use App\Models\Section;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Attestations (legacy pdf_attestation_formation.php and
 * pdf_attestation_fiscale.php) as page descriptions rendered in the browser
 * (resources/js/ob-pdf-attestation.js) on the section letterhead.
 *
 * A page: title, optional subtitle, paragraphs, the person's name in bold,
 * "Fait à … le …", the signatory (name, title, signature image) and a
 * reference line.
 */
class AttestationService
{
    public function __construct(private readonly PersonnelExportService $export) {}

    // ── Training ─────────────────────────────────────────────────────────────

    /**
     * Attestations of a training activity: every present participant who is
     * not a trainer, or only $personId.
     *
     * @return array<string, mixed>
     */
    public function forEvent(int $code, ?int $personId = null): array
    {
        $event = DB::table('evenement as e')->leftJoin('poste as p', 'p.PS_ID', '=', 'e.PS_ID')
            ->leftJoin('type_formation as tf', 'tf.TF_CODE', '=', 'e.TF_CODE')
            ->where('e.E_CODE', $code)->first(['e.*', 'p.DESCRIPTION as PS_DESC', 'p.TYPE as PS_TYPE', 'tf.TF_LIBELLE']);
        if ($event === null) {
            return $this->document(null, []);
        }

        $shifts = DB::table('evenement_horaire')->where('E_CODE', $code)->orderBy('EH_DATE_DEBUT')->get(['EH_DATE_DEBUT', 'EH_DATE_FIN']);
        $from = $shifts->min('EH_DATE_DEBUT');
        $to = $shifts->max('EH_DATE_FIN') ?: $from;

        $people = DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->leftJoin('type_participation as tp', 'tp.TP_ID', '=', 'ep.TP_ID')
            ->where('ep.E_CODE', $code)
            ->where(fn ($q) => $q->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->where(fn ($q) => $q->whereNull('tp.INSTRUCTOR')->orWhere('tp.INSTRUCTOR', 0))
            ->when($personId !== null, fn ($q) => $q->where('p.P_ID', $personId))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->distinct()->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_SEXE', 'p.P_BIRTHDATE', 'p.P_BIRTHPLACE']);
        $results = DB::table('personnel_formation')->where('E_CODE', $code)->get()->keyBy('P_ID');

        $pages = [];
        foreach ($people as $i => $person) {
            $pages[] = $this->trainingPage(
                $person, (string) ($event->TF_CODE ?? ''), (string) ($event->PS_DESC ?: $event->E_LIBELLE), $from, $to,
                (string) $event->E_LIEU, $results[$person->P_ID] ?? null, (int) $event->S_ID,
                __('attestation.reference', ['year' => Carbon::parse($from)->year, 'code' => $code, 'n' => $i + 1]),
            );
        }

        return $this->document(Section::find((int) $event->S_ID), $pages, 'attestations-'.$code.'.pdf');
    }

    /** Attestation of one training record of a member's profile (personnel_formation). @return array<string, mixed> */
    public function forRecord(int $recordId): array
    {
        $r = DB::table('personnel_formation as pf')->join('pompier as p', 'p.P_ID', '=', 'pf.P_ID')
            ->leftJoin('poste as ps', 'ps.PS_ID', '=', 'pf.PS_ID')
            ->where('pf.PF_ID', $recordId)
            ->first(['pf.*', 'p.P_NOM', 'p.P_PRENOM', 'p.P_SEXE', 'p.P_BIRTHDATE', 'p.P_BIRTHPLACE', 'p.P_SECTION', 'ps.DESCRIPTION as PS_DESC']);
        if ($r === null) {
            return $this->document(null, []);
        }
        if ($r->E_CODE) {
            $data = $this->forEvent((int) $r->E_CODE, (int) $r->P_ID);
            if ($data['pages'] !== []) {
                return $data;
            }
        }

        $section = $r->E_CODE ? (int) DB::table('evenement')->where('E_CODE', $r->E_CODE)->value('S_ID') : (int) $r->P_SECTION;
        $page = $this->trainingPage($r, (string) $r->TF_CODE, (string) $r->PS_DESC, $r->PF_DATE, $r->PF_DATE,
            (string) ($r->PF_LIEU ?? ''), $r, $section, __('attestation.reference_record', ['id' => $recordId]));

        return $this->document(Section::find($section), [$page], 'attestation-'.$recordId.'.pdf');
    }

    /** @return array<string, mixed> */
    private function trainingPage(object $person, string $kind, string $training, ?string $from, ?string $to, string $place, ?object $result, int $sectionId, string $reference): array
    {
        $name = trim(mb_strtoupper((string) $person->P_NOM).' '.$person->P_PRENOM);
        $born = $person->P_BIRTHDATE
            ? __('attestation.born', ['date' => Carbon::parse($person->P_BIRTHDATE)->format('d/m/Y'), 'place' => $person->P_BIRTHPLACE ? __('attestation.born_place', ['place' => $person->P_BIRTHPLACE]) : ''])
            : '';
        $period = $this->period($from, $to);
        $signatory = $this->signatory($sectionId);
        $e = ($person->P_SEXE ?? 'M') === 'F' ? 'e' : '';

        [$title, $body] = match ($kind) {
            'T' => [__('attestation.title_initiation'), [__('attestation.initiation', ['training' => $training, 'period' => $period, 'place' => $place])]],
            'R', 'M' => [__('attestation.title_continuing', ['year' => $from ? Carbon::parse($from)->year : now()->year]), [
                __('attestation.continuing', ['e' => $e, 'training' => $training, 'period' => $period, 'place' => $place]),
            ]],
            default => [__('attestation.title_training'), [
                __((int) ($result->PF_ADMIS ?? 1) === 1 ? 'attestation.training_passed' : 'attestation.training_followed', ['training' => $training, 'period' => $period, 'place' => $place])
                .(! empty($result->PF_DIPLOME) ? ' '.__('attestation.diploma', ['number' => $result->PF_DIPLOME]) : '').'.',
            ]],
        };

        return [
            'title' => $title,
            'intro' => __('attestation.undersigned', ['signatory' => $signatory['intro']]),
            'person' => $name,
            'personDetail' => $born,
            'paragraphs' => $body,
            'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => now()->format('d/m/Y')]),
            'signatory' => $signatory['lines'],
            'reference' => $reference,
        ];
    }

    // ── Fiscal ───────────────────────────────────────────────────────────────

    /**
     * Dues paid by a member in $year net of unresolved rejections (legacy
     * pdf_attestation_fiscale.php). Null when nothing was paid.
     */
    public function duesPaid(int $personId, int $year): ?float
    {
        $paid = (float) DB::table('personnel_cotisation')->where(['P_ID' => $personId, 'ANNEE' => $year, 'REMBOURSEMENT' => 0])->sum('MONTANT');
        if ($paid <= 0) {
            return null;
        }
        $rejected = (float) DB::table('rejet')->where(['P_ID' => $personId, 'ANNEE' => $year])->where('PERIODE_CODE', '<>', 'DEC')
            ->where(fn ($q) => $q->where('REGUL_ID', 3)->orWhere('REGULARISE', 0))->sum('MONTANT_REJET');

        return round($paid - $rejected, 2);
    }

    /** Legacy: unresolved rejections or a former member block the attestation (except for treasury). */
    public function fiscalBlocked(int $personId, int $year): bool
    {
        $former = (int) DB::table('pompier')->where('P_ID', $personId)->value('P_OLD_MEMBER') > 0;
        $rejections = DB::table('rejet')->where('P_ID', $personId)->where('REGULARISE', 0)
            ->where(fn ($q) => $q->where('ANNEE', $year)->orWhereYear('DATE_REGUL', $year))->exists();

        return $former || $rejections;
    }

    /** @return array<string, mixed> */
    public function fiscal(int $personId, int $year): array
    {
        $p = DB::table('pompier as p')->leftJoin('type_civilite as tc', 'tc.TC_ID', '=', 'p.P_CIVILITE')
            ->where('p.P_ID', $personId)->first(['p.*', 'tc.TC_LIBELLE']);
        $amount = $this->duesPaid($personId, $year);
        if ($p === null || $amount === null) {
            return $this->document(null, []);
        }
        $section = (int) $p->P_SECTION;
        $signatory = $this->signatory($section);
        $organisation = (string) (app(OrganisationSetupService::class)->identity()['organisation_name'] ?? '') ?: (string) config('app.name');

        $page = [
            'title' => __('attestation.title_fiscal'),
            'subtitle' => __('attestation.fiscal_subtitle', ['year' => $year]),
            'intro' => __('attestation.fiscal_intro', ['organisation' => $organisation]),
            'person' => trim(($p->TC_LIBELLE ?? '').' '.mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM),
            'personDetail' => trim(implode(' ', array_filter([$p->P_ADDRESS, $p->P_ZIP_CODE, $p->P_CITY]))),
            'paragraphs' => [__('attestation.fiscal_amount', ['year' => $year, 'amount' => number_format($amount, 2, ',', ' ')])],
            'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => '31/12/'.$year]),
            'signatory' => $signatory['lines'],
            'reference' => __('attestation.reference_fiscal', ['year' => $year, 'id' => $personId]),
        ];

        return $this->document(Section::find($section), [$page], 'attestation-fiscale-'.$year.'-'.$personId.'.pdf');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** @param  list<array<string, mixed>>  $pages @return array<string, mixed> */
    private function document(?Section $section, array $pages, string $filename = 'attestation.pdf'): array
    {
        $signature = null;
        $file = basename(trim((string) $section?->S_IMAGE_SIGNATURE));
        if ($section !== null && $file !== '' && Storage::disk('local')->exists("sections/{$section->S_ID}/images/{$file}")) {
            $signature = route('organization.sections.signature', $section->S_ID);
        }

        return [
            'letterhead' => $this->export->letterheadConfig($section),
            'signature' => $signature,
            'pages' => $pages,
            'filename' => $filename,
            'labels' => ['generating' => __('attestation.generating'), 'error' => __('attestation.error')],
        ];
    }

    /**
     * Who signs for the section: the holder of its chief role, the section
     * name and its city (legacy: section_role GP_ID 102).
     *
     * @return array{intro: string, lines: list<string>, city: string, name: string, role: string}
     */
    public function signatory(int $sectionId): array
    {
        $section = DB::table('section')->where('S_ID', $sectionId)->first(['S_DESCRIPTION', 'S_CITY', 'S_PARENT']);
        $chief = DB::table('ob_user_assignment as ua')->join('ob_group as g', 'g.id', '=', 'ua.group_id')
            ->join('pompier as p', 'p.P_ID', '=', 'ua.person_id')
            ->where('ua.section_id', $sectionId)->where('g.kind', 'role')
            ->orderBy('g.ordering')->orderBy('g.id')->first(['p.P_PRENOM', 'p.P_NOM', 'g.name']);
        $sectionName = (string) ($section->S_DESCRIPTION ?? '');
        $city = (string) ($section->S_CITY ?? '');
        if ($city === '' && ($section->S_PARENT ?? null) !== null) {
            $city = (string) DB::table('section')->where('S_ID', $section->S_PARENT)->value('S_CITY');
        }

        $name = $chief ? trim($chief->P_PRENOM.' '.mb_strtoupper((string) $chief->P_NOM)) : '';
        $role = $chief ? (string) $chief->name : '';

        return [
            'intro' => trim(($name !== '' ? $name.', ' : '').($role !== '' ? $role.' - ' : '').$sectionName, ' -,'),
            'lines' => array_values(array_filter([$name, trim($role.($role !== '' && $sectionName !== '' ? ', ' : '').$sectionName)])),
            'city' => $city,
            'name' => $name,
            'role' => $role,
        ];
    }

    private function period(?string $from, ?string $to): string
    {
        if ($from === null) {
            return '';
        }
        $a = Carbon::parse($from);
        $b = Carbon::parse($to ?: $from);

        return $a->isSameDay($b)
            ? __('attestation.on', ['date' => $a->format('d/m/Y')])
            : __('attestation.from_to', ['from' => $a->format('d/m/Y'), 'to' => $b->format('d/m/Y')]);
    }
}
