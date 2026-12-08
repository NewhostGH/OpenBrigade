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

namespace App\Services\ListSearch\Lists;

use App\Models\ObLogEntry;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\LoggingSettingService;

/**
 * Monitoring ▸ Journaux list (UI plan D2.4o). Field keys match the column keys
 * of AdminController::logColumns().
 */
class MonitoringLogList implements ListDefinition
{
    public function key(): string
    {
        return 'monitoring_log';
    }

    public function fields(): array
    {
        $canals = array_keys(LoggingSettingService::CANALS);

        return [
            new ListField('date', 'created_at', 'admin.monitoring.col_date', ListField::DATE),
            new ListField('canal', 'channel', 'admin.monitoring.col_channel', ListField::ENUM, array_combine($canals, $canals)),
            new ListField('level', 'level', 'admin.monitoring.col_level', ListField::ENUM,
                array_combine(ObLogEntry::LEVELS, array_map('ucfirst', ObLogEntry::LEVELS))),
            new ListField('message', 'message', 'admin.monitoring.col_message'),
            new ListField('url', 'url', 'admin.monitoring.col_route'),
            new ListField('user', 'p_id', 'admin.monitoring.col_user', sortable: false, searchable: false),
            new ListField('details', 'context', 'admin.monitoring.col_context', sortable: false, searchable: false),
        ];
    }

    public function defaultColumns(): array
    {
        return ['date', 'canal', 'level', 'message', 'user'];
    }
}
