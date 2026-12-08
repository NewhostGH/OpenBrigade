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
use App\Support\Notifications\NotificationContext;
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Activity billing (legacy evenement_facturation*.php, save_detail_facture.php):
 * one evenement_facturation row per activity holding the quote (devis_*), the
 * invoice (facture_*), the payment reminder (relance_*) and the payment
 * (paiement_*); lines in evenement_facturation_detail (ef_type devis|facture)
 * with an optional VAT rate per line (ef_tva, added by OpenBrigade).
 * <type>_montant stores the total including VAT.
 */
class EventBillingService
{
    public const PARTS = ['devis', 'facture', 'relance', 'paiement'];

    public const LINE_TYPES = ['devis', 'facture'];

    /** Client fields shared by the quote and the invoice (prefix devis_ / facture_). */
    public const CLIENT_FIELDS = ['orga', 'civilite', 'contact', 'adresse', 'cp', 'ville', 'tel1', 'tel2', 'fax', 'email'];

    public function __construct(private readonly NotificationEngine $engine) {}

    public function record(int $code): ?stdClass
    {
        return DB::table('evenement_facturation')->where('E_ID', $code)->first();
    }

    /**
     * The quote / invoice defaults for a new record: the activity's client
     * company and its place and dates (legacy evenement_facturation.php).
     *
     * @return array<string, string|null>
     */
    public function defaults(int $code): array
    {
        $e = DB::table('evenement')->where('E_CODE', $code)->first(['E_LIEU', 'C_ID']);
        $c = $e && $e->C_ID ? DB::table('company')->where('C_ID', $e->C_ID)->first() : null;
        $dates = DB::table('evenement_horaire')->where('E_CODE', $code)->orderBy('EH_ID')->get()
            ->map(fn ($h) => Carbon::parse($h->EH_DATE_DEBUT)->format('d/m/Y').' '.Typography::range(substr((string) $h->EH_DEBUT, 0, 5), substr((string) $h->EH_FIN, 0, 5)))
            ->implode(', ');

        $client = [
            'orga' => $c->C_NAME ?? null, 'civilite' => null, 'contact' => $c->C_CONTACT_NAME ?? null,
            'adresse' => $c->C_ADDRESS ?? null, 'cp' => $c->C_ZIP_CODE ?? null, 'ville' => $c->C_CITY ?? null,
            'tel1' => $c->C_PHONE ?? null, 'tel2' => null, 'fax' => $c->C_FAX ?? null, 'email' => $c->C_EMAIL ?? null,
        ];
        $out = ['devis_lieu' => mb_substr((string) ($e->E_LIEU ?? ''), 0, 50), 'devis_date_heure' => mb_substr($dates, 0, 500),
            'facture_lieu' => mb_substr((string) ($e->E_LIEU ?? ''), 0, 50), 'facture_date_heure' => mb_substr($dates, 0, 500)];
        foreach ($client as $field => $value) {
            $out['devis_'.$field] = $value;
            $out['facture_'.$field] = $value;
        }

        return $out;
    }

    /**
     * Save one part of the record (creating it with the defaults when missing).
     * A quote amount that appears or changes notifies the accounting holders.
     *
     * @param  array<string, mixed>  $values  column => value, already validated for $part
     */
    public function savePart(int $code, string $part, array $values, User $by): void
    {
        $before = $this->record($code);
        if ($before === null) {
            DB::table('evenement_facturation')->insert(['E_ID' => $code] + $this->defaults($code));
        }
        DB::table('evenement_facturation')->where('E_ID', $code)->update($values);
        Audit::activity('event.billing_saved', ['event' => $code, 'part' => $part]);

        $amount = (float) ($values['devis_montant'] ?? 0);
        if ($part === 'devis' && $amount > 0 && $amount !== (float) ($before->devis_montant ?? 0)) {
            $this->notifyQuote($code, $amount, $by);
        }
    }

    /** @return list<object> ef_lig, ef_txt, ef_frais, ef_qte, ef_pu, ef_rem, ef_tva, ef_comment */
    public function lines(int $code, string $type): array
    {
        return DB::table('evenement_facturation_detail')->where(['e_id' => $code, 'ef_type' => $type])
            ->orderBy('ef_lig')->get()->all();
    }

    /**
     * Replace the lines of the quote or the invoice and store its total.
     *
     * @param  list<array{txt: string, frais: string, qte: int, pu: float, rem: float, tva: float, comment: ?string}>  $rows
     * @return array{ht: float, tva: float, ttc: float}
     */
    public function saveLines(int $code, string $type, array $rows): array
    {
        if (! in_array($type, self::LINE_TYPES, true)) {
            return ['ht' => 0.0, 'tva' => 0.0, 'ttc' => 0.0];
        }

        DB::transaction(function () use ($code, $type, $rows): void {
            if ($this->record($code) === null) {
                DB::table('evenement_facturation')->insert(['E_ID' => $code] + $this->defaults($code));
            }
            DB::table('evenement_facturation_detail')->where(['e_id' => $code, 'ef_type' => $type])->delete();
            foreach ($rows as $i => $r) {
                DB::table('evenement_facturation_detail')->insert([
                    'e_id' => $code, 'ef_type' => $type, 'ef_lig' => $i + 1, 'ef_txt' => mb_substr($r['txt'], 0, 250),
                    'ef_frais' => $r['frais'] ?: 'PRE', 'ef_qte' => $r['qte'], 'ef_pu' => $r['pu'], 'ef_rem' => $r['rem'],
                    'ef_tva' => $r['tva'], 'ef_comment' => $r['comment'],
                ]);
            }
        });

        $totals = $this->totals($this->lines($code, $type));
        DB::table('evenement_facturation')->where('E_ID', $code)->update([$type.'_montant' => $totals['ttc']]);

        return $totals;
    }

    /** Legacy "copier le devis": the invoice takes the quote's lines, deposit and today's date. */
    public function copyQuoteToInvoice(int $code): void
    {
        $rows = array_map(fn ($l) => [
            'txt' => (string) $l->ef_txt, 'frais' => (string) $l->ef_frais, 'qte' => (int) $l->ef_qte, 'pu' => (float) $l->ef_pu,
            'rem' => (float) $l->ef_rem, 'tva' => (float) ($l->ef_tva ?? 0), 'comment' => $l->ef_comment,
        ], $this->lines($code, 'devis'));
        $this->saveLines($code, 'facture', $rows);

        $record = $this->record($code);
        DB::table('evenement_facturation')->where('E_ID', $code)->update([
            'facture_acompte' => $record->devis_acompte ?? null,
            'facture_date' => $record->facture_date ?? now()->toDateString(),
        ]);
    }

    /**
     * @param  iterable<object>  $lines
     * @return array{ht: float, tva: float, ttc: float}
     */
    public function totals(iterable $lines): array
    {
        $ht = 0.0;
        $tva = 0.0;
        foreach ($lines as $l) {
            $lineHt = round((int) $l->ef_qte * (float) $l->ef_pu * (100 - (float) $l->ef_rem) / 100, 2);
            $ht += $lineHt;
            $tva += round($lineHt * (float) ($l->ef_tva ?? 0) / 100, 2);
        }

        return ['ht' => round($ht, 2), 'tva' => round($tva, 2), 'ttc' => round($ht + $tva, 2)];
    }

    /**
     * Billing stage (legacy get_etat_facturation): P paid, R reminded,
     * F invoiced, D quote accepted, Q quote issued, null nothing yet.
     */
    public function stage(?stdClass $record): ?string
    {
        return match (true) {
            $record === null => null,
            ! empty($record->paiement_date) => 'P',
            ! empty($record->relance_date) => 'R',
            ! empty($record->facture_date) => 'F',
            (int) ($record->devis_accepte ?? 0) === 1 => 'D',
            ! empty($record->devis_date) || (float) ($record->devis_montant ?? 0) > 0 => 'Q',
            default => null,
        };
    }

    /** Suggested invoice number (legacy evenement_facturation_num.php): YYYY-NNNN per section and year. */
    public function suggestNumber(int $sectionId, ?int $year = null): string
    {
        $year ??= (int) now()->year;
        $used = DB::table('evenement_facturation as f')->join('evenement as e', 'e.E_CODE', '=', 'f.E_ID')
            ->where('e.S_ID', $sectionId)->whereNotNull('f.facture_numero')->where('f.facture_numero', '<>', '')
            ->where(fn ($q) => $q->whereYear('f.facture_date', $year)->orWhere('f.facture_numero', 'like', '%'.$year.'%'))
            ->count();

        return sprintf('%d-%04d', $year, $used + 1);
    }

    /** Whether another activity of the section already uses this invoice number. */
    public function numberTaken(int $sectionId, string $number, int $exceptCode): bool
    {
        return $number !== '' && DB::table('evenement_facturation as f')->join('evenement as e', 'e.E_CODE', '=', 'f.E_ID')
            ->where('e.S_ID', $sectionId)->where('f.facture_numero', $number)->where('f.E_ID', '<>', $exceptCode)->exists();
    }

    /** Legacy: "Devis émis" mail to the section's accounting notification holders (permission 35). */
    private function notifyQuote(int $code, float $amount, User $by): void
    {
        $e = DB::table('evenement')->where('E_CODE', $code)->first(['E_LIBELLE', 'S_ID']);
        if ($e === null) {
            return;
        }
        $sid = (int) $e->S_ID;
        $parent = DB::table('section')->where('S_ID', $sid)->value('S_PARENT');
        $sections = $parent !== null && (int) $parent >= 0 ? [$sid, (int) $parent] : [$sid];

        $context = (new NotificationContext($by, 'evenement', $code))
            ->tags([
                'activite.libelle' => (string) $e->E_LIBELLE,
                'activite.lien' => route('event.show', [$code, 'tab' => 'billing']),
                'devis.montant' => number_format($amount, 2, ',', ' ').' €',
            ])
            ->scope('section', $sections, $sid);
        $this->engine->raise('activite.devis', $context);
    }
}
