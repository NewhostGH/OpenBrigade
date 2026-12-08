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

/**
 * Outcome of an SMS send attempt, returned by every driver so callers get a
 * uniform result regardless of provider.
 */
class SmsResult
{
    public function __construct(
        public bool $success,
        public string $driver,
        public ?string $reference = null,
        public ?string $error = null,
    ) {}

    public static function ok(string $driver, ?string $reference = null): self
    {
        return new self(true, $driver, $reference);
    }

    public static function failed(string $driver, string $error): self
    {
        return new self(false, $driver, null, $error);
    }
}
