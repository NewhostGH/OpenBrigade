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

/**
 * Provider-agnostic outbound SMS. Built by callers (or a notification's
 * toSms()) and handed to an {@see SmsSender} driver.
 */
class SmsMessage
{
    public function __construct(
        public string $to,
        public string $body,
        public ?string $from = null,
    ) {}

    public function to(string $to): static
    {
        $this->to = $to;

        return $this;
    }

    public function body(string $body): static
    {
        $this->body = $body;

        return $this;
    }

    public function from(?string $from): static
    {
        $this->from = $from;

        return $this;
    }
}
