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

use App\Services\PasswordPolicyService;
use App\Services\PermissionResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * The last super-admin guard only counts accounts that can still log in:
 * a locked-out, blocked, former or end-dated super-admin does not count.
 */

beforeEach(function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->integer('P_SUPERADMIN')->default(0);
        $t->integer('GP_ID')->default(0);
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->date('P_FIN')->nullable();
        $t->integer('P_PASSWORD_FAILURE')->nullable();
    });
    $this->mock(PasswordPolicyService::class, function (MockInterface $m): void {
        $m->shouldReceive('policyForUser')->andReturn(['max_attempts' => 5]);
    });
});

function superAdmin(int $id, array $extra = []): void
{
    DB::table('pompier')->insert(['P_ID' => $id, 'P_SUPERADMIN' => 1] + $extra);
}

it('protects the last super-admin when the other one is locked out', function () {
    superAdmin(1);
    superAdmin(2, ['P_PASSWORD_FAILURE' => 5]);

    $r = app(PermissionResolver::class);
    expect($r->superAdminCount())->toBe(1)
        ->and($r->isLastSuperAdmin(1))->toBeTrue()
        ->and($r->isLastSuperAdmin(2))->toBeFalse();
});

it('ignores blocked, former and end-dated super-admins', function () {
    superAdmin(1);
    superAdmin(2, ['GP_ID' => -1]);
    superAdmin(3, ['P_OLD_MEMBER' => 1]);
    superAdmin(4, ['P_FIN' => '2026-01-01']);

    expect(app(PermissionResolver::class)->isLastSuperAdmin(1))->toBeTrue();
});

it('lets one of two usable super-admins go', function () {
    superAdmin(1);
    superAdmin(2, ['P_PASSWORD_FAILURE' => 4]);

    expect(app(PermissionResolver::class)->isLastSuperAdmin(1))->toBeFalse();
});
