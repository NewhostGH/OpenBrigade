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

use App\Jobs\QueueHeartbeatJob;
use Illuminate\Support\Facades\Schedule;

// The command itself decides whether the user-configured schedule (frequency,
// run time, start date, day of week/month: see ob_backup_settings) is due.
Schedule::command('ob:backup:run-scheduled')->everyMinute();

// Trim the observability log to its configured retention window (daily, 03:10).
Schedule::command('ob:logs:prune')->dailyAt('03:10');

// GDPR retention purge (#7): off until a retention period is set.
Schedule::command('ob:gdpr:purge')->monthlyOn(1, '03:20')->withoutOverlapping();

// Notify members of qualifications / medical aptitudes expiring soon (daily, 07:00).
Schedule::command('ob:reminders:expiry')->dailyAt('07:00')->withoutOverlapping();

// Day-before participation reminders + missing statistics (legacy reminder.php).
Schedule::command('ob:reminders:activities')->dailyAt('18:00')->withoutOverlapping();

// Prove the scheduler → queue → worker chain end to end: a worker stamps a
// cache key the queue health probe checks for staleness. Pointless (and
// misleading) on the sync driver, where no worker exists.
if (config('queue.default') !== 'sync') {
    Schedule::job(new QueueHeartbeatJob)->everyFiveMinutes();
}

// Anonymous opt-in telemetry ping (Mondays 03:30: the command itself checks
// the "Aider à améliorer" setting and sends nothing when it is off).
Schedule::command('ob:telemetry:ping')->weeklyOn(1, '03:30');

// Weekly OPTIMIZE TABLE pass (Sundays 04:30, off-peak: gated inside the
// command on the auto_optimize setting).
Schedule::command('ob:db:optimize')->weeklyOn(0, '04:30')->withoutOverlapping();

// Weekly restore drill: prove the latest backup is actually recoverable
// (Mondays 04:00). Gated by the backup.restore_drill config flag.
if (config('backup.restore_drill')) {
    Schedule::command('ob:backup:restore-drill')->weeklyOn(1, '04:00')->withoutOverlapping();
}

// Shared positions (#122): kept 24 hours, finished location requests expire.
Schedule::command('ob:positions:purge')->hourly()->withoutOverlapping();
