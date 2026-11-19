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

namespace App\Exceptions;

use App\Services\UploadSecurityService;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Thrown by {@see UploadSecurityService} when an uploaded file
 * fails a safety check (forbidden type, MIME mismatch, malware hit, …).
 *
 * Carries the form field name so it can be converted into a normal validation
 * error, keeping the rejection reason visible to the user on the form they
 * submitted rather than surfacing as a 500.
 */
class UploadRejectedException extends RuntimeException
{
    public function __construct(string $message, private readonly string $field = 'file')
    {
        parent::__construct($message);
    }

    public function field(): string
    {
        return $this->field;
    }

    /** Convert to a Laravel ValidationException bound to the offending field. */
    public function toValidationException(): ValidationException
    {
        return ValidationException::withMessages([
            $this->field => [$this->getMessage()],
        ]);
    }
}
