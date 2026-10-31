<?php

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
