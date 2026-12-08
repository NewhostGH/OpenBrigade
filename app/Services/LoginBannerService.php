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

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Login banner (Administration ▸ Sécurité ▸ Bandeau de connexion), replacing the
 * legacy specific_info.php notice. Shown on the login page and the dashboard
 * while active and inside its date window. With `info_connexion` (row 69) on,
 * members must acknowledge it once per version: pompier.P_ACCEPT_DATE2 is
 * compared with login_banner_updated_at, bumped when the text changes.
 */
class LoginBannerService
{
    public const LEVELS = ['info', 'warning'];

    /** configuration NAME => default VALUE */
    private const DEFAULTS = [
        'login_banner_active' => '0',
        'login_banner_text' => '',
        'login_banner_level' => 'info',
        'login_banner_start' => '',
        'login_banner_end' => '',
        'login_banner_updated_at' => '',
        'info_connexion' => '0',
    ];

    /** @var array<string, string>|null */
    private ?array $cache = null;

    /**
     * @return array{active: bool, text: string, level: string, start: string, end: string, updated_at: string, acknowledge: bool}
     */
    public function settings(): array
    {
        $v = $this->values();

        return [
            'active' => $v['login_banner_active'] === '1',
            'text' => $v['login_banner_text'],
            'level' => in_array($v['login_banner_level'], self::LEVELS, true) ? $v['login_banner_level'] : 'info',
            'start' => $v['login_banner_start'],
            'end' => $v['login_banner_end'],
            'updated_at' => $v['login_banner_updated_at'],
            'acknowledge' => $v['info_connexion'] === '1',
        ];
    }

    /**
     * The banner to show now, or null.
     *
     * @return array{text: string, level: string}|null
     */
    public function visible(): ?array
    {
        $s = $this->settings();
        if (! $s['active'] || trim($s['text']) === '') {
            return null;
        }

        $today = Carbon::today()->toDateString();
        if (($s['start'] !== '' && $today < $s['start']) || ($s['end'] !== '' && $today > $s['end'])) {
            return null;
        }

        return ['text' => $s['text'], 'level' => $s['level']];
    }

    public function needsAcknowledgement(int $personId): bool
    {
        if ($this->visible() === null || ! $this->settings()['acknowledge']) {
            return false;
        }

        try {
            $readAt = DB::table('pompier')->where('P_ID', $personId)->value('P_ACCEPT_DATE2');
        } catch (\Throwable) {
            return false;
        }

        if ($readAt === null) {
            return true;
        }

        $version = $this->settings()['updated_at'];

        return $version !== '' && (string) $readAt < $version;
    }

    public function acknowledge(int $personId): void
    {
        DB::table('pompier')->where('P_ID', $personId)->update(['P_ACCEPT_DATE2' => now()]);
    }

    /**
     * Save the admin form. A new text, or $forceReread, starts a new version that
     * members must acknowledge again.
     *
     * @param  array{active: bool, text: string, level: string, start: ?string, end: ?string, acknowledge: bool}  $data
     */
    public function save(array $data, bool $forceReread = false): void
    {
        $before = $this->settings();
        $text = str_replace("\r\n", "\n", trim($data['text']));

        $rows = [
            'login_banner_active' => $data['active'] ? '1' : '0',
            'login_banner_text' => $text,
            'login_banner_level' => in_array($data['level'], self::LEVELS, true) ? $data['level'] : 'info',
            'login_banner_start' => (string) ($data['start'] ?? ''),
            'login_banner_end' => (string) ($data['end'] ?? ''),
            'info_connexion' => $data['acknowledge'] ? '1' : '0',
        ];
        if ($forceReread || $text !== $before['text'] || $before['updated_at'] === '') {
            $rows['login_banner_updated_at'] = now()->format('Y-m-d H:i:s');
        }

        foreach ($rows as $name => $value) {
            DB::table('configuration')->where('NAME', $name)->update(['VALUE' => $value]);
        }

        $this->cache = null;
    }

    /** @return array<string, string> */
    private function values(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        try {
            $stored = DB::table('configuration')->whereIn('NAME', array_keys(self::DEFAULTS))->pluck('VALUE', 'NAME')->all();
        } catch (\Throwable) {
            $stored = [];
        }

        $values = [];
        foreach (self::DEFAULTS as $name => $default) {
            $values[$name] = isset($stored[$name]) ? (string) $stored[$name] : $default;
        }

        return $this->cache = $values;
    }
}
