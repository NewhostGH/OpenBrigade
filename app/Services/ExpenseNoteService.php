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
use App\Support\Notifications\NotificationContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use stdClass;

/**
 * Expense notes (legacy note_frais_edit.php / note_frais_save.php) on the
 * legacy tables note_de_frais and note_de_frais_detail.
 *
 * Workflow (FS_CODE): CRE in progress → ATTV submitted → VAL (permission 73)
 * or VAL1 (74) → VAL2 (the other validation) → REMB reimbursed (75);
 * REJ rejected (with a reason), ANN cancelled. A donation (NF_DON: the
 * member waives repayment) goes straight to REMB when validated. Nobody
 * validates their own note.
 *
 * Permissions: 77 enter one's own notes, 59 see others', 73 / 74 validate,
 * 75 reimburse, 19 delete; all checked in the note's section.
 */
class ExpenseNoteService
{
    public const EDITABLE = ['CRE', 'REJ'];

    /** Receipt uploads: extensions and size. */
    public const RECEIPT_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'heic', 'webp'];

    public const RECEIPT_MAX_KB = 10240;

    public function __construct(
        private readonly NotificationEngine $engine,
        private readonly UploadSecurityService $uploads,
    ) {}

    public function note(int $id): ?stdClass
    {
        return DB::table('note_de_frais as n')->leftJoin('pompier as p', 'p.P_ID', '=', 'n.P_ID')
            ->leftJoin('note_de_frais_type_statut as st', 'st.FS_CODE', '=', 'n.FS_CODE')
            ->leftJoin('note_de_frais_type_motif as m', 'm.TM_CODE', '=', 'n.TM_CODE')
            ->where('n.NF_ID', $id)
            ->first(['n.*', 'p.P_NOM', 'p.P_PRENOM', 'p.P_EMAIL', 'st.FS_DESCRIPTION', 'm.TM_DESCRIPTION']);
    }

    /** @return list<object> */
    public function lines(int $id): array
    {
        return DB::table('note_de_frais_detail as d')->leftJoin('note_de_frais_type_frais as t', 't.TF_CODE', '=', 'd.TF_CODE')
            ->where('d.NF_ID', $id)->orderBy('d.NFD_ORDER')->orderBy('d.NFD_ID')
            ->get(['d.*', 't.TF_DESCRIPTION', 't.TF_PRIX_UNITAIRE'])->all();
    }

    /**
     * Notes visible to $viewer, newest first: their own, and with permission
     * 59 or a validation right those of the sections in $sections.
     *
     * @param  list<int>|null  $sections  null = all
     * @return Collection<int, stdClass>
     */
    public function list(User $viewer, ?int $personId, ?string $status, ?array $sections): Collection
    {
        return DB::table('note_de_frais as n')->join('pompier as p', 'p.P_ID', '=', 'n.P_ID')
            ->leftJoin('note_de_frais_type_statut as st', 'st.FS_CODE', '=', 'n.FS_CODE')
            ->leftJoin('section as s', 's.S_ID', '=', 'n.S_ID')
            ->when($personId !== null, fn ($q) => $q->where('n.P_ID', $personId))
            ->when($status !== null && $status !== '', fn ($q) => $q->where('n.FS_CODE', $status))
            ->when($sections !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('n.S_ID', $sections)->orWhere('n.P_ID', $viewer->P_ID)))
            ->orderByDesc('n.NF_CREATE_DATE')->orderByDesc('n.NF_ID')
            ->limit(500)
            ->get(['n.NF_ID', 'n.NF_CODE1', 'n.NF_CODE2', 'n.NF_CODE3', 'n.NF_CREATE_DATE', 'n.P_ID', 'n.S_ID', 'n.FS_CODE', 'n.TOTAL_AMOUNT',
                'n.NF_DON', 'n.E_CODE', 'p.P_NOM', 'p.P_PRENOM', 'st.FS_DESCRIPTION', 's.S_CODE'])
            ->filter(fn ($n) => $this->canView($viewer, $n))
            ->values();
    }

    // ── Rights ───────────────────────────────────────────────────────────────

    public function canView(User $user, object $note): bool
    {
        return (int) $note->P_ID === (int) $user->P_ID
            || $user->hasPermissionInSection(59, (int) $note->S_ID)
            || $this->isManager($user, (int) $note->S_ID);
    }

    public function canEdit(User $user, object $note): bool
    {
        return in_array($note->FS_CODE, self::EDITABLE, true)
            && ((int) $note->P_ID === (int) $user->P_ID || $this->isManager($user, (int) $note->S_ID));
    }

    public function isManager(User $user, int $sectionId): bool
    {
        foreach ([73, 74, 75] as $fid) {
            if ($user->hasPermissionInSection($fid, $sectionId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Status actions $user may take on $note, keyed by action.
     *
     * @return list<string> submit|validate|validate1|reimburse|reject|cancel
     */
    public function actions(User $user, object $note): array
    {
        $own = (int) $note->P_ID === (int) $user->P_ID;
        $sid = (int) $note->S_ID;
        $out = [];
        if (in_array($note->FS_CODE, self::EDITABLE, true) && ($own || $this->isManager($user, $sid))) {
            $out[] = 'submit';
        }
        if (in_array($note->FS_CODE, ['ATTV', 'VAL', 'VAL1'], true) && ! $own) {
            if ($user->hasPermissionInSection(73, $sid) && $note->FS_CODE !== 'VAL') {
                $out[] = 'validate';
            }
            if ($user->hasPermissionInSection(74, $sid) && $note->FS_CODE !== 'VAL1') {
                $out[] = 'validate1';
            }
        }
        if ($note->FS_CODE === 'VAL2' && $user->hasPermissionInSection(75, $sid)) {
            $out[] = 'reimburse';
        }
        if (in_array($note->FS_CODE, ['ATTV', 'VAL', 'VAL1', 'VAL2'], true) && ! $own && $this->isManager($user, $sid)) {
            $out[] = 'reject';
        }
        if (in_array($note->FS_CODE, ['CRE', 'ATTV', 'REJ'], true) && ($own || $this->isManager($user, $sid))) {
            $out[] = 'cancel';
        }

        return $out;
    }

    // ── Writes ───────────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $header  TM_CODE, E_CODE, COMMENT, NF_DON, NF_FRAIS_DEP, NF_JUSTIF_RECUS
     * @param  list<array{date: ?string, type: string, qty: ?int, amount: float, place: ?string, description: ?string}>  $lines
     */
    public function create(int $personId, int $sectionId, array $header, array $lines, User $by): int
    {
        $id = DB::transaction(function () use ($personId, $sectionId, $header, $lines, $by) {
            $year = (int) now()->year;
            $month = (int) now()->month;
            $seq = (int) DB::table('note_de_frais')->where(['NF_CODE1' => $year, 'NF_CODE2' => $month])->max('NF_CODE3') + 1;
            $id = DB::table('note_de_frais')->insertGetId($this->headerColumns($header) + [
                'P_ID' => $personId, 'S_ID' => $sectionId, 'NF_CODE1' => $year, 'NF_CODE2' => $month, 'NF_CODE3' => $seq,
                'NF_CREATE_DATE' => now(), 'NF_CREATE_BY' => (int) $by->P_ID, 'FS_CODE' => 'CRE',
                'NF_STATUT_DATE' => now(), 'NF_STATUT_BY' => (int) $by->P_ID, 'TOTAL_AMOUNT' => 0,
                'NF_NATIONAL' => 0, 'NF_DEPARTEMENTAL' => 0, 'NF_VERIFIED' => 0,
            ], 'NF_ID');
            $this->replaceLines((int) $id, $lines);

            return (int) $id;
        });
        Audit::activity('expense.created', ['note' => $id, 'person' => $personId]);

        return $id;
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  list<array{date: ?string, type: string, qty: ?int, amount: float, place: ?string, description: ?string}>  $lines
     */
    public function update(int $id, array $header, array $lines): void
    {
        DB::transaction(function () use ($id, $header, $lines): void {
            DB::table('note_de_frais')->where('NF_ID', $id)->update($this->headerColumns($header));
            $this->replaceLines($id, $lines);
        });
        Audit::activity('expense.updated', ['note' => $id]);
    }

    /** Legacy NF_VERIFIED: the treasurer checked the receipts (permission 75). */
    public function setVerified(int $id, bool $verified, User $by): void
    {
        DB::table('note_de_frais')->where('NF_ID', $id)->update([
            'NF_VERIFIED' => $verified ? 1 : 0,
            'NF_VERIFIED_BY' => $verified ? (int) $by->P_ID : null,
            'NF_VERIFIED_DATE' => $verified ? now() : null,
        ]);
    }

    /**
     * Apply a workflow action already allowed by actions(). Returns the new
     * status. Mails the beneficiary, the validators on submission, and those
     * who reimburse once the second validation is done.
     */
    public function transition(int $id, string $action, User $by, ?string $reason = null): string
    {
        $note = $this->note($id);
        abort_if($note === null || ! in_array($action, $this->actions($by, $note), true), 403);
        $who = (int) $by->P_ID;
        $don = (int) $note->NF_DON === 1;

        $values = match ($action) {
            'submit' => ['FS_CODE' => 'ATTV'],
            'validate', 'validate1' => in_array($note->FS_CODE, ['VAL', 'VAL1'], true)
                ? ['FS_CODE' => $don ? 'REMB' : 'VAL2', 'NF_VALIDATED2_DATE' => now(), 'NF_VALIDATED2_BY' => $who]
                : ['FS_CODE' => $don ? 'REMB' : ($action === 'validate' ? 'VAL' : 'VAL1'), 'NF_VALIDATED_DATE' => now(), 'NF_VALIDATED_BY' => $who],
            'reimburse' => ['FS_CODE' => 'REMB', 'NF_REMBOURSE_DATE' => now(), 'NF_REMBOURSE_BY' => $who],
            'reject' => ['FS_CODE' => 'REJ', 'NF_VALIDATED_DATE' => null, 'NF_VALIDATED_BY' => null, 'NF_VALIDATED2_DATE' => null,
                'NF_VALIDATED2_BY' => null, 'NF_REMBOURSE_DATE' => null, 'NF_REMBOURSE_BY' => null,
                'COMMENT' => mb_substr(trim(($note->COMMENT ? $note->COMMENT."\n" : '').__('expense.reject_prefix', ['reason' => (string) $reason])), 0, 255)],
            default => ['FS_CODE' => 'ANN'],
        };
        DB::table('note_de_frais')->where('NF_ID', $id)->update($values + ['NF_STATUT_DATE' => now(), 'NF_STATUT_BY' => $who]);
        Audit::activity('expense.'.$action, ['note' => $id, 'status' => $values['FS_CODE']]);

        $context = $this->context($id, $by);
        if ($action === 'submit') {
            $this->engine->raise('note.soumise', $context);
        } elseif ($action !== 'cancel') {
            $this->engine->raise('note.statut', $context);
            if ($values['FS_CODE'] === 'VAL2') {
                $this->engine->raise('note.a_rembourser', $context);
            }
        }

        return $values['FS_CODE'];
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            DB::table('note_de_frais_detail')->where('NF_ID', $id)->delete();
            DB::table('note_de_frais')->where('NF_ID', $id)->delete();
        });
        Storage::disk('local')->deleteDirectory($this->receiptDir($id));
        Audit::activity('expense.deleted', ['note' => $id]);
    }

    // ── Receipts ─────────────────────────────────────────────────────────────

    /** @return list<array{name: string, size: int}> */
    public function receipts(int $id): array
    {
        return array_values(array_map(fn ($path) => ['name' => basename($path), 'size' => (int) Storage::disk('local')->size($path)],
            Storage::disk('local')->files($this->receiptDir($id))));
    }

    public function storeReceipt(int $id, UploadedFile $file): string
    {
        $this->uploads->assertSafe($file, self::RECEIPT_EXTENSIONS, self::RECEIPT_MAX_KB, 'receipt');
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'justificatif';
        $name = mb_substr($base, 0, 60).'-'.now()->format('YmdHis').'.'.strtolower($file->getClientOriginalExtension());
        $file->storeAs($this->receiptDir($id), $name, 'local');
        DB::table('note_de_frais')->where('NF_ID', $id)->update(['NF_JUSTIF_RECUS' => 1]);

        return $name;
    }

    public function receiptPath(int $id, string $name): ?string
    {
        $path = $this->receiptDir($id).'/'.basename($name);

        return Storage::disk('local')->exists($path) ? Storage::disk('local')->path($path) : null;
    }

    public function deleteReceipt(int $id, string $name): void
    {
        Storage::disk('local')->delete($this->receiptDir($id).'/'.basename($name));
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    public function number(object $note): string
    {
        return sprintf('%04d / %02d / %03d', (int) $note->NF_CODE1, (int) $note->NF_CODE2, (int) $note->NF_CODE3);
    }

    private function receiptDir(int $id): string
    {
        return 'notes/'.$id;
    }

    /**
     * @param  array<string, mixed>  $header
     * @return array<string, mixed>
     */
    private function headerColumns(array $header): array
    {
        return [
            'TM_CODE' => ! empty($header['TM_CODE']) ? (string) $header['TM_CODE'] : $this->defaultMotif(! empty($header['E_CODE']) ? (int) $header['E_CODE'] : null),
            'E_CODE' => ! empty($header['E_CODE']) ? (int) $header['E_CODE'] : null,
            'COMMENT' => isset($header['COMMENT']) ? mb_substr((string) $header['COMMENT'], 0, 255) : null,
            'NF_DON' => ! empty($header['NF_DON']) ? 1 : 0,
            'NF_FRAIS_DEP' => ! empty($header['NF_FRAIS_DEP']) ? 1 : 0,
            'NF_JUSTIF_RECUS' => ! empty($header['NF_JUSTIF_RECUS']) ? 1 : 0,
        ];
    }

    /** Legacy automatic motif (TM_CODE is NOT NULL): ND for syndicates, else from the activity type. */
    private function defaultMotif(?int $eventCode): string
    {
        if ((string) DB::table('configuration')->where('NAME', 'syndicate')->value('VALUE') === '1') {
            return 'ND';
        }
        $type = $eventCode !== null ? DB::table('evenement')->where('E_CODE', $eventCode)->value('TE_CODE') : null;

        return match (true) {
            in_array($type, ['DPS', 'AIP', 'HEB', 'ALERT', 'AH', 'GAR', 'NAUT', 'COOP', 'MED'], true) => 'OP',
            in_array($type, ['FOR', 'MAN', 'EXE'], true) => 'FG',
            default => 'AUT',
        };
    }

    /** @param  list<array{date: ?string, type: string, qty: ?int, amount: float, place: ?string, description: ?string}>  $lines */
    private function replaceLines(int $id, array $lines): void
    {
        $prices = DB::table('note_de_frais_type_frais')->pluck('TF_PRIX_UNITAIRE', 'TF_CODE');
        DB::table('note_de_frais_detail')->where('NF_ID', $id)->delete();
        $total = 0.0;
        foreach ($lines as $i => $l) {
            // Types with a unit price (mileage) are priced from the quantity.
            $unit = (float) ($prices[$l['type']] ?? 0);
            $amount = $unit > 0 ? round($unit * (int) ($l['qty'] ?? 0), 2) : round((float) $l['amount'], 2);
            $total += $amount;
            DB::table('note_de_frais_detail')->insert([
                'NF_ID' => $id, 'NFD_ORDER' => $i + 1, 'NFD_DATE_FRAIS' => $l['date'] ?: null, 'TF_CODE' => $l['type'],
                'QUANTITE' => $l['qty'] ?? null, 'AMOUNT' => $amount, 'LIEU' => mb_substr((string) $l['place'], 0, 100),
                'NFD_DESCRIPTION' => mb_substr((string) $l['description'], 0, 200),
            ]);
        }
        DB::table('note_de_frais')->where('NF_ID', $id)->update(['TOTAL_AMOUNT' => round($total, 2)]);
    }

    private function context(int $id, User $by): NotificationContext
    {
        $note = $this->note($id);
        $sid = (int) $note->S_ID;
        $parent = DB::table('section')->where('S_ID', $sid)->value('S_PARENT');

        return (new NotificationContext($by, 'note_de_frais', $id))
            ->tags([
                'note.numero' => $this->number($note),
                'note.beneficiaire' => trim($note->P_PRENOM.' '.mb_strtoupper((string) $note->P_NOM)),
                'note.montant' => number_format((float) $note->TOTAL_AMOUNT, 2, ',', ' ').' €',
                'note.statut' => (string) $note->FS_DESCRIPTION,
                'note.motif' => (string) ($note->TM_DESCRIPTION ?? ''),
                'note.commentaire' => (string) ($note->COMMENT ?? ''),
                'note.lien' => route('expense.show', $id),
            ])
            ->role('beneficiaire', [(int) $note->P_ID])
            ->scope('section_note', $parent !== null && (int) $parent >= 0 ? [$sid, (int) $parent] : [$sid], $sid);
    }
}
