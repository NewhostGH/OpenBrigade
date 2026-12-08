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

use App\Services\MainCouranteService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Move the main courante entries into one day log per section and day (UI
 * plan item 3): each entry of an MC activity that is not the day log of its
 * section and date goes to that day log (opened if needed). Entries with
 * engaged teams or victims stay where they are (team numbers belong to their
 * activity). Every move is recorded in ob_mc_regroup; --rollback undoes them.
 */
class MainCouranteGroup extends Command
{
    protected $signature = 'ob:main-courante:group
        {--dry-run : Show what would move, change nothing}
        {--rollback : Put the moved entries back and remove the day logs it opened}';

    protected $description = 'Group main courante entries into one day log per section and day';

    public function handle(MainCouranteService $logs): int
    {
        $this->counts('Before');
        $result = $this->option('rollback') ? $this->rollback() : $this->group($logs);
        if ($this->option('dry-run')) {
            $this->warn('Dry run: nothing was changed.');
        } else {
            $this->counts('After');
        }

        return $result;
    }

    private function group(MainCouranteService $logs): int
    {
        $entries = DB::table('evenement_log as l')->join('evenement as e', 'e.E_CODE', '=', 'l.E_CODE')
            ->where('e.TE_CODE', 'MC')->where('e.E_CANCELED', 0)->whereNotNull('l.EL_DEBUT')
            ->orderBy('l.EL_ID')->get(['l.EL_ID', 'l.E_CODE', 'l.EL_DEBUT', 'e.S_ID']);
        $busy = DB::table('intervention_equipe')->pluck('EL_ID')->merge(DB::table('victime')->pluck('EL_ID'))->map(fn ($v) => (int) $v)->unique()->flip();

        $moves = [];
        $skipped = $done = 0;
        $opened = [];
        foreach ($entries as $e) {
            $date = CarbonImmutable::parse($e->EL_DEBUT)->startOfDay();
            $key = $e->S_ID.'|'.$date->toDateString();
            $target = $opened[$key] ?? $logs->day((int) $e->S_ID, $date)?->E_CODE;
            if ($target !== null && (int) $target === (int) $e->E_CODE) {
                $done++;

                continue;
            }
            if (isset($busy[(int) $e->EL_ID])) {
                $skipped++;

                continue;
            }
            $created = $target === null;
            if ($created) {
                $target = $this->option('dry-run') ? 'new:'.$key : $logs->open((int) $e->S_ID, $date, null);
                $opened[$key] = $target;
            }
            $moves[] = [(int) $e->EL_ID, (int) $e->E_CODE, $target, $created];
        }

        $this->table(['Entry', 'From activity', 'To day log', 'Opened'], array_map(fn ($m) => [$m[0], $m[1], $m[2], $m[3] ? 'yes' : ''], $moves));
        $this->info(sprintf('%d entries to move, %d day logs to open, %d already in their day log, %d kept (teams or victims).',
            count($moves), count($opened), $done, $skipped));
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($moves): void {
            foreach ($moves as [$id, $from, $to, $created]) {
                DB::table('ob_mc_regroup')->insert(['log_id' => $id, 'from_code' => $from, 'to_code' => $to, 'created' => $created, 'moved_at' => now()]);
                DB::table('evenement_log')->where('EL_ID', $id)->update(['E_CODE' => $to]);
                DB::table('document')->where('EL_ID', $id)->update(['E_CODE' => $to]);
            }
        });

        return self::SUCCESS;
    }

    private function rollback(): int
    {
        $moves = DB::table('ob_mc_regroup')->orderBy('log_id')->get();
        $opened = $moves->where('created', true)->pluck('to_code')->unique();
        $this->info(sprintf('%d entries to put back, %d day logs to remove.', $moves->count(), $opened->count()));
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        DB::transaction(function () use ($moves, $opened): void {
            foreach ($moves as $m) {
                DB::table('evenement_log')->where('EL_ID', $m->log_id)->update(['E_CODE' => $m->from_code]);
                DB::table('document')->where('EL_ID', $m->log_id)->update(['E_CODE' => $m->from_code]);
            }
            foreach ($opened as $code) {
                if (! DB::table('evenement_log')->where('E_CODE', $code)->exists()) {
                    DB::table('evenement_horaire')->where('E_CODE', $code)->delete();
                    DB::table('evenement')->where('E_CODE', $code)->where('TE_CODE', 'MC')->delete();
                }
            }
            DB::table('ob_mc_regroup')->delete();
        });

        return self::SUCCESS;
    }

    private function counts(string $when): void
    {
        $mc = DB::table('evenement')->where('TE_CODE', 'MC')->where('E_CANCELED', 0);
        $withEntries = (clone $mc)->whereIn('E_CODE', DB::table('evenement_log')->select('E_CODE'))->count();
        $entries = DB::table('evenement_log')->whereIn('E_CODE', (clone $mc)->select('E_CODE'))->count();
        $this->line(sprintf('%s: %d MC activities (%d with entries), %d entries.', $when, (clone $mc)->count(), $withEntries, $entries));
    }
}
