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

namespace App\Contracts;

use App\Services\Sms\SmsManager;
use App\Services\Sms\SmsMessage;
use App\Services\Sms\SmsResult;

/**
 * A single SMS provider. Implementations live under App\Services\Sms\Drivers
 * and are resolved by {@see SmsManager} from config('sms').
 * Adding a new provider means adding one driver: no caller changes.
 */
interface SmsSender
{
    public function send(SmsMessage $message): SmsResult;

    /** Short driver key, used in logs and results (e.g. "smsgatewayme"). */
    public function name(): string;
}
