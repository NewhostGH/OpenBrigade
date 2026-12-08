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

use App\Rules\Iban;
use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * SEPA bank files for the Cotisations page (#35), replacing the legacy CFONB
 * exports (cotisations_extract.php, virements_extract.php and the constants of
 * config_prelevements.php):
 *  - direct debits (pain.008.001.02, CORE, recurrent) for dues recorded with
 *    payment type "prélèvement", collected into a section's bank account;
 *  - credit transfers (pain.001.001.03) for refunds recorded with payment
 *    type "virement", paid from a section's bank account.
 *
 * A member's account is the IBAN/BIC copied on the dues row when present
 * (legacy save_prelevements.php did that), else their current bank details
 * (compte_bancaire, CB_TYPE 'P'). The mandate reference is the configured
 * prefix + member id, signed on the date the bank details were recorded.
 */
class SepaExportService
{
    public const TP_DEBIT = 1;    // type_paiement "prélèvement"

    public const TP_TRANSFER = 2; // type_paiement "virement"

    public function __construct(private readonly GeneralSettingService $settings) {}

    /** @return array{name: string, creditor_id: string, label: string, mandate_prefix: string} */
    public function issuer(): array
    {
        return [
            'name' => $this->settings->string('sepa_creditor_name'),
            'creditor_id' => strtoupper(str_replace(' ', '', $this->settings->string('sepa_creditor_id'))),
            'label' => $this->settings->string('sepa_debit_label'),
            'mandate_prefix' => $this->settings->string('sepa_mandate_prefix'),
        ];
    }

    /**
     * Sections whose bank account can be credited or debited, with their IBAN.
     *
     * @param  list<int>|null  $visibleSectionIds  null = every section
     * @return Collection<int, \stdClass>
     */
    public function sectionAccounts(?array $visibleSectionIds): Collection
    {
        return DB::table('compte_bancaire as cb')
            ->join('section as s', 's.S_ID', '=', 'cb.CB_ID')
            ->where('cb.CB_TYPE', 'S')
            ->where('cb.IBAN', '<>', '')
            ->when($visibleSectionIds !== null, fn ($q) => $q->whereIn('s.S_ID', $visibleSectionIds))
            ->orderBy('s.S_CODE')
            ->get(['s.S_ID', 's.S_CODE', 's.S_DESCRIPTION', 'cb.IBAN', 'cb.BIC']);
    }

    /**
     * Operations for one year and period, split into exportable ones and the
     * ones left out with the reason.
     *
     * @param  callable(Builder): void  $scope  applies the section filter on p.P_SECTION
     * @return array{included: Collection<int, array<string, mixed>>, excluded: Collection<int, array<string, mixed>>}
     */
    public function operations(string $kind, int $year, string $periodeCode, callable $scope): array
    {
        $isDebit = $kind === 'debit';

        $query = DB::table('personnel_cotisation as pc')
            ->join('pompier as p', 'p.P_ID', '=', 'pc.P_ID')
            ->leftJoin('compte_bancaire as cb', function ($j) {
                $j->on('cb.CB_ID', '=', 'p.P_ID')->where('cb.CB_TYPE', '=', 'P');
            })
            ->where('pc.ANNEE', $year)
            ->where('pc.PERIODE_CODE', $periodeCode)
            ->where('pc.TP_ID', $isDebit ? self::TP_DEBIT : self::TP_TRANSFER)
            ->where('pc.REMBOURSEMENT', $isDebit ? 0 : 1)
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->select([
                'pc.PC_ID', 'pc.P_ID', 'pc.MONTANT', 'pc.PC_DATE',
                'pc.IBAN as PC_IBAN', 'pc.BIC as PC_BIC',
                'cb.IBAN as CB_IBAN', 'cb.BIC as CB_BIC', 'cb.UPDATE_DATE',
                'p.P_NOM', 'p.P_PRENOM',
            ]);
        $scope($query);

        $prefix = $this->issuer()['mandate_prefix'];
        $included = collect();
        $excluded = collect();

        foreach ($query->get() as $r) {
            $iban = Iban::normalize($r->PC_IBAN ?: $r->CB_IBAN);
            $op = [
                'pc_id' => (int) $r->PC_ID,
                'p_id' => (int) $r->P_ID,
                'name' => trim(mb_strtoupper((string) $r->P_NOM).' '.Str::ucfirst(mb_strtolower((string) $r->P_PRENOM))),
                'amount' => round((float) $r->MONTANT, 2),
                'iban' => $iban,
                'bic' => strtoupper(trim((string) ($r->PC_BIC ?: $r->CB_BIC))),
                'mandate_id' => $prefix.$r->P_ID,
                'mandate_date' => Carbon::parse($r->UPDATE_DATE ?: $r->PC_DATE)->toDateString(),
                'end_to_end' => sprintf('COTIS-%d-%s-%d', $year, $periodeCode, $r->PC_ID),
            ];

            $reason = match (true) {
                $iban === '' => 'no_iban',
                ! Iban::isValid($iban) => 'invalid_iban',
                $op['amount'] <= 0 => 'no_amount',
                default => null,
            };

            $reason === null ? $included->push($op) : $excluded->push($op + ['reason' => $reason]);
        }

        return ['included' => $included, 'excluded' => $excluded];
    }

    /**
     * pain.008.001.02 direct debit file.
     *
     * @param  Collection<int, covariant array<string, mixed>>  $ops
     * @param  array{IBAN: string, BIC: ?string}  $account  creditor (section) account
     */
    public function debitXml(Collection $ops, array $account, string $collectionDate, string $remittance): string
    {
        $issuer = $this->issuer();
        [$doc, $root] = $this->document('pain.008.001.02', 'CstmrDrctDbtInitn');
        $msgId = $this->messageId('DD');

        $this->groupHeader($doc, $root, $msgId, $ops, $issuer['name']);

        $pmt = $this->add($doc, $root, 'PmtInf');
        $this->add($doc, $pmt, 'PmtInfId', $msgId);
        $this->add($doc, $pmt, 'PmtMtd', 'DD');
        $this->add($doc, $pmt, 'BtchBookg', 'true');
        $this->add($doc, $pmt, 'NbOfTxs', (string) $ops->count());
        $this->add($doc, $pmt, 'CtrlSum', $this->amount($ops->sum('amount')));
        $type = $this->add($doc, $pmt, 'PmtTpInf');
        $this->add($doc, $this->add($doc, $type, 'SvcLvl'), 'Cd', 'SEPA');
        $this->add($doc, $this->add($doc, $type, 'LclInstrm'), 'Cd', 'CORE');
        // Since the 2016 rulebook a recurrent collection needs no FRST first.
        $this->add($doc, $type, 'SeqTp', 'RCUR');
        $this->add($doc, $pmt, 'ReqdColltnDt', $collectionDate);
        $this->add($doc, $this->add($doc, $pmt, 'Cdtr'), 'Nm', $this->text($issuer['name'], 70));
        $this->account($doc, $pmt, 'CdtrAcct', $account['IBAN']);
        $this->agent($doc, $pmt, 'CdtrAgt', $account['BIC'] ?? '');
        $this->add($doc, $pmt, 'ChrgBr', 'SLEV');
        $scheme = $this->add($doc, $this->add($doc, $this->add($doc, $pmt, 'CdtrSchmeId'), 'Id'), 'PrvtId');
        $other = $this->add($doc, $scheme, 'Othr');
        $this->add($doc, $other, 'Id', $issuer['creditor_id']);
        $this->add($doc, $this->add($doc, $other, 'SchmeNm'), 'Prtry', 'SEPA');

        foreach ($ops as $op) {
            $tx = $this->add($doc, $pmt, 'DrctDbtTxInf');
            $this->add($doc, $this->add($doc, $tx, 'PmtId'), 'EndToEndId', $this->id($op['end_to_end']));
            $this->add($doc, $tx, 'InstdAmt', $this->amount($op['amount']))->setAttribute('Ccy', 'EUR');
            $mandate = $this->add($doc, $this->add($doc, $tx, 'DrctDbtTx'), 'MndtRltdInf');
            $this->add($doc, $mandate, 'MndtId', $this->id($op['mandate_id']));
            $this->add($doc, $mandate, 'DtOfSgntr', $op['mandate_date']);
            $this->agent($doc, $tx, 'DbtrAgt', $op['bic']);
            $this->add($doc, $this->add($doc, $tx, 'Dbtr'), 'Nm', $this->text($op['name'], 70));
            $this->account($doc, $tx, 'DbtrAcct', $op['iban']);
            $this->add($doc, $this->add($doc, $tx, 'RmtInf'), 'Ustrd', $this->text($remittance, 140));
        }

        return $doc->saveXML();
    }

    /**
     * pain.001.001.03 credit transfer file.
     *
     * @param  Collection<int, covariant array<string, mixed>>  $ops
     * @param  array{IBAN: string, BIC: ?string}  $account  debtor (section) account
     */
    public function transferXml(Collection $ops, array $account, string $executionDate, string $remittance): string
    {
        $issuer = $this->issuer();
        [$doc, $root] = $this->document('pain.001.001.03', 'CstmrCdtTrfInitn');
        $msgId = $this->messageId('CT');

        $this->groupHeader($doc, $root, $msgId, $ops, $issuer['name']);

        $pmt = $this->add($doc, $root, 'PmtInf');
        $this->add($doc, $pmt, 'PmtInfId', $msgId);
        $this->add($doc, $pmt, 'PmtMtd', 'TRF');
        $this->add($doc, $pmt, 'BtchBookg', 'true');
        $this->add($doc, $pmt, 'NbOfTxs', (string) $ops->count());
        $this->add($doc, $pmt, 'CtrlSum', $this->amount($ops->sum('amount')));
        $this->add($doc, $this->add($doc, $this->add($doc, $pmt, 'PmtTpInf'), 'SvcLvl'), 'Cd', 'SEPA');
        $this->add($doc, $pmt, 'ReqdExctnDt', $executionDate);
        $this->add($doc, $this->add($doc, $pmt, 'Dbtr'), 'Nm', $this->text($issuer['name'], 70));
        $this->account($doc, $pmt, 'DbtrAcct', $account['IBAN']);
        $this->agent($doc, $pmt, 'DbtrAgt', $account['BIC'] ?? '');
        $this->add($doc, $pmt, 'ChrgBr', 'SLEV');

        foreach ($ops as $op) {
            $tx = $this->add($doc, $pmt, 'CdtTrfTxInf');
            $this->add($doc, $this->add($doc, $tx, 'PmtId'), 'EndToEndId', $this->id($op['end_to_end']));
            $this->add($doc, $this->add($doc, $tx, 'Amt'), 'InstdAmt', $this->amount($op['amount']))->setAttribute('Ccy', 'EUR');
            if ($op['bic'] !== '') {
                $this->agent($doc, $tx, 'CdtrAgt', $op['bic']);
            }
            $this->add($doc, $this->add($doc, $tx, 'Cdtr'), 'Nm', $this->text($op['name'], 70));
            $this->account($doc, $tx, 'CdtrAcct', $op['iban']);
            $this->add($doc, $this->add($doc, $tx, 'RmtInf'), 'Ustrd', $this->text($remittance, 140));
        }

        return $doc->saveXML();
    }

    // ── XML helpers ──────────────────────────────────────────────────────────

    /** @return array{0: DOMDocument, 1: DOMElement} */
    private function document(string $schema, string $rootName): array
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;
        $document = $doc->createElementNS("urn:iso:std:iso:20022:tech:xsd:{$schema}", 'Document');
        $doc->appendChild($document);

        return [$doc, $this->add($doc, $document, $rootName)];
    }

    /** @param Collection<int, covariant array<string, mixed>> $ops */
    private function groupHeader(DOMDocument $doc, DOMElement $root, string $msgId, Collection $ops, string $initiator): void
    {
        $header = $this->add($doc, $root, 'GrpHdr');
        $this->add($doc, $header, 'MsgId', $msgId);
        $this->add($doc, $header, 'CreDtTm', now()->format('Y-m-d\TH:i:s'));
        $this->add($doc, $header, 'NbOfTxs', (string) $ops->count());
        $this->add($doc, $header, 'CtrlSum', $this->amount($ops->sum('amount')));
        $this->add($doc, $this->add($doc, $header, 'InitgPty'), 'Nm', $this->text($initiator, 70));
    }

    private function account(DOMDocument $doc, DOMElement $parent, string $name, string $iban): void
    {
        $this->add($doc, $this->add($doc, $this->add($doc, $parent, $name), 'Id'), 'IBAN', Iban::normalize($iban));
    }

    /** Bank of an account: its BIC, or NOTPROVIDED (allowed for SEPA-zone IBAN-only payments). */
    private function agent(DOMDocument $doc, DOMElement $parent, string $name, string $bic): void
    {
        $institution = $this->add($doc, $this->add($doc, $parent, $name), 'FinInstnId');
        $bic = strtoupper(trim($bic));
        if (preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic)) {
            $this->add($doc, $institution, 'BIC', $bic);
        } else {
            $this->add($doc, $this->add($doc, $institution, 'Othr'), 'Id', 'NOTPROVIDED');
        }
    }

    private function add(DOMDocument $doc, DOMElement $parent, string $name, ?string $value = null): DOMElement
    {
        $el = $doc->createElement($name);
        if ($value !== null) {
            $el->appendChild($doc->createTextNode($value));
        }
        $parent->appendChild($el);

        return $el;
    }

    private function messageId(string $kind): string
    {
        return $this->id('OB-'.$kind.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)));
    }

    private function amount(float|int $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    /** Free text limited to the SEPA (Latin) character set. */
    private function text(string $value, int $max): string
    {
        $ascii = Str::ascii($value);
        $clean = preg_replace("#[^A-Za-z0-9/\\-?:().,'+ ]#", ' ', $ascii) ?? '';

        return mb_substr(trim(preg_replace('/\s+/', ' ', $clean) ?? ''), 0, $max);
    }

    /** Identifiers: SEPA set without spaces, 35 characters max. */
    private function id(string $value): string
    {
        return substr(str_replace(' ', '', $this->text($value, 70)), 0, 35);
    }
}
