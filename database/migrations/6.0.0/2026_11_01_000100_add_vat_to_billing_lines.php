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
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * #15: optional VAT rate per quote / invoice line (percentage, 0 = none).
 * Legacy eBrigade had no VAT; existing lines stay at 0.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('evenement_facturation_detail') && ! Schema::hasColumn('evenement_facturation_detail', 'ef_tva')) {
            Schema::table('evenement_facturation_detail', function (Blueprint $t): void {
                $t->float('ef_tva')->default(0)->after('ef_rem');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('evenement_facturation_detail', 'ef_tva')) {
            Schema::table('evenement_facturation_detail', fn (Blueprint $t) => $t->dropColumn('ef_tva'));
        }
    }
};
