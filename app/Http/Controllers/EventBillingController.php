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

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DocumentModelService;
use App\Services\EventBillingService;
use App\Services\FeatureService;
use App\Services\PdfService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use stdClass;

/**
 * Activité ▸ Facturation (legacy evenement_facturation.php, _detail.php,
 * _num.php, save_detail_facture.php): quote, invoice, reminder and payment
 * of an activity whose type bills a client. Feature `client`; access: the
 * activity's responsables or permission 29 (Comptabilité) in its section.
 */
class EventBillingController extends Controller
{
    public function __construct(private readonly EventBillingService $billing) {}

    /** Whether the Facturation page applies to the activity and $user may open it. */
    public static function allowed(User $user, stdClass $event): bool
    {
        if (! app(FeatureService::class)->isEnabled('client')) {
            return false;
        }
        if (! (int) DB::table('type_evenement')->where('TE_CODE', $event->TE_CODE)->value('CLIENT')) {
            return false;
        }
        $chief = (int) $event->E_CHEF === (int) $user->P_ID
            || DB::table('evenement_chef')->where(['E_CODE' => $event->E_CODE, 'E_CHEF' => $user->P_ID])->exists();

        return $chief || $user->hasPermissionInSection(29, (int) $event->S_ID);
    }

    public function show(Request $request, string $code): View
    {
        $event = $this->event($request, (int) $code);
        $part = in_array($request->query('part'), EventBillingService::PARTS, true) ? (string) $request->query('part') : 'devis';
        $record = $this->billing->record((int) $code);
        $values = $record !== null ? (array) $record : $this->billing->defaults((int) $code);

        $lines = [];
        $totals = [];
        foreach (EventBillingService::LINE_TYPES as $type) {
            $lines[$type] = $this->billing->lines((int) $code, $type);
            $totals[$type] = $this->billing->totals($lines[$type]);
        }

        return view('event.billing', [
            'event' => $event,
            'part' => $part,
            'values' => $values,
            'exists' => $record !== null,
            'stage' => $this->billing->stage($record),
            'lines' => $lines,
            'totals' => $totals,
            'suggestedNumber' => $this->billing->suggestNumber((int) $event->S_ID),
            'lineTypes' => DB::table('type_element_facturable')->orderBy('TEF_NAME')->pluck('TEF_NAME', 'TEF_CODE'),
            // Billable items of the activity's section and its parents (legacy element_facturable).
            'catalogue' => DB::table('element_facturable')->whereIn('S_ID', $this->sectionChain((int) $event->S_ID))->orderBy('EF_NAME')
                ->get(['TEF_CODE', 'EF_NAME', 'EF_PRICE']),
        ]);
    }

    public function savePart(Request $request, string $code, string $part): RedirectResponse
    {
        $event = $this->event($request, (int) $code);
        abort_unless(in_array($part, EventBillingService::PARTS, true), 404);

        $rules = match ($part) {
            'devis', 'facture' => $this->clientRules($part) + [
                $part.'_lieu' => ['nullable', 'string', 'max:50'],
                $part.'_date_heure' => ['nullable', 'string', 'max:500'],
                $part.'_date' => ['nullable', 'date'],
                $part.'_numero' => ['nullable', 'string', 'max:20'],
                $part.'_acompte' => ['nullable', 'numeric', 'min:0'],
                $part.'_comment' => ['nullable', 'string', 'max:250'],
            ] + ($part === 'devis' ? ['devis_url' => ['nullable', 'string', 'max:250']] : []),
            'relance' => ['relance_date' => ['nullable', 'date'], 'relance_num' => ['nullable', 'integer', 'min:0', 'max:9'], 'relance_comment' => ['nullable', 'string', 'max:250']],
            default => ['paiement_date' => ['nullable', 'date'], 'paiement_comment' => ['nullable', 'string', 'max:250']],
        };
        $values = $request->validate($rules);
        if ($part === 'devis') {
            $values['devis_accepte'] = $request->boolean('devis_accepte') ? 1 : 0;
        }
        if ($part === 'facture' && $this->billing->numberTaken((int) $event->S_ID, (string) ($values['facture_numero'] ?? ''), (int) $code)) {
            return back()->withInput()->with('error', __('billing.number_taken', ['number' => $values['facture_numero']]));
        }

        $this->billing->savePart((int) $code, $part, $values, $request->user());

        return redirect()->route('event.show', [$code, 'tab' => 'billing', 'part' => $part])->with('success', __('billing.saved'));
    }

    public function saveLines(Request $request, string $code, string $type): RedirectResponse
    {
        $this->event($request, (int) $code);
        abort_unless(in_array($type, EventBillingService::LINE_TYPES, true), 404);
        $request->validate([
            'lines' => ['nullable', 'array', 'max:100'],
            'lines.*.txt' => ['nullable', 'string', 'max:250'],
            'lines.*.frais' => ['nullable', 'string', 'max:10'],
            'lines.*.qte' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'lines.*.pu' => ['nullable', 'numeric', 'min:0'],
            'lines.*.rem' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.tva' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.comment' => ['nullable', 'string', 'max:250'],
        ]);

        // Legacy keeps a line when it has a label, a quantity or a price.
        $rows = collect((array) $request->input('lines', []))
            ->filter(fn ($l) => trim((string) ($l['txt'] ?? '')) !== '' || (int) ($l['qte'] ?? 0) > 0 || (float) ($l['pu'] ?? 0) > 0)
            ->map(fn ($l) => [
                'txt' => trim((string) ($l['txt'] ?? '')), 'frais' => (string) ($l['frais'] ?? 'PRE'),
                'qte' => (int) ($l['qte'] ?? 0), 'pu' => (float) ($l['pu'] ?? 0), 'rem' => (float) ($l['rem'] ?? 0),
                'tva' => (float) ($l['tva'] ?? 0), 'comment' => ($l['comment'] ?? null) ?: null,
            ])->values()->all();

        $this->billing->saveLines((int) $code, $type, $rows);

        return redirect()->route('event.show', [$code, 'tab' => 'billing', 'part' => $type])->with('success', __('billing.lines_saved'));
    }

    /**
     * Quote, invoice, reminder or paid invoice as a PDF on the section's letterhead (legacy
     * pdf.php?pdf=devis|facture|relance|facturepayee).
     */
    public function pdf(Request $request, string $code, DocumentModelService $documents, PdfService $pdf): Response
    {
        $data = $this->documentData($request, $code);
        $bytes = $documents->onLetterhead($data['section'], view('pdf.billing', $data)->render(), $data['title'].' '.$data['number']);

        return $pdf->download($bytes, $data['filename']);
    }

    /**
     * What the billing document of ?doc= shows.
     *
     * @return array<string, mixed>
     */
    public function documentData(Request $request, string $code): array
    {
        $event = $this->event($request, (int) $code);
        $doc = (string) $request->query('doc', 'devis');
        abort_unless(in_array($doc, ['devis', 'facture', 'relance', 'acquittee'], true), 404);

        $record = $this->billing->record((int) $code);
        abort_if($record === null, 404);
        $part = $doc === 'devis' ? 'devis' : 'facture';
        $lines = $this->billing->lines((int) $code, $part);
        $totals = $this->billing->totals($lines);
        $sec = DB::table('section')->where('S_ID', $event->S_ID)->first();
        $deposit = (float) ($record->{$part.'_acompte'} ?? 0);

        return [
            'section' => (int) $event->S_ID,
            'doc' => $doc,
            'title' => __('billing.pdf_title.'.$doc),
            'number' => (string) ($record->{$part.'_numero'} ?? ''),
            'date' => $this->frDate($doc === 'relance' ? ($record->relance_date ?? now()) : ($record->{$part.'_date'} ?? now())),
            'issuer' => [
                'name' => (string) ($sec->S_DESCRIPTION ?? ''),
                'lines' => array_values(array_filter([
                    $sec->S_ADDRESS ?? null,
                    trim(($sec->S_ZIP_CODE ?? '').' '.($sec->S_CITY ?? '')),
                    ! empty($sec->S_PHONE) ? __('billing.pdf_phone', ['phone' => $sec->S_PHONE]) : null,
                    ($sec->S_EMAIL ?? null) ?: null,
                    ! empty($sec->S_SIRET) ? __('billing.pdf_siret', ['siret' => $sec->S_SIRET]) : null,
                ])),
            ],
            'client' => array_values(array_filter([
                $record->{$part.'_orga'} ?? null,
                trim(($record->{$part.'_civilite'} ?? '').' '.($record->{$part.'_contact'} ?? '')),
                $record->{$part.'_adresse'} ?? null,
                trim(($record->{$part.'_cp'} ?? '').' '.($record->{$part.'_ville'} ?? '')),
                $record->{$part.'_email'} ?? null,
            ])),
            'activity' => [
                'label' => (string) $event->E_LIBELLE,
                'place' => (string) ($record->{$part.'_lieu'} ?? ''),
                'dates' => (string) ($record->{$part.'_date_heure'} ?? ''),
            ],
            'intro' => (string) ($doc === 'devis' ? ($sec->s_devis_debut ?? '') : ($sec->s_facture_debut ?? '')),
            'closing' => (string) ($doc === 'devis' ? ($sec->s_devis_fin ?? '') : ($sec->s_facture_fin ?? '')),
            'lines' => array_map(fn ($l) => [
                'label' => (string) $l->ef_txt, 'qty' => (int) $l->ef_qte, 'price' => (float) $l->ef_pu,
                'discount' => (float) $l->ef_rem, 'vat' => (float) ($l->ef_tva ?? 0),
                'total' => round((int) $l->ef_qte * (float) $l->ef_pu * (100 - (float) $l->ef_rem) / 100, 2),
            ], $lines),
            'totals' => $totals + ['deposit' => $deposit, 'due' => round($totals['ttc'] - $deposit, 2)],
            'vatMention' => $totals['tva'] > 0 ? null : __('billing.pdf_no_vat'),
            'comment' => (string) ($record->{$part.'_comment'} ?? ''),
            'reminder' => $doc === 'relance' ? [
                'number' => (int) ($record->relance_num ?? 1),
                'comment' => (string) ($record->relance_comment ?? ''),
                'invoiceDate' => $this->frDate($record->facture_date ?? null),
            ] : null,
            'paid' => $doc === 'acquittee' ? $this->frDate($record->paiement_date ?? null) : null,
            'labels' => __('billing.pdf'),
            'filename' => $doc.'-'.($record->{$part.'_numero'} ?: $code),
        ];
    }

    private function frDate(mixed $date): string
    {
        return $date ? Carbon::parse($date)->format('d/m/Y') : '';
    }

    public function copyQuote(Request $request, string $code): RedirectResponse
    {
        $this->event($request, (int) $code);
        $this->billing->copyQuoteToInvoice((int) $code);

        return redirect()->route('event.show', [$code, 'tab' => 'billing', 'part' => 'facture'])->with('success', __('billing.copied'));
    }

    /** @return array<string, list<string>> */
    private function clientRules(string $part): array
    {
        $rules = [];
        foreach (EventBillingService::CLIENT_FIELDS as $field) {
            $rules[$part.'_'.$field] = ['nullable', 'string', 'max:'.match ($field) {
                'orga', 'contact' => 200, 'adresse' => 250, 'ville' => 100, 'email' => 50, 'cp' => 10, default => 20,
            }];
        }
        $rules[$part.'_email'][] = 'email';

        return $rules;
    }

    /** @return list<int> the section and its ancestors */
    private function sectionChain(int $sectionId): array
    {
        $chain = [];
        while ($sectionId >= 0 && ! in_array($sectionId, $chain, true) && count($chain) < 20) {
            $chain[] = $sectionId;
            $parent = DB::table('section')->where('S_ID', $sectionId)->value('S_PARENT');
            if ($parent === null) {
                break;
            }
            $sectionId = (int) $parent;
        }

        return $chain;
    }

    private function event(Request $request, int $code): stdClass
    {
        $event = DB::table('evenement')->where('E_CODE', $code)->first();
        abort_if($event === null, 404);
        abort_unless(self::allowed($request->user(), $event), 403);

        return $event;
    }
}
