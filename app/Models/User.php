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

namespace App\Models;

use App\Models\Concerns\HasAvatar;
use App\Services\PermissionResolver;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * Auth-side model for the legacy `pompier` table (domain concerns live on
 * {@see Personnel}, which maps to the same table).
 *
 * @property int $P_ID
 * @property string|null $P_CODE
 * @property string|null $P_MDP
 * @property Carbon|string|null $P_MDP_EXPIRY
 * @property int|null $P_NB_CONNECT
 * @property int|null $P_PASSWORD_FAILURE
 * @property Carbon|string|null $P_ACCEPT_DATE
 * @property string|null $P_STATUT
 * @property string|null $P_PHOTO
 * @property int|null $P_SECTION
 * @property int|null $GP_ID
 * @property int|null $GP_ID2
 * @property bool $P_SUPERADMIN
 * @property Carbon|null $P_LAST_CONNECT
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|string|null $two_factor_confirmed_at
 * @property string|null $P_EMAIL
 * @property string|null $P_PHONE
 * @property string|null $P_PHONE2
 * @property string|null $P_PRENOM
 * @property string|null $P_NOM
 */
class User extends Authenticatable
{
    use HasAvatar, Notifiable, TwoFactorAuthenticatable;

    protected $table = 'pompier';

    protected $primaryKey = 'P_ID';

    public $timestamps = false;

    protected $hidden = [
        'P_MDP',
    ];

    protected $casts = [
        'P_LAST_CONNECT' => 'datetime',
        'P_SUPERADMIN' => 'boolean',
    ];

    public function getAuthIdentifierName(): string
    {
        return 'P_ID';
    }

    public function getAuthPassword(): string
    {
        return (string) $this->P_MDP;
    }

    // Legacy table has no remember_token column yet.
    public function getRememberToken()
    {
        return null;
    }

    public function setRememberToken($value): void {}

    public function getRememberTokenName(): string
    {
        return '';
    }

    /**
     * Check whether this user has the given permission (F_ID) in their active
     * section context. Global groups (GP_ID / GP_ID2) always apply; roles apply
     * within the active section and its ancestors; the section ceiling caps
     * everything. See {@see PermissionResolver}.
     */
    public function hasPermission(int $fid): bool
    {
        $resolver = app(PermissionResolver::class);

        return $resolver->allows(
            $this,
            $fid,
            $resolver->activeSectionId($this),
            $resolver->activeRoleId($this),
        );
    }

    /** Check a permission in an explicit section, ignoring the active-role filter. */
    public function hasPermissionInSection(int $fid, ?int $sectionId): bool
    {
        return app(PermissionResolver::class)->allows($this, $fid, $sectionId);
    }

    /** Super-admin is the account flag pompier.P_SUPERADMIN: uncappable full access. */
    public function isSuperAdmin(): bool
    {
        return app(PermissionResolver::class)->isSuperAdmin($this);
    }

    /**
     * Returns true for a super-admin or anyone holding the habilitations-management
     * permission (security/habilitations, F_ID 9).
     */
    public function isAdmin(): bool
    {
        return $this->isSuperAdmin() || $this->hasPermission(9);
    }

    /** Route mail notifications to the member's e-mail address. */
    public function routeNotificationForMail(): ?string
    {
        return $this->P_EMAIL ?: null;
    }

    /** Route SMS notifications to the mobile (P_PHONE2), falling back to P_PHONE. */
    public function routeNotificationForSms(): ?string
    {
        return $this->P_PHONE2 ?: ($this->P_PHONE ?: null);
    }

    /** Display name used in notification greetings. */
    public function getFullNameAttribute(): string
    {
        return trim(Str::ucfirst((string) $this->P_PRENOM).' '.mb_strtoupper((string) $this->P_NOM));
    }
}
