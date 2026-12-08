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

use App\Services\EventNotificationService;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Daily activity reminders (legacy reminder.php, the competence part being
 * ob:reminders:expiry): day-before reminders to participants who asked for one,
 * and missing-statistics reminders to responsables 3 days after an activity.
 */
class RemindersActivities extends Command
{
    protected $signature = 'ob:reminders:activities {--date= : Run as if today were this date (Y-m-d)}';

    protected $description = 'Send day-before participation reminders and missing-statistics reminders';

    public function handle(EventNotificationService $events, NotificationService $mail): int
    {
        if (! $mail->isMailAllowed()) {
            $this->warn('Mail is disabled (mail_allowed = 0): nothing sent.');

            return self::SUCCESS;
        }

        $today = $this->option('date') ? Carbon::parse((string) $this->option('date'))->startOfDay() : Carbon::today();

        $reminders = $events->dayBeforeReminders($today->copy()->addDay());
        $statistics = $events->missingStatistics($today->copy()->subDays(3));

        $this->info("Day-before reminders queued: {$reminders}. Missing-statistics reminders queued: {$statistics}.");

        return self::SUCCESS;
    }
}
