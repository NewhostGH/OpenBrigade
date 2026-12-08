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

namespace App\Console\Commands;

use App\Services\NotificationEngine;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationContext;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * E-mail members whose expirable qualifications / medical aptitudes are about
 * to lapse. Each expirable poste can define its own warning window
 * (poste.DAYS_WARNING); the --days option is the fallback when it is 0.
 *
 * Scheduled daily from routes/console.php. One digest email per member.
 */
class RemindersExpiry extends Command
{
    protected $signature = 'ob:reminders:expiry {--days=30 : Default warning window when a poste sets none} {--dry-run : List who would be notified without sending}';

    protected $description = 'Notify members of qualifications/aptitudes expiring soon';

    public function handle(NotificationService $notifications, NotificationEngine $engine): int
    {
        if (! $this->option('dry-run') && ! $notifications->isMailAllowed()) {
            $this->warn('Mail is disabled (mail_allowed = 0): nothing sent.');

            return self::SUCCESS;
        }

        $defaultDays = max(1, (int) $this->option('days'));
        $today = Carbon::today();
        $horizon = $today->copy()->addDays($defaultDays);

        // Pull every expirable qualification with an expiry date within the
        // widest possible window, then filter per-poste against its own
        // DAYS_WARNING (falling back to the default) in PHP.
        $rows = DB::table('qualification as q')
            ->join('poste as p', 'p.PS_ID', '=', 'q.PS_ID')
            ->join('pompier as m', 'm.P_ID', '=', 'q.P_ID')
            ->where('p.PS_EXPIRABLE', 1)
            ->whereNotNull('q.Q_EXPIRATION')
            ->whereNull('m.P_FIN')
            ->whereNotNull('m.P_EMAIL')
            ->where('m.P_EMAIL', '!=', '')
            ->where('q.Q_EXPIRATION', '>=', $today->toDateString())
            ->where('q.Q_EXPIRATION', '<=', $horizon->toDateString())
            ->get([
                'q.P_ID', 'q.Q_EXPIRATION', 'p.DESCRIPTION', 'p.DAYS_WARNING',
                'm.P_EMAIL', 'm.P_PRENOM', 'm.P_NOM', 'm.P_SECTION',
            ]);

        // Group the due ones by member.
        $byMember = [];
        foreach ($rows as $row) {
            $window = ((int) $row->DAYS_WARNING) > 0 ? (int) $row->DAYS_WARNING : $defaultDays;
            $expiry = Carbon::parse($row->Q_EXPIRATION);

            if ($expiry->gt($today->copy()->addDays($window))) {
                continue; // outside this poste's own warning window
            }

            $byMember[$row->P_ID]['member'] ??= $row;
            $byMember[$row->P_ID]['items'][] = [
                'label' => $row->DESCRIPTION,
                'date' => $expiry,
            ];
        }

        if ($byMember === []) {
            $this->info('No qualifications expiring in the window: nothing to send.');

            return self::SUCCESS;
        }

        $sent = 0;
        foreach ($byMember as $group) {
            $member = $group['member'];
            if ($this->option('dry-run')) {
                $this->line("[dry-run] {$member->P_EMAIL} - ".count($group['items']).' qualification(s)');

                continue;
            }

            $context = (new NotificationContext(null, 'pompier', (int) $member->P_ID))
                ->role('personne', [(int) $member->P_ID])
                ->scope('section_personne', [(int) $member->P_SECTION])
                ->list('competences', collect($group['items'])
                    ->sortBy(fn ($i) => $i['date'])
                    ->map(fn ($i) => ['competence.libelle' => $i['label'], 'competence.date' => $i['date']->format('d/m/Y')])
                    ->values()->all());

            if ($engine->raise('competence.expiration', $context) > 0) {
                $sent++;
            }
        }

        $this->info($this->option('dry-run')
            ? count($byMember).' member(s) would be notified.'
            : "Expiry reminders queued for {$sent} member(s).");

        return self::SUCCESS;
    }
}
