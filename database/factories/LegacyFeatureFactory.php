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

namespace Database\Factories;

use App\Models\LegacyFeature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegacyFeature>
 */
class LegacyFeatureFactory extends Factory
{
    protected $model = LegacyFeature::class;

    public function definition(): array
    {
        return [
            'F_ID' => fake()->unique()->numberBetween(9000, 9999),
            'F_LIBELLE' => 'DEV '.fake()->words(2, true),
            'F_TYPE' => 0,
            'TF_ID' => 0,
            'F_FLAG' => 0,
            'F_DESCRIPTION' => fake()->sentence(),
        ];
    }
}
