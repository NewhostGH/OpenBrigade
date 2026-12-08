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
use App\Models\User;
use App\Support\Audit;
use App\Support\Notifications\EmailHtmlSanitizer;
use App\Support\Notifications\TemplateRenderer;
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use stdClass;

/**
 * Editable conventions (legacy pdf_document.php modes 6 and 26 with the
 * texts of config_doc.php): the activity's convention is its own copy of the
 * template (Administration ▸ Modèles de documents) with the ##tags## filled
 * in; it can be edited before printing, and drawn as PDF on the server (DocumentModelService).
 */
class ConventionService
{
    /** Tags offered by the editors (filled in by tags()), plus ##signature##. */
    public const TAGS = [
        'activite.libelle', 'activite.type', 'activite.dates', 'activite.duree', 'activite.lieu', 'activite.adresse',
        'activite.convention', 'activite.responsable', 'activite.responsable_tel', 'activite.contact',
        'activite.nb_intervenants', 'activite.nb_vpsp', 'activite.nb_autres_vehicules', 'activite.moyens_installation',
        'activite.clauses', 'activite.clauses2', 'activite.repas', 'activite.transport', 'activite.tarif',
        'client.nom', 'client.adresse', 'client.code_postal', 'client.ville', 'client.telephone', 'client.email', 'client.representant',
        'section.nom', 'section.code', 'section.adresse', 'section.code_postal', 'section.ville', 'section.telephone', 'section.email',
        'section.responsable', 'section.responsable_titre',
        'devis.montant', 'formation.type', 'formation.nb_stagiaires', 'formation.stagiaires', 'formation.formateurs', 'formation.total',
        'date.jour', 'signature',
    ];

    /** Whether the activity's type prints a convention (type flag CONVENTION, main activity only). */
    public function applies(stdClass $event): bool
    {
        return (int) ($event->E_PARENT ?? 0) === 0
            && (int) DB::table('type_evenement')->where('TE_CODE', $event->TE_CODE)->value('CONVENTION') === 1;
    }

    /** Legacy: training activities use the training convention, every other type the DPS one. */
    public function templateKey(stdClass $event): string
    {
        return $event->TE_CODE === 'FOR' ? 'convention_formation' : 'convention_dps';
    }

    /** The section's model of the convention (unified editor): name and body_html. */
    public function template(string $key, int $sectionId = 0): ?stdClass
    {
        return app(DocumentModelService::class)->resolve($key, $sectionId);
    }

    /** The saved copy of the activity, if any. */
    public function saved(int $code): ?stdClass
    {
        return DB::table('ob_event_convention')->where('E_CODE', $code)->first();
    }

    /** The text to show: the activity's saved copy, or the template filled in now. */
    public function body(stdClass $event): string
    {
        $saved = $this->saved((int) $event->E_CODE);

        return $this->fill($event, $saved !== null ? (string) $saved->body_html : null);
    }

    /**
     * The template of the activity (or $text, its saved copy, where tags may
     * have been typed) with the tags filled in; ##signature## is kept for the PDF.
     */
    public function fill(stdClass $event, ?string $text = null): string
    {
        $template = $text ?? (string) ($this->template($this->templateKey($event), (int) $event->S_ID)->body_html ?? '');
        [$tags, $lists] = $this->tags($event);

        return TemplateRenderer::render($template, $tags + ['signature' => '##signature##'], $lists, true);
    }

    public function save(int $code, string $html, User $by): void
    {
        DB::table('ob_event_convention')->updateOrInsert(['E_CODE' => $code], [
            'body_html' => EmailHtmlSanitizer::clean($html), 'updated_by' => (int) $by->P_ID, 'updated_at' => now(), 'created_at' => now(),
        ]);
        Audit::activity('convention.saved', ['event' => $code]);
    }

    /** Drop the activity's copy: the text follows the template and the activity again. */
    public function reset(int $code): void
    {
        DB::table('ob_event_convention')->where('E_CODE', $code)->delete();
        Audit::activity('convention.reset', ['event' => $code]);
    }

    /**
     * Tags and lists of an activity, also listed in the editors' tag picker.
     *
     * @return array{0: array<string, scalar|null>, 1: array<string, list<array<string, scalar|null>>>}
     */
    public function tags(stdClass $event): array
    {
        $code = (int) $event->E_CODE;
        $type = DB::table('type_evenement')->where('TE_CODE', $event->TE_CODE)->value('TE_LIBELLE');
        $section = DB::table('section')->where('S_ID', $event->S_ID)->first();
        $client = (int) ($event->C_ID ?? 0) > 0 ? DB::table('company')->where('C_ID', $event->C_ID)->first() : null;
        $shifts = DB::table('evenement_horaire')->where('E_CODE', $code)->orderBy('EH_DATE_DEBUT')->orderBy('EH_ID')->get();
        $chief = $event->E_CHEF ? DB::table('pompier')->where('P_ID', $event->E_CHEF)->first(['P_NOM', 'P_PRENOM', 'P_PHONE']) : null;
        $signatory = app(AttestationService::class)->signatory((int) $event->S_ID);
        $training = DB::table('evenement as e')->leftJoin('poste as p', 'p.PS_ID', '=', 'e.PS_ID')
            ->leftJoin('type_formation as tf', 'tf.TF_CODE', '=', 'e.TF_CODE')
            ->where('e.E_CODE', $code)->first(['p.TYPE as PS_TYPE', 'p.DESCRIPTION as PS_DESC', 'tf.TF_LIBELLE']);
        [$trainees, $trainers] = $this->people($code);
        $quote = DB::table('evenement_facturation')->where('E_ID', $code)->value('devis_montant');
        $money = fn ($n) => number_format((float) $n, 2, ',', ' ');
        $name = fn ($p) => $p ? trim($p->P_PRENOM.' '.mb_strtoupper((string) $p->P_NOM)) : '';

        $dates = trim((string) ($event->E_CUSTOM_HORAIRE ?? '')) !== '' ? (string) $event->E_CUSTOM_HORAIRE
            : $shifts->map(function ($h): string {
                $from = Carbon::parse($h->EH_DATE_DEBUT);
                $to = Carbon::parse($h->EH_DATE_FIN ?: $h->EH_DATE_DEBUT);
                $hours = $h->EH_DEBUT ? ' '.Typography::range(substr((string) $h->EH_DEBUT, 0, 5), substr((string) $h->EH_FIN, 0, 5)) : '';

                return ($from->isSameDay($to) ? $from->format('d/m/Y') : $from->format('d/m/Y').' au '.$to->format('d/m/Y')).$hours;
            })->implode(', ');
        $nbTrainees = count($trainees);
        $yes = fn ($v) => (int) $v === 1 ? 'oui' : '';

        $tags = [
            'activite.libelle' => (string) $event->E_LIBELLE,
            'activite.type' => (string) $type,
            'activite.dates' => $dates,
            'activite.duree' => (string) round((float) $shifts->sum('EH_DUREE'), 1),
            'activite.lieu' => (string) $event->E_LIEU,
            'activite.adresse' => (string) ($event->E_ADDRESS ?? ''),
            'activite.convention' => (string) ($event->E_CONVENTION ?? ''),
            'activite.responsable' => $name($chief),
            'activite.responsable_tel' => (string) ($chief->P_PHONE ?? $event->E_TEL ?? ''),
            'activite.contact' => trim(((string) ($event->E_CONTACT_LOCAL ?? '')).($event->E_CONTACT_TEL ? ' '.__('messages.convention.phone', ['phone' => $event->E_CONTACT_TEL]) : '')),
            'activite.nb_intervenants' => (string) (int) $event->E_NB,
            'activite.nb_vpsp' => (string) ((int) ($event->E_NB_VPSP ?? 0) ?: $this->vehicles($code, true)),
            'activite.nb_autres_vehicules' => (string) ((int) ($event->E_NB_AUTRES_VEHICULES ?? 0) ?: $this->vehicles($code, false)),
            'activite.moyens_installation' => (string) ($event->E_MOYENS_INSTALLATION ?? ''),
            'activite.clauses' => (string) ($event->E_CLAUSES_PARTICULIERES ?? ''),
            'activite.clauses2' => (string) ($event->E_CLAUSES_PARTICULIERES2 ?? ''),
            'activite.repas' => $yes($event->E_REPAS ?? 0),
            'activite.transport' => $yes($event->E_TRANSPORT ?? 0),
            'activite.tarif' => $money($event->E_TARIF),
            'client.nom' => (string) ($client->C_NAME ?? __('convention.client_fallback')),
            'client.adresse' => (string) ($client->C_ADDRESS ?? ''),
            'client.code_postal' => (string) ($client->C_ZIP_CODE ?? ''),
            'client.ville' => (string) ($client->C_CITY ?? ''),
            'client.telephone' => (string) ($client->C_PHONE ?? ''),
            'client.email' => (string) ($client->C_EMAIL ?? ''),
            'client.representant' => trim((string) ($event->E_REPRESENTANT_LEGAL ?? '')) ?: (string) ($client->C_CONTACT_NAME ?? ''),
            'section.nom' => (string) ($section->S_DESCRIPTION ?? ''),
            'section.code' => (string) ($section->S_CODE ?? ''),
            'section.adresse' => trim(($section->S_ADDRESS ?? '').' '.($section->S_ADDRESS_COMPLEMENT ?? '')),
            'section.code_postal' => (string) ($section->S_ZIP_CODE ?? ''),
            'section.ville' => $signatory['city'],
            'section.telephone' => (string) ($section->S_PHONE ?? ''),
            'section.email' => (string) (($section->S_EMAIL2 ?? '') ?: ($section->S_EMAIL ?? '')),
            'section.responsable' => $signatory['name'],
            'section.responsable_titre' => $signatory['role'],
            'devis.montant' => $quote !== null && (float) $quote > 0 ? $money($quote) : '',
            'formation.type' => trim(($training->TF_LIBELLE ?? '').' '.($training->PS_DESC ?? $training->PS_TYPE ?? '')),
            'formation.nb_stagiaires' => (string) $nbTrainees,
            'formation.stagiaires' => implode(', ', array_map($name, $trainees)),
            'formation.formateurs' => implode(', ', array_map($name, $trainers)),
            'formation.total' => $money((float) $event->E_TARIF * $nbTrainees),
            'date.jour' => now()->format('d/m/Y'),
        ];
        $row = fn ($p) => ['personne.nom' => $name($p)];

        return [$tags, ['stagiaires' => array_map($row, $trainees), 'formateurs' => array_map($row, $trainers)]];
    }

    /** Tag names for the editors' picker: [tags, lists => row tags]. @return array{0: list<string>, 1: array<string, list<string>>} */
    public function tagNames(): array
    {
        return [self::TAGS, ['stagiaires' => ['personne.nom'], 'formateurs' => ['personne.nom']]];
    }

    /**
     * The convention as a server PDF: the section's convention model (page, letterhead,
     * header, footer) around the activity's text; the signed copy carries the section's signature.
     *
     * @return array{bytes: string, filename: string}
     */
    public function pdf(stdClass $event, bool $signed): array
    {
        $sid = (int) $event->S_ID;
        $models = app(DocumentModelService::class);

        return [
            'bytes' => $models->render($models->resolve($this->templateKey($event), $sid), $sid, [], [],
                __('convention.title').' '.$event->E_LIBELLE, $this->body($event), $signed ? $this->signaturePath($sid) : null),
            'filename' => 'convention-'.$event->E_CODE.($signed ? '-signee' : '').'.pdf',
        ];
    }

    /** The section's signature image file, if it has one. */
    public function signaturePath(int $sectionId): ?string
    {
        $file = basename(trim((string) DB::table('section')->where('S_ID', $sectionId)->value('S_IMAGE_SIGNATURE')));

        return $file !== '' && Storage::disk('local')->exists("sections/{$sectionId}/images/{$file}")
            ? Storage::disk('local')->path("sections/{$sectionId}/images/{$file}") : null;
    }

    /** Whether the section has a signature image (for the "signed" button). */
    public function hasSignature(int $sectionId): bool
    {
        $file = basename(trim((string) DB::table('section')->where('S_ID', $sectionId)->value('S_IMAGE_SIGNATURE')));

        return $file !== '' && Storage::disk('local')->exists("sections/{$sectionId}/images/{$file}");
    }

    /** @return array{0: list<object>, 1: list<object>} trainees and trainers present */
    private function people(int $code): array
    {
        $rows = DB::table('evenement_participation as ep')->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->leftJoin('type_participation as tp', 'tp.TP_ID', '=', 'ep.TP_ID')
            ->where('ep.E_CODE', $code)
            ->where(fn ($q) => $q->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT'))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'tp.INSTRUCTOR'])->unique('P_ID');

        return [
            $rows->filter(fn ($r) => (int) $r->INSTRUCTOR !== 1)->values()->all(),
            $rows->filter(fn ($r) => (int) $r->INSTRUCTOR === 1)->values()->all(),
        ];
    }

    /** Legacy fallback: vehicles engaged, of the rescue usage or not. */
    private function vehicles(int $code, bool $rescue): int
    {
        return (int) DB::table('evenement_vehicule as ev')->join('vehicule as v', 'v.V_ID', '=', 'ev.V_ID')
            ->join('type_vehicule as tv', 'tv.TV_CODE', '=', 'v.TV_CODE')
            ->where('ev.E_CODE', $code)
            ->where('tv.TV_USAGE', $rescue ? '=' : '<>', 'SECOURS')
            ->distinct()->count('ev.V_ID');
    }
}
