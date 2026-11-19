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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * #28: setting 80 (`ameliorations`) still described the legacy eBrigade
 * telemetry, which shared names, e-mails and IPs. Describe the anonymous one.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('configuration')->where('ID', 80)->update([
            'DESCRIPTION' => 'Envoyer chaque semaine aux développeurs d\'OpenBrigade des informations anonymes : version, type d\'organisation, nombre de membres arrondi.',
        ]);
    }

    public function down(): void
    {
        DB::table('configuration')->where('ID', 80)->update([
            'DESCRIPTION' => 'Partager certaines informations de mon installation avec les dévelopeurs de eBrigade en vue d\'améliorer l\'application',
        ]);
    }
};
