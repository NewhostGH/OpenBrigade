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

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use App\Services\ServiceInterface;
use App\Services\Sms\Drivers\ClickatellSender;
use App\Services\Sms\Drivers\HttpSmsSender;
use App\Services\Sms\Drivers\LogSmsSender;
use App\Services\Sms\Drivers\NullSmsSender;
use App\Services\Sms\Drivers\SmsEagleSender;
use App\Services\Sms\Drivers\SmsGatewayMeSender;
use App\Services\Sms\Drivers\SmsModeSender;
use App\Services\SmsSettingService;
use InvalidArgumentException;

/**
 * Provider-agnostic SMS entry point. The driver and its credentials are
 * resolved at send time from the administrable settings (Administration ▸
 * Notifications, via {@see SmsSettingService}) with config/sms.php as the
 * defaults: so a settings change applies without a restart. Callers and the
 * notification SMS channel never depend on a concrete provider. Messages
 * written in Communication ▸ Messages are logged in `smslog` by
 * MessageComposerService (Communication ▸ Historique SMS).
 */
class SmsManager implements ServiceInterface
{
    /** Send a one-off SMS. Returns the driver's result. */
    public function send(string $to, string $body, ?string $from = null): SmsResult
    {
        $message = new SmsMessage($to, $body, $from ?? config('sms.from'));

        return $this->driver()->send($message);
    }

    /** Send a pre-built message. */
    public function sendMessage(SmsMessage $message): SmsResult
    {
        if ($message->from === null) {
            $message->from = config('sms.from');
        }

        return $this->driver()->send($message);
    }

    public function driver(): SmsSender
    {
        $settings = app(SmsSettingService::class);

        return $this->resolve($settings->driver(), $settings);
    }

    private function resolve(string $name, SmsSettingService $settings): SmsSender
    {
        return match ($name) {
            'log' => new LogSmsSender,
            'null' => new NullSmsSender,
            'smsgatewayme' => new SmsGatewayMeSender($settings->smsGatewayMeOptions()),
            'smsmode' => new SmsModeSender($settings->smsModeOptions()),
            'clickatell' => new ClickatellSender($settings->clickatellOptions()),
            'smseagle' => new SmsEagleSender($settings->smsEagleOptions()),
            'http' => new HttpSmsSender($settings->httpOptions()),
            default => throw new InvalidArgumentException("Unsupported SMS driver [{$name}]."),
        };
    }
}
