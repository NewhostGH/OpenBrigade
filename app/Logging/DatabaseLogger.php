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

namespace App\Logging;

use Monolog\Level;
use Monolog\Logger;

/**
 * Factory for the custom `database` log channel (config/logging.php).
 *
 * Returns a Monolog logger whose single handler persists records to
 * `ob_log_entry`, enriched with request/actor context. The minimum level is
 * driven by config so the runtime can raise/lower it from the admin settings.
 */
class DatabaseLogger
{
    public function __invoke(array $config): Logger
    {
        $level = Level::fromName(ucfirst($config['level'] ?? 'warning'));

        $handler = new DatabaseLogHandler($level);

        $logger = new Logger('database');
        $logger->pushProcessor(new RequestContextProcessor);
        $logger->pushHandler($handler);

        return $logger;
    }
}
