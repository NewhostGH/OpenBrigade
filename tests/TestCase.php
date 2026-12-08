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

namespace Tests;

use App\Services\FeatureService;
use App\Services\GeneralSettingService;
use App\Services\OrganisationSetupService;
use App\Services\PermissionResolver;
use App\Services\Plugins\PluginStateService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Mockery;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Views render the full layout, which pulls in @vite assets. CI does not
        // build the frontend, so stub Vite to keep tests independent of a built
        // manifest.
        $this->withoutVite();

        // The interface follows the browser (SetLocale) and Symfony's test requests announce
        // "en-us": browse in French like the users, tests of the English pages set their own header.
        $this->withHeader('Accept-Language', 'fr-FR,fr;q=0.9');

        // The navbar composer reads section/role context from the resolver on
        // every page render. Tests run without a database, so default to a
        // no-op resolver; individual tests can rebind it as needed.
        $resolver = Mockery::mock(PermissionResolver::class)->makePartial();
        $resolver->shouldReceive('activeSectionId')->andReturn(null)->byDefault();
        $resolver->shouldReceive('activeRoleId')->andReturn(null)->byDefault();
        $resolver->shouldReceive('userRoles')->andReturn(collect())->byDefault();
        $this->app->instance(PermissionResolver::class, $resolver);

        // Tests run without the ob_feature table: every feature is on, except
        // multi_site (it changes the section queries); tests can rebind.
        $features = Mockery::mock(FeatureService::class)->makePartial();
        $features->shouldReceive('isEnabled')->andReturnUsing(fn (string $key) => $key !== 'multi_site')->byDefault();
        $this->app->instance(FeatureService::class, $features);

        // The RequireSetup middleware consults the first-run flag on every
        // request; without a database that reads as "unconfigured" and every
        // route redirects to /setup. Default to a completed install; setup
        // tests can rebind.
        $setup = Mockery::mock(OrganisationSetupService::class)->makePartial();
        $setup->shouldReceive('isCompleted')->andReturn(true)->byDefault();
        $this->app->instance(OrganisationSetupService::class, $setup);

        // General settings (maintenance mode, mandatory photo, timezone…) are
        // consulted at boot and on every request. Default to a plain install
        // with everything off; individual tests can rebind.
        $general = Mockery::mock(GeneralSettingService::class)->makePartial();
        $general->shouldReceive('get')->andReturnUsing(
            fn (string $name) => match ($name) {
                'version', 'application_title', 'cisurl' => '',
                'timezone' => 'Europe/Paris',
                'default_money' => 'Euro',
                'default_money_symbol' => '€',
                'phone_prefix' => '+33',
                'min_numbers_in_phone' => '10',
                default => '0',
            }
        )->byDefault();
        $this->app->instance(GeneralSettingService::class, $general);

        // The plugin loader consults the installed-plugin state at boot.
        // Default to "no plugins"; plugin tests can rebind.
        $plugins = Mockery::mock(PluginStateService::class)->makePartial();
        $plugins->shouldReceive('enabledPlugins')->andReturn([])->byDefault();
        $this->app->instance(PluginStateService::class, $plugins);
    }
}
