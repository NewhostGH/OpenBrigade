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
use App\Support\Notifications\TemplateRenderer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Letter to a new member (#127, legacy pdf_courrier_nouvel_adherent.php): the
 * template « Courrier au nouvel adhérent » (Administration ▸ Modèles de
 * documents) with the member's ##tags## filled in, drawn on the section
 * letterhead by DocumentModelService (server PDF).
 */
class MemberLetterService
{
    public const TEMPLATE = 'courrier_nouvel_adherent';

    /** Tags offered by the template editor (filled in by tags()), plus ##signature##. */
    public const TAGS = [
        'membre.civilite', 'membre.nom', 'membre.prenom', 'membre.adresse', 'membre.code_postal', 'membre.ville',
        'membre.identifiant', 'membre.date_adhesion',
        'cotisation.montant', 'cotisation.mensualite', 'cotisation.mode', 'cotisation.prelevement',
        'section.nom', 'section.ville', 'section.responsable', 'section.responsable_titre',
        'organisation.nom', 'application.url', 'date.jour', 'signature',
    ];

    public function __construct(
        private readonly AttestationService $attestations,
        private readonly DirectDebitService $debits,
    ) {}

    /**
     * Tags of a member; null when the member does not exist.
     *
     * @return array<string, scalar|null>|null
     */
    public function tags(int $personId): ?array
    {
        $p = DB::table('pompier as p')->leftJoin('type_civilite as tc', 'tc.TC_ID', '=', 'p.P_CIVILITE')
            ->leftJoin('type_paiement as tp', 'tp.TP_ID', '=', 'p.TP_ID')
            ->where('p.P_ID', $personId)->first(['p.*', 'tc.TC_LIBELLE', 'tp.TP_DESCRIPTION']);
        if ($p === null) {
            return null;
        }
        $section = DB::table('section')->where('S_ID', $p->P_SECTION)->first(['S_ID', 'S_PARENT', 'S_DESCRIPTION']);
        $signatory = $this->attestations->signatory((int) $p->P_SECTION);

        // Legacy: the engagement date, else the first dues payment, else today.
        $joined = $p->P_DATE_ENGAGEMENT
            ?: DB::table('personnel_cotisation')->where(['P_ID' => $personId, 'REMBOURSEMENT' => 0])->min('PC_DATE')
            ?: now()->toDateString();
        $dues = $this->debits->tariff((int) $p->P_SECTION, ($section->S_PARENT ?? null) ? (int) $section->S_PARENT : null, (string) ($p->P_PROFESSION ?? ''));
        $money = fn (float $n): string => number_format($n, 2, ',', ' ');
        $debit = (int) ($p->TP_ID ?? 0) === DirectDebitService::TP_DEBIT;

        return [
            'membre.civilite' => (string) ($p->TC_LIBELLE ?? ''),
            'membre.nom' => mb_strtoupper((string) $p->P_NOM),
            'membre.prenom' => (string) $p->P_PRENOM,
            'membre.adresse' => (string) ($p->P_ADDRESS ?? ''),
            'membre.code_postal' => (string) ($p->P_ZIP_CODE ?? ''),
            'membre.ville' => (string) ($p->P_CITY ?? ''),
            'membre.identifiant' => (string) ($p->P_CODE ?? ''),
            'membre.date_adhesion' => Carbon::parse($joined)->format('d/m/Y'),
            'cotisation.montant' => $dues > 0 ? $money($dues) : '',
            'cotisation.mensualite' => $dues > 0 ? $money(round($dues / 12, 2)) : '',
            'cotisation.mode' => (string) ($p->TP_DESCRIPTION ?? ''),
            'cotisation.prelevement' => $debit ? __('common.yes') : '',
            'section.nom' => (string) ($section->S_DESCRIPTION ?? ''),
            'section.ville' => $signatory['city'],
            'section.responsable' => $signatory['name'],
            'section.responsable_titre' => $signatory['role'],
            'organisation.nom' => (string) (app(OrganisationSetupService::class)->identity()['organisation_name'] ?? '') ?: (string) config('app.name'),
            'application.url' => (string) config('app.url'),
            'date.jour' => now()->format('d/m/Y'),
        ];
    }

    /** The template with the member's tags filled in; ##signature## is kept for the PDF. */
    public function body(int $personId): ?string
    {
        $tags = $this->tags($personId);
        if ($tags === null) {
            return null;
        }
        $section = (int) DB::table('pompier')->where('P_ID', $personId)->value('P_SECTION');
        $template = (string) app(DocumentModelService::class)->resolve(self::TEMPLATE, $section)->body_html;

        return TemplateRenderer::render($template, $tags + ['signature' => '##signature##'], [], true);
    }

    /**
     * The letter as a server PDF (#118) on the member's section model, signed with the section's
     * signature image when it has one.
     *
     * @return array{bytes: string, filename: string}|null
     */
    public function pdf(int $personId): ?array
    {
        $html = $this->body($personId);
        if ($html === null) {
            return null;
        }
        $sid = (int) DB::table('pompier')->where('P_ID', $personId)->value('P_SECTION');
        $models = app(DocumentModelService::class);

        return [
            'bytes' => $models->render($models->resolve(self::TEMPLATE, $sid), $sid, [], [], __('convention.member_letter.title'),
                $html, app(ConventionService::class)->signaturePath($sid)),
            'filename' => 'courrier-nouvel-adherent-'.$personId.'.pdf',
        ];
    }
}
