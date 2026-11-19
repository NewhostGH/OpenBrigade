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

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        return [
            'E_CODE' => fake()->unique()->numberBetween(900000, 999999),
            'TE_CODE' => 'FOR',
            'S_ID' => 0,
            'E_LIBELLE' => 'DEV Event '.fake()->words(2, true),
            'E_LIEU' => fake()->city(),
            'E_NB_DPS' => 0,
            'E_OPEN_TO_EXT' => 0,
            'E_CLOSED' => 0,
            'E_CANCELED' => 0,
            'E_MAIL1' => 0,
            'E_MAIL2' => 0,
            'E_MAIL3' => 0,
            'E_ALLOW_REINFORCEMENT' => 0,
            'TAV_ID' => 1,
            'E_FLAG1' => 0,
            'E_VISIBLE_OUTSIDE' => 0,
            'E_REPAS' => 0,
            'E_TRANSPORT' => 0,
            'E_PARTIES' => 1,
            'E_EQUIPE' => 0,
            'E_VISIBLE_INSIDE' => 1,
            'E_EXTERIEUR' => 0,
            'E_COLONNE_RENFORT' => 0,
            'E_ANOMALIE' => 0,
        ];
    }
}
