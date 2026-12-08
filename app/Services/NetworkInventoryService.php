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

namespace App\Services;

use App\Models\LdapDomain;
use App\Models\PluginRegistry;
use Throwable;

/**
 * Every outbound connection the application can open (Administration ▸ Sécurité ▸ Réseau), so the
 * network team can write the firewall rules. One row per flow, built from the live settings.
 */
class NetworkInventoryService
{
    public function __construct(
        private readonly SecuritySettingService $security,
        private readonly SmsSettingService $sms,
        private readonly GeneralSettingService $general,
        private readonly MapSourceService $maps,
    ) {}

    /**
     * @return list<array{service: string, active: bool, destinations: list<string>, condition: string, sent: string, from: string, test: ?array{url: string, id: string}}>
     */
    public function flows(): array
    {
        $t = fn (string $k, array $r = []) => __('admin.security.net.'.$k, $r);
        $server = $t('from_server');
        $rows = [];

        $rows[] = $this->row('Have I Been Pwned', true, ['api.pwnedpasswords.com:443'], $t('hibp_condition'), $t('hibp_sent'), $server,
            ['url' => route('admin.network.test-hibp'), 'id' => 'hibp']);

        try {
            $domains = LdapDomain::orderBy('priority')->get();
        } catch (Throwable) {
            $domains = collect();
        }
        foreach ($domains as $d) {
            $proto = $d->use_tls ? 'LDAPS' : ($d->use_starttls ? 'STARTTLS' : $t('unencrypted'));
            $rows[] = $this->row('LDAP · '.$d->name, (bool) $d->enabled, [$d->host.':'.$d->port.' ('.$proto.')'],
                $t('ldap_condition'), $t('ldap_sent'), $server, ['url' => route('admin.ldap.test', $d->id), 'id' => 'ldap-'.$d->id]);
        }

        $rows[] = $this->row('ClamAV', $this->security->bool('sec_upload_scan_enabled'),
            [$this->security->string('sec_clamav_host').':'.$this->security->int('sec_clamav_port')],
            $t('clamav_condition'), $t('clamav_sent'), $server, ['url' => route('admin.security.test-clamav'), 'id' => 'clamav']);

        $mailer = (string) config('mail.default');
        $smtp = (array) config('mail.mailers.smtp');
        $rows[] = $this->row('SMTP', $mailer === 'smtp', [($smtp['host'] ?? '?').':'.($smtp['port'] ?? '?')],
            $t('smtp_condition'), $t('smtp_sent'), $server);

        $driver = $this->sms->driver();
        $smsHost = match ($driver) {
            'smsgatewayme' => $this->sms->smsGatewayMeOptions()['endpoint'],
            'smsmode' => $this->sms->smsModeOptions()['endpoint'],
            'clickatell' => $this->sms->clickatellOptions()['endpoint'],
            'smseagle' => $this->sms->smsEagleOptions()['host'],
            'http' => $this->sms->httpOptions()['url'],
            default => '',
        };
        $rows[] = $this->row('SMS · '.$driver, $smsHost !== '', [$smsHost !== '' ? self::host((string) $smsHost) : $t('none')],
            $t('sms_condition'), $t('sms_sent'), $server);

        try {
            $sources = $this->maps->sources();
        } catch (Throwable) {
            $sources = collect();
        }
        foreach ($sources as $s) {
            $rows[] = $this->row($t('map_source', ['name' => $s->name]), true, [self::host($s->url)],
                $t('map_condition'), $t('map_sent'), $s->cache ? $server : $t('from_browser'));
        }

        $lookup = (string) config('maps.lookup_url');
        $rows[] = $this->row($t('lookup'), $lookup !== '', [$lookup !== '' ? self::host($lookup) : $t('none')],
            $t('lookup_condition'), $t('lookup_sent'), $server);

        $rows[] = $this->row($t('geocoding'), true, ['nominatim.openstreetmap.org:443'],
            $t('geocoding_condition'), $t('geocoding_sent'), $server);

        $rows[] = $this->row($t('postal_codes'), true, ['download.geonames.org:443'],
            $t('postal_codes_condition'), $t('postal_codes_sent'), $server);

        $rows[] = $this->row($t('telemetry'), $this->general->telemetryEnabled(), [self::host((string) config('brigade.telemetry_url'))],
            $t('telemetry_condition'), $t('telemetry_sent'), $server);

        try {
            $registries = PluginRegistry::query()->where('enabled', true)->orderBy('id')->get();
        } catch (Throwable) {
            $registries = collect();
        }
        foreach ($registries as $r) {
            $rows[] = $this->row($t('plugins', ['name' => $r->name]), true, [self::host($r->url)],
                $t('plugins_condition'), $t('plugins_sent'), $server);
        }

        $webhook = (string) config('release.webhook', '');
        if ($webhook !== '') {
            $rows[] = $this->row($t('release_webhook'), true, [self::host($webhook)],
                $t('release_webhook_condition'), $t('release_webhook_sent'), $server);
        }

        return $rows;
    }

    /** host:port of a URL (443/80 from the scheme when not given); the value itself when it is not a URL. */
    public static function host(string $url): string
    {
        $p = parse_url($url);
        if (! is_array($p) || empty($p['host'])) {
            return $url;
        }
        $port = $p['port'] ?? (($p['scheme'] ?? 'https') === 'http' ? 80 : 443);

        return $p['host'].':'.$port;
    }

    /**
     * @param  list<string>  $destinations
     * @param  array{url: string, id: string}|null  $test
     * @return array{service: string, active: bool, destinations: list<string>, condition: string, sent: string, from: string, test: ?array{url: string, id: string}}
     */
    private function row(string $service, bool $active, array $destinations, string $condition, string $sent, string $from, ?array $test = null): array
    {
        return compact('service', 'active', 'destinations', 'condition', 'sent', 'from', 'test');
    }
}
