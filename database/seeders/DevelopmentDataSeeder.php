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

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Throwaway fixtures for local development and tests only (never production:
 * gated in {@see DatabaseSeeder}). The canonical habilitation data and the
 * super-admin account are owned by {@see CoreSeeder}; the demo organisation
 * lives in {@see DemoScenarioSeeder}.
 */
class DevelopmentDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoScenarioSeeder::class);
    }
}
