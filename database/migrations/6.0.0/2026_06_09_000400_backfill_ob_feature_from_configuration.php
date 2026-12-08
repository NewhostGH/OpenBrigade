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
 * Back-fills `ob_feature` from the legacy `configuration` table.
 *
 * Source rows: the toggleable settings of TAB 1 ("Fonctionnalités") and
 * TAB 6 ("Modules"): i.e. YESNO = 1 and HIDDEN = 0. Hidden organisation-type
 * switches (army/sslia/hospital/sdis/syndicate/assoc) are intentionally skipped.
 *
 * Every feature is `native`: each one has its OpenBrigade implementation (Animaux
 * became a plugin and leaves the table in a later step).
 *
 * The `group` column places each feature in its functional domain so the admin
 * screen can group by domain rather than the legacy TAB 1 / TAB 6 split.
 */
return new class extends Migration
{
    /** Functional domain per feature key. */
    private const KEY_GROUPS = [
        'logistique' => ['vehicules', 'materiel', 'consommables'],
        'personnel' => ['competences', 'externes', 'staff_assignment', 'licences', 'grades', 'matricule'],
        'planning' => ['disponibilites', 'remplacements', 'gardes', 'activités', 'repos'],
        'operations' => ['main_courante', 'client', 'victime', 'renfort', 'animaux'],
        'finances' => ['cotisations', 'bank_accounts', 'bilan', 'notes'],
        'geographie' => ['geolocalize_enabled', 'carte'],
        'systeme' => ['chat', 'multi_site', 'notification'],
    ];

    /** Optional Font Awesome glyph per feature key (sidebar / admin screen). */
    private const ICONS = [
        'vehicules' => 'truck', 'materiel' => 'toolbox', 'consommables' => 'boxes',
        'activités' => 'calendar-alt', 'competences' => 'certificate',
        'disponibilites' => 'check-square', 'chat' => 'comments',
        'remplacements' => 'exchange-alt', 'cotisations' => 'receipt',
        'externes' => 'user-friends', 'bank_accounts' => 'university',
        'main_courante' => 'ambulance', 'client' => 'user-circle',
        'geolocalize_enabled' => 'map-marker-alt', 'carte' => 'map',
        'animaux' => 'paw', 'bilan' => 'chart-pie', 'notes' => 'file-invoice-dollar',
        'licences' => 'id-card', 'victime' => 'first-aid', 'renfort' => 'people-carry',
        'matricule' => 'hashtag', 'gardes' => 'shield-alt', 'grades' => 'star',
        'multi_site' => 'sitemap', 'staff_assignment' => 'users-cog',
        'repos' => 'bed', 'notification' => 'bell',
    ];

    /** eBrigade switches of features OpenBrigade does not have (WhatsApp groups). */
    private const NOT_PORTED = ['whatsapp'];

    public function up(): void
    {
        $now = now();

        $keyToGroup = [];
        foreach (self::KEY_GROUPS as $group => $keys) {
            foreach ($keys as $key) {
                $keyToGroup[$key] = $group;
            }
        }

        $rows = DB::table('configuration')
            ->whereIn('TAB', [1, 6])
            ->where('YESNO', 1)
            ->where('HIDDEN', 0)
            ->get();

        foreach ($rows as $row) {
            $key = trim((string) $row->NAME);
            if ($key === '' || in_array($key, self::NOT_PORTED, true)) {
                continue;
            }

            $name = trim(strip_tags((string) ($row->DISPLAY_NAME ?: $row->CARD_NAME ?: $row->NAME)));

            DB::table('ob_feature')->updateOrInsert(
                ['key' => $key],
                [
                    'name' => $name,
                    'description' => $row->DESCRIPTION ?: null,
                    'group' => $keyToGroup[$key] ?? null,
                    'status' => 'native',
                    'icon' => self::ICONS[$key] ?? null,
                    'enabled' => ((string) $row->VALUE === '1'),
                    'ordering' => (int) $row->ORDERING,
                    'legacy_config_id' => (int) $row->ID,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('ob_feature')->truncate();
    }
};
