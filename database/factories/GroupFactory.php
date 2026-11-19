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

use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Group>
 */
class GroupFactory extends Factory
{
    protected $model = Group::class;

    public function definition(): array
    {
        return [
            'GP_ID' => fake()->unique()->numberBetween(900, 999),
            'GP_DESCRIPTION' => 'DEV '.fake()->unique()->word(),
            'TR_CONFIG' => 1,
            'TR_SUB_POSSIBLE' => 0,
            'TR_ALL_POSSIBLE' => 0,
            'TR_WIDGET' => 0,
            'GP_USAGE' => 'internes',
            'GP_ASTREINTE' => 0,
            'GP_ORDER' => 50,
        ];
    }
}
