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

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EventBillingService;
use App\Services\FeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return redirect()->route('event.billing', [$code, 'part' => $part])->with('success', __('billing.saved'));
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

        return redirect()->route('event.billing', [$code, 'part' => $type])->with('success', __('billing.lines_saved'));
    }

    public function copyQuote(Request $request, string $code): RedirectResponse
    {
        $this->event($request, (int) $code);
        $this->billing->copyQuoteToInvoice((int) $code);

        return redirect()->route('event.billing', [$code, 'part' => 'facture'])->with('success', __('billing.copied'));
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
