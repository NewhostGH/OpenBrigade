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

namespace App\Services\Sms\Drivers;

use App\Contracts\SmsSender;
use App\Services\Sms\SmsMessage;
use App\Services\Sms\SmsResult;
use Illuminate\Support\Facades\Log;

/**
 * Dev-safe driver: records the SMS in the log and sends nothing. The default
 * so a fresh install never accidentally bills a real gateway.
 */
class LogSmsSender implements SmsSender
{
    public function send(SmsMessage $message): SmsResult
    {
        Log::channel(config('logging.default'))->info('SMS (log driver, not sent)', [
            'to' => $message->to,
            'from' => $message->from,
            'body' => $message->body,
        ]);

        return SmsResult::ok($this->name());
    }

    public function name(): string
    {
        return 'log';
    }
}
