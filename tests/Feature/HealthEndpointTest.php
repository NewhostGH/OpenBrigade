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

it('exposes a public health endpoint returning JSON', function () {
    $response = $this->get('/health');

    $response->assertOk()
        ->assertJsonStructure([
            'status',
            'version',
            'timestamp',
            'checks' => [
                'database' => ['status'],
                'cache' => ['status'],
                'storage' => ['status'],
                'disk' => ['status'],
                'clamav' => ['status'],
                'redis' => ['status'],
                'queue' => ['status'],
                'mail' => ['status'],
            ],
        ]);

    expect($response->json('status'))->not->toBe('down');
});

it('does not require authentication for the health endpoint', function () {
    // No actingAs: an anonymous uptime probe must still get a report.
    $this->get('/health')->assertOk();
});
