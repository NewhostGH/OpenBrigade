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

use App\Models\Section;
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Attestations (legacy pdf_attestation_formation.php,
 * pdf_attestation_fiscale.php, pdf_document.php modes 19 and 20: membership
 * receipt and dues invoice) as page descriptions, drawn by pdf() from
 * resources/views/pdf/attestation.blade.php on the section letterhead.
 *
 * A page: title, optional subtitle, paragraphs, the person's name in bold,
 * optional lines (label, amount) ruled like an invoice,
 * "Fait à … le …", the signatory (name, title, signature image) and a
 * reference line.
 */
class AttestationService
{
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

        return $this->document(Section::find((int) $event->S_ID), $pages, 'attestations-'.$code);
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

        return $this->document(Section::find($section), [$page], 'attestation-'.$recordId);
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
        $p = $this->member($personId);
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
            'person' => $this->fullName($p),
            'personDetail' => $this->address($p),
            'paragraphs' => [__('attestation.fiscal_amount', ['year' => $year, 'amount' => number_format($amount, 2, ',', ' ')])],
            'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => '31/12/'.$year]),
            'signatory' => $signatory['lines'],
            'reference' => __('attestation.reference_fiscal', ['year' => $year, 'id' => $personId]),
        ];

        return $this->document(Section::find($section), [$page], 'attestation-fiscale-'.$year.'-'.$personId);
    }

    // ── Membership and dues ──────────────────────────────────────────────────

    /**
     * Membership receipt (legacy pdf_document.php mode 19): member since the
     * engagement date, or from / to for a former member.
     *
     * @return array<string, mixed>
     */
    public function membership(int $personId): array
    {
        $p = $this->member($personId);
        if ($p === null) {
            return $this->document(null, []);
        }
        $section = (int) $p->P_SECTION;
        $signatory = $this->signatory($section);
        $since = $p->P_DATE_ENGAGEMENT ? Carbon::parse($p->P_DATE_ENGAGEMENT)->format('d/m/Y') : null;
        $until = $p->P_FIN ? Carbon::parse($p->P_FIN)->format('d/m/Y') : null;

        $text = match (true) {
            (int) $p->P_OLD_MEMBER > 0 && $since !== null && $until !== null => __('attestation.membership_former', ['from' => $since, 'to' => $until]),
            (int) $p->P_OLD_MEMBER > 0 => __('attestation.membership_former_undated'),
            $since !== null => __('attestation.membership_since', ['date' => $since]),
            default => __('attestation.membership_current'),
        };

        $page = [
            'title' => __('attestation.title_membership'),
            'intro' => __('attestation.undersigned', ['signatory' => $signatory['intro']]),
            'person' => $this->fullName($p),
            'personDetail' => $this->address($p),
            'paragraphs' => [$text],
            'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => now()->format('d/m/Y')]),
            'signatory' => $signatory['lines'],
            'reference' => __('attestation.reference_membership', ['id' => $personId]),
        ];

        return $this->document(Section::find($section), [$page], 'recu-adhesion-'.$personId);
    }

    /**
     * Invoice of one dues payment (legacy pdf_document.php mode 20). Empty
     * for a refund or a payment of another member.
     *
     * @return array<string, mixed>
     */
    public function duesInvoice(int $personId, int $paymentId): array
    {
        $p = $this->member($personId);
        $pay = DB::table('personnel_cotisation as pc')
            ->leftJoin('periode as pe', 'pe.P_CODE', '=', 'pc.PERIODE_CODE')
            ->leftJoin('type_paiement as tp', 'tp.TP_ID', '=', 'pc.TP_ID')
            ->where(['pc.PC_ID' => $paymentId, 'pc.P_ID' => $personId, 'pc.REMBOURSEMENT' => 0])
            ->first(['pc.*', 'pe.P_DESCRIPTION as PERIODE', 'tp.TP_DESCRIPTION']);
        if ($p === null || $pay === null) {
            return $this->document(null, []);
        }
        $section = (int) $p->P_SECTION;
        $signatory = $this->signatory($section);
        $amount = round((float) $pay->MONTANT, 2);
        $sectionName = (string) DB::table('section')->where('S_ID', $section)->value('S_DESCRIPTION');

        $paragraphs = [__('attestation.invoice_words', ['words' => $this->inWords($amount)])];
        $payment = trim(($pay->TP_DESCRIPTION ?? '').' '.($pay->NUM_CHEQUE ?? ''));
        if ($payment !== '') {
            $paragraphs[] = __('attestation.invoice_payment', ['payment' => $payment])
                .($pay->PC_DATE ? ' '.__('attestation.on', ['date' => Carbon::parse($pay->PC_DATE)->format('d/m/Y')]) : '').'.';
        }
        if (trim((string) ($pay->COMMENTAIRE ?? '')) !== '') {
            $paragraphs[] = trim((string) $pay->COMMENTAIRE);
        }

        $page = [
            'title' => __('attestation.title_invoice'),
            'intro' => __('attestation.invoice_intro', ['section' => $sectionName]),
            'person' => $this->fullName($p),
            'personDetail' => $this->address($p),
            'lines' => [[
                trim(__('attestation.invoice_line', ['period' => (string) ($pay->PERIODE ?? ''), 'year' => $pay->ANNEE])),
                number_format($amount, 2, ',', ' ').' €',
            ]],
            'paragraphs' => $paragraphs,
            'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => now()->format('d/m/Y')]),
            'signatory' => $signatory['lines'],
            'reference' => __('attestation.reference_invoice', ['year' => $pay->ANNEE, 'id' => $paymentId]),
        ];

        return $this->document(Section::find($section), [$page], 'facture-cotisation-'.$pay->ANNEE.'-'.$paymentId);
    }

    private function member(int $personId): ?object
    {
        return DB::table('pompier as p')->leftJoin('type_civilite as tc', 'tc.TC_ID', '=', 'p.P_CIVILITE')
            ->where('p.P_ID', $personId)->first(['p.*', 'tc.TC_LIBELLE']);
    }

    private function fullName(object $p): string
    {
        return trim(($p->TC_LIBELLE ?? '').' '.mb_strtoupper((string) $p->P_NOM).' '.$p->P_PRENOM);
    }

    private function address(object $p): string
    {
        return trim(implode(' ', array_filter([$p->P_ADDRESS ?? null, $p->P_ZIP_CODE ?? null, $p->P_CITY ?? null])));
    }

    /** « soixante euros et cinquante centimes »; the figures when the intl extension is missing. */
    private function inWords(float $amount): string
    {
        $euros = (int) floor($amount);
        $cents = (int) round(($amount - $euros) * 100);
        if ($cents === 100) {
            $euros++;
            $cents = 0;
        }
        if (! class_exists(\NumberFormatter::class)) {
            return number_format($amount, 2, ',', ' ').' €';
        }
        $spell = new \NumberFormatter('fr_FR', \NumberFormatter::SPELLOUT);

        return trans_choice('attestation.words_euros', $euros, ['n' => $spell->format($euros)])
            .($cents > 0 ? ' '.trans_choice('attestation.words_cents', $cents, ['n' => $spell->format($cents)]) : '');
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * A document: its pages, the section whose letterhead and signature it is drawn with,
     * and the file name (without .pdf).
     *
     * @param  list<array<string, mixed>>  $pages
     * @return array{section: int, signature: ?string, pages: list<array<string, mixed>>, filename: string}
     */
    public function document(?Section $section, array $pages, string $filename = 'attestation'): array
    {
        $signature = null;
        $file = basename(trim((string) $section?->S_IMAGE_SIGNATURE));
        if ($section !== null && $file !== '' && Storage::disk('local')->exists("sections/{$section->S_ID}/images/{$file}")) {
            $signature = Storage::disk('local')->path("sections/{$section->S_ID}/images/{$file}");
        }

        return [
            'section' => (int) ($section->S_ID ?? 0),
            'signature' => $signature,
            'pages' => $pages,
            'filename' => $filename,
        ];
    }

    /**
     * Draw a document() on the section's letterhead.
     *
     * @param  array<string, mixed>  $document
     */
    public function pdf(array $document): string
    {
        $pages = (array) $document['pages'];

        return app(DocumentModelService::class)->onLetterhead(
            (int) $document['section'],
            view('pdf.attestation', ['pages' => $pages])->render(),
            (string) ($pages[0]['title'] ?? ''),
            isset($document['signature']) ? (string) $document['signature'] : null,
        );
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
            'intro' => trim(($name !== '' ? $name.', ' : '').Typography::join($role, $sectionName), ' ,'),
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
