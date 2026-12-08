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

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * CoreSeeder holds the production-canonical data (habilitation base groups,
     * permission catalog, super-admin account) and runs everywhere.
     * DevelopmentDataSeeder adds throwaway fixtures and runs only outside
     * production.
     */
    public function run(): void
    {
        $this->call(CoreSeeder::class);

        if (app()->environment(['local', 'development', 'testing'])) {
            $this->call(DevelopmentDataSeeder::class);
        }
    }
}
