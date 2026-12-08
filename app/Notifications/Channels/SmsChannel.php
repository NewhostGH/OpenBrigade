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

namespace App\Notifications\Channels;

use App\Services\Sms\SmsManager;
use App\Services\Sms\SmsMessage;
use Illuminate\Notifications\Notification;

/**
 * Laravel notification channel for SMS. A notification opts in by declaring
 * "sms" in via() and implementing toSms($notifiable), returning a string or an
 * {@see SmsMessage}. The recipient number comes from the notifiable's
 * routeNotificationFor('sms').
 */
class SmsChannel
{
    public function __construct(private readonly SmsManager $sms) {}

    public function send(mixed $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toSms')) {
            return;
        }

        $to = $notifiable->routeNotificationFor('sms', $notification);

        if (empty($to)) {
            return;
        }

        /** @var SmsMessage|string $content */
        $content = $notification->toSms($notifiable);

        $message = $content instanceof SmsMessage
            ? $content
            : new SmsMessage((string) $to, (string) $content);

        // Fall back to the notifiable's route when the message left it blank.
        if ($message->to === '') {
            $message->to = (string) $to;
        }

        $this->sms->sendMessage($message);
    }
}
