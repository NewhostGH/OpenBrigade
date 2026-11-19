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

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * SMS history: native successor to legacy `histo_sms.php` ("Historique SMS").
 *
 * Read-only listing of sent SMS from the legacy `smslog` table, joined to the
 * recipient ({@see User} → `pompier`) and to both the recipient's
 * section and the sending SMS account's section. Rows are section-scoped on the
 * recipient's section through {@see SectionScopeService}, so a user only ever
 * sees SMS sent to members of sections they may access.
 */
class SmsHistoryService implements ServiceInterface
{
    public function __construct(
        private readonly SectionScopeService $scope,
    ) {}

    /**
     * Paginated SMS history, optionally narrowed to a section and an
     * (inclusive) date range. $refine (the list search) adds criteria and the
     * order; without it, most recent first.
     *
     * @return LengthAwarePaginator<int,object>
     */
    public function history(?int $sectionId, ?string $from, ?string $to, int $perPage = 50, ?callable $refine = null): LengthAwarePaginator
    {
        $query = DB::table('smslog as s')
            ->join('pompier as p', 'p.P_ID', '=', 's.P_ID')
            ->leftJoin('section as se', 'se.S_ID', '=', 'p.P_SECTION')
            ->leftJoin('section as sm', 'sm.S_ID', '=', 's.S_ID')
            ->when($from !== null, fn ($q) => $q->whereDate('s.S_DATE', '>=', $from))
            ->when($to !== null, fn ($q) => $q->whereDate('s.S_DATE', '<=', $to))
            ->select(
                's.P_ID',
                'p.P_NOM',
                'p.P_PRENOM',
                's.S_DATE',
                's.S_NB',
                's.S_TEXTE',
                'se.S_CODE as recipient_section',
                'sm.S_CODE as account_code',
                's.S_PROVIDER',
            );

        $this->scope->apply($query, 'p.P_SECTION', $sectionId);
        $refine !== null ? $refine($query) : $query->orderByDesc('s.S_DATE');

        return $query->paginate($perPage)->withQueryString();
    }
}
