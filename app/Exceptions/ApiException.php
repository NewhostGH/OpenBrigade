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

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A refused /api/v1 call, rendered in the legacy eBrigade envelope:
 * {"status":"error","errnum":<code>,"message":"..."}.
 *
 * The numeric code is kept identical to the legacy api/ scripts so existing
 * consumers that branch on `errnum` keep working; the HTTP status is new.
 */
class ApiException extends RuntimeException
{
    public function __construct(public readonly int $errnum, string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'errnum' => $this->errnum,
            'message' => $this->getMessage(),
        ], $this->status);
    }
}
