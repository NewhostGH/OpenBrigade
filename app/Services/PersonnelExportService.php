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

namespace App\Services;

use App\Models\Personnel;
use App\Models\Section;
use App\Support\Documents\DocumentTypes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sabre\VObject\Component\VCard;

class PersonnelExportService
{
    // ── VCard ─────────────────────────────────────────────────────────────────

    public function buildVcard(Personnel $personnel): string
    {
        $vcard = new VCard([
            'FN' => trim(mb_strtoupper($personnel->P_NOM).' '.Str::ucfirst(mb_strtolower($personnel->P_PRENOM))),
            'N' => [mb_strtoupper($personnel->P_NOM), Str::ucfirst(mb_strtolower($personnel->P_PRENOM)), '', '', ''],
        ]);

        if ($personnel->P_EMAIL) {
            $vcard->add('EMAIL', $personnel->P_EMAIL, ['TYPE' => ['work', 'pref']]);
        }
        if ($personnel->P_PHONE) {
            $vcard->add('TEL', $personnel->P_PHONE, ['TYPE' => ['cell']]);
        }
        if ($personnel->P_PHONE2) {
            $vcard->add('TEL', $personnel->P_PHONE2, ['TYPE' => ['home']]);
        }
        if ($personnel->P_ADDRESS || $personnel->P_CITY) {
            $vcard->add('ADR', ['', '', $personnel->P_ADDRESS ?? '', $personnel->P_CITY ?? '', '', $personnel->P_ZIP_CODE ?? '', ''], ['TYPE' => ['home']]);
        }
        if ($personnel->P_BIRTHDATE) {
            $vcard->add('BDAY', $personnel->P_BIRTHDATE->format('Ymd'));
        }

        $section = $personnel->section;
        if ($section) {
            $vcard->add('ORG', [config('app.name'), $section->S_DESCRIPTION]);
        }

        return $vcard->serialize();
    }

    // ── QR-code payload ───────────────────────────────────────────────────────

    /**
     * Human-readable identity card encoded into a personnel QR code, mirroring
     * the legacy `extract_qr_code()` "data" payload (fonctions.php). Empty fields
     * are omitted so the code stays as small as the available data allows.
     */
    public function buildQrText(Personnel $personnel): string
    {
        $prenom = Str::ucfirst(mb_strtolower((string) $personnel->P_PRENOM));
        $prenom2 = trim((string) $personnel->P_PRENOM2);
        if ($prenom2 !== '' && $prenom2 !== 'none') {
            $prenom .= ' '.ucfirst(mb_strtolower($prenom2));
        }

        $lines = [
            trim($personnel->civiliteLabel().' '.$prenom.' '.mb_strtoupper((string) $personnel->P_NOM)),
        ];

        if ($personnel->P_BIRTHDATE || $personnel->P_BIRTHPLACE) {
            $born = $personnel->P_SEXE === 'F' ? __('messages.personnel_export.nee') : __('messages.personnel_export.ne');
            if ($personnel->P_BIRTHDATE) {
                $born .= ' le '.$personnel->P_BIRTHDATE->format('d-m-Y');
            }
            if ($personnel->P_BIRTHPLACE) {
                $born .= ' '.__('messages.personnel_export.born_in', ['place' => $personnel->P_BIRTHPLACE]);
            }
            $lines[] = $born;
        }

        if ($personnel->country?->NAME) {
            $lines[] = __('messages.personnel_export.nationality', ['country' => $personnel->country->NAME]);
        }
        if ($personnel->section?->S_CODE) {
            $lines[] = 'Section : '.$personnel->section->S_CODE;
        }
        if ($personnel->P_ADDRESS) {
            $lines[] = 'Adresse : '.$personnel->P_ADDRESS;
            $lines[] = trim(($personnel->P_ZIP_CODE ?? '').' '.($personnel->P_CITY ?? ''));
        }
        if ($personnel->P_EMAIL) {
            $lines[] = 'Email : '.$personnel->P_EMAIL;
        }
        if ($personnel->P_PHONE) {
            $lines[] = __('messages.personnel_export.phone', ['phone' => $personnel->P_PHONE]);
        }

        return implode("\n", array_filter($lines, fn ($line) => trim($line) !== ''));
    }

    // ── Livret data (client-side PDF) ─────────────────────────────────────────

    public function logbookData(Personnel $personnel): array
    {
        $pid = (int) $personnel->P_ID;

        $medals = DB::table('agrement as a')
            ->join('type_agrement as ta', 'a.TA_CODE', '=', 'ta.TA_CODE')
            ->join('section as s2', 'a.S_ID', '=', 's2.S_ID')
            ->join('pompier as p', 'p.P_ID', '=', DB::raw($pid))
            ->join('section as s', 'p.P_SECTION', '=', 's.S_ID')
            ->where('ta.CA_CODE', '_MED')
            ->whereRaw('(a.S_ID = s.S_ID OR a.S_ID = s.S_PARENT)')
            ->select(
                'ta.TA_DESCRIPTION', 'a.A_COMMENT',
                DB::raw("DATE_FORMAT(a.A_DEBUT, '%d-%m-%Y') as A_DEBUT"),
                's2.S_DESCRIPTION'
            )
            ->get();

        $indivMedals = DB::table('qualification as q')
            ->join('poste as p', 'q.PS_ID', '=', 'p.PS_ID')
            ->join('equipe as e', 'p.EQ_ID', '=', 'e.EQ_ID')
            ->where('q.P_ID', $pid)
            ->where('e.EQ_NOM', __('messages.personnel_export.medailles_recompenses'))
            ->where(function ($qb) {
                $qb->whereNull('q.Q_EXPIRATION')->orWhere('q.Q_EXPIRATION', '>=', now());
            })
            ->orderBy('e.EQ_ID')
            ->select('p.TYPE', 'p.DESCRIPTION')
            ->get();

        $diplomes = DB::table('personnel_formation as pf')
            ->join('type_formation as tf', 'pf.TF_CODE', '=', 'tf.TF_CODE')
            ->join('poste as p', 'pf.PS_ID', '=', 'p.PS_ID')
            ->where('pf.P_ID', $pid)
            ->whereNotNull('pf.PF_DIPLOME')
            ->where('pf.PF_DIPLOME', '<>', '')
            ->select(
                'p.TYPE', 'p.DESCRIPTION',
                DB::raw("DATE_FORMAT(pf.PF_DATE, '%d-%m-%Y') as PF_DATE"),
                'pf.PF_DIPLOME', 'pf.PF_RESPONSABLE', 'pf.PF_LIEU'
            )
            ->get();

        $qualifications = DB::table('qualification as q')
            ->join('poste as p', 'q.PS_ID', '=', 'p.PS_ID')
            ->join('equipe as e', 'p.EQ_ID', '=', 'e.EQ_ID')
            ->where('q.P_ID', $pid)
            ->where('e.EQ_NOM', '<>', __('messages.personnel_export.medailles_recompenses'))
            ->where(function ($qb) {
                $qb->whereNull('q.Q_EXPIRATION')->orWhere('q.Q_EXPIRATION', '>=', now());
            })
            ->orderBy('e.EQ_ID')->orderBy('p.PH_CODE', 'desc')->orderBy('p.PH_LEVEL', 'desc')->orderBy('p.PS_ORDER')
            ->select(
                'e.EQ_NOM', 'p.TYPE', 'p.DESCRIPTION',
                DB::raw("DATE_FORMAT(q.Q_EXPIRATION, '%d-%m-%Y') as Q_EXPIRATION")
            )
            ->get();

        $oneYearAgo = now()->subYear()->format('Y-m-d');
        $today = now()->format('Y-m-d');

        $formations = $this->getActivities($pid, 'C_FOR', $oneYearAgo, $today);
        $secours = $this->getActivities($pid, 'C_SEC', $oneYearAgo, $today);
        $operations = $this->getActivities($pid, 'C_OPE', $oneYearAgo, $today);

        $categories = DB::table('categorie_evenement')->orderBy('CEV_CODE')->select('CEV_CODE', 'CEV_DESCRIPTION')->get();
        $currentYear = (int) date('Y');

        // 5-year summary: [category_code => [year => hours]]
        $summaryData = [];
        foreach ($categories as $cat) {
            $summaryData[$cat->CEV_CODE] = [];
            for ($i = 4; $i >= 0; $i--) {
                $yr = $currentYear - $i;
                $summaryData[$cat->CEV_CODE][$yr] = $this->getHoursForYear($pid, $cat->CEV_CODE, $yr);
            }
        }

        $civilite = DB::table('type_civilite')
            ->where('TC_ID', $personnel->P_CIVILITE)
            ->value('TC_LIBELLE') ?? '';

        $section = $personnel->section;
        $departement = $section->parent->S_DESCRIPTION ?? $section?->S_DESCRIPTION;

        return [
            'nom' => mb_strtoupper($personnel->P_NOM),
            'prenom' => Str::ucfirst(mb_strtolower($personnel->P_PRENOM)),
            'civilite' => $civilite,
            'code' => $personnel->P_CODE,
            'grade' => $personnel->P_GRADE,
            'birthdate' => $personnel->P_BIRTHDATE?->format('d/m/Y'),
            'birthplace' => trim(($personnel->P_BIRTHPLACE ?? '').($personnel->P_BIRTH_DEP ? ' ('.$personnel->P_BIRTH_DEP.')' : '')),
            'address' => $personnel->P_ADDRESS,
            'zip_city' => trim(($personnel->P_ZIP_CODE ?? '').' '.($personnel->P_CITY ?? '')),
            'phone' => $personnel->P_PHONE,
            'email' => $personnel->P_EMAIL,
            'date_engagement' => $personnel->P_DATE_ENGAGEMENT?->format('d-m-Y'),
            'section' => $section?->S_DESCRIPTION,
            'antenne' => $section?->S_DESCRIPTION,
            'departement' => $departement,
            'letterhead' => $this->letterheadConfig($section),
            'photo_url' => $this->resolvePhotoUrl($personnel),
            'medals' => $medals,
            'indiv_medals' => $indivMedals,
            'diplomes' => $diplomes,
            'qualifications' => $qualifications,
            'formations' => $formations,
            'secours' => $secours,
            'operations' => $operations,
            'summary_5y' => [
                'categories' => $categories->map(fn ($c) => ['code' => $c->CEV_CODE, 'label' => ucfirst(mb_strtolower($c->CEV_DESCRIPTION))])->values(),
                'data' => $summaryData,
            ],
        ];
    }

    // ── Carte data (client-side PDF) ──────────────────────────────────────────

    /**
     * A member card for DocumentModelService::renderCards(): the badge model of the member's
     * section, the tags, the photo file and the QR code (the member's profile address).
     *
     * @return array{model: \stdClass, tags: array<string, string>, photo: ?string, qr: string}
     */
    public function cardRecord(Personnel $personnel): array
    {
        $photo = trim((string) $personnel->P_PHOTO);
        $path = $photo !== '' ? storage_path('app/private/profile_pictures/'.basename($photo)) : null;

        return [
            'model' => app(DocumentModelService::class)->resolve(DocumentTypes::BADGE, (int) $personnel->P_SECTION),
            'tags' => [
                'membre.nom' => mb_strtoupper((string) $personnel->P_NOM),
                'membre.prenom' => Str::ucfirst(mb_strtolower((string) $personnel->P_PRENOM)),
                'membre.grade' => (string) $personnel->P_GRADE,
                'membre.numero' => (string) $personnel->P_CODE,
                'membre.section' => (string) $personnel->section?->S_DESCRIPTION,
                'organisation.nom' => (string) (app(OrganisationSetupService::class)->identity()['organisation_name'] ?? '') ?: (string) config('app.name'),
                'annee' => (string) now()->year,
            ],
            'photo' => $path !== null && is_file($path) ? $path : null,
            'qr' => route('personnel.show', $personnel->P_ID),
        ];
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Letterhead ("Papier à entête") config for client-side pdf-lib rendering.
     * Falls back to the generic public/pdf/pdf_page.pdf when the section has
     * no custom letterhead. Margins follow the legacy eBrigade defaults.
     * Public: also used by the bilan annuel PDFs (StatisticsController).
     */
    public function letterheadConfig(?Section $section): array
    {
        // The section's « Papier à en-tête » model (unified editor), drawn as a one-page PDF
        // the browser generators put under their text; else the generic page.
        $sid = (int) ($section->S_ID ?? 0);
        $model = app(DocumentModelService::class)->resolve(DocumentTypes::LETTERHEAD, $sid);
        $m = $model->page['margins'];

        return [
            'pdf_url' => $model->id ? route('organization.sections.letterhead', $sid) : asset('pdf/pdf_page.pdf'),
            'marge_top' => 15.0,
            'marge_left' => (float) $m['left'],
            'texte_top' => (float) $m['top'],
            'texte_bottom' => (float) $m['bottom'],
        ];
    }

    private function resolvePhotoUrl(Personnel $personnel): ?string
    {
        if (! $personnel->P_PHOTO) {
            return null;
        }

        return route('personnel.photo', $personnel->P_ID);
    }

    private function getActivities(int $pid, string $cevCode, string $from, string $to)
    {
        return DB::table('evenement_participation as ep')
            ->join('evenement_horaire as eh', 'ep.EH_ID', '=', 'eh.EH_ID')
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->join('type_evenement as te', 'e.TE_CODE', '=', 'te.TE_CODE')
            ->leftJoin('type_participation as tp', 'ep.TP_ID', '=', 'tp.TP_ID')
            ->leftJoin('type_formation as tf', 'e.TF_CODE', '=', 'tf.TF_CODE')
            ->where('ep.P_ID', $pid)
            ->where('te.CEV_CODE', $cevCode)
            ->where('e.E_CANCELED', 0)
            ->where('ep.EP_ABSENT', 0)
            ->where('ep.EP_FLAG1', 0)
            ->where('e.E_VISIBLE_INSIDE', 1)
            ->whereRaw("DATE_FORMAT(eh.EH_DATE_FIN, '%Y-%m-%d') BETWEEN ? AND ?", [$from, $to])
            ->orderBy('eh.EH_DATE_DEBUT', 'desc')
            ->select(
                'e.E_LIBELLE', 'e.E_LIEU', 'te.TE_LIBELLE', 'te.TE_CODE',
                DB::raw("DATE_FORMAT(COALESCE(ep.EP_DATE_DEBUT, eh.EH_DATE_DEBUT), '%d-%m-%Y') as datedeb"),
                'eh.EH_DUREE', 'ep.EP_DUREE',
                'tp.TP_LIBELLE', 'tf.TF_LIBELLE', 'tf.TF_CODE'
            )
            ->get();
    }

    private function getHoursForYear(int $pid, string $cevCode, int $year): int
    {
        $rows = DB::table('evenement_participation as ep')
            ->join('evenement_horaire as eh', 'ep.EH_ID', '=', 'eh.EH_ID')
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->join('type_evenement as te', 'e.TE_CODE', '=', 'te.TE_CODE')
            ->where('ep.P_ID', $pid)
            ->where('te.CEV_CODE', $cevCode)
            ->where('e.E_CANCELED', 0)
            ->where('ep.EP_ABSENT', 0)
            ->where('ep.EP_FLAG1', 0)
            ->where('e.E_VISIBLE_INSIDE', 1)
            ->where('te.TE_CODE', '<>', 'MC')
            ->whereRaw('YEAR(eh.EH_DATE_FIN) = ?', [$year])
            ->select('eh.EH_DUREE', 'ep.EP_DUREE')
            ->get();

        $total = 0;
        foreach ($rows as $r) {
            $total += ($r->EP_DUREE > 0) ? $r->EP_DUREE : $r->EH_DUREE;
        }

        return (int) round($total);
    }
}
