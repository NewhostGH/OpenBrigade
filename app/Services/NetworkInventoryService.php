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
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Every outbound connection the application can open (Administration ▸ Sécurité ▸ Réseau), so the
 * network team can write the firewall rules. One row per flow, built from the live settings.
 */
class NetworkInventoryService
{
    /**
     * What the « Tester » button of each generic flow reaches, by flow id: a URL (an HTTP GET,
     * any answer proves the way out) or « tcp://host:port » (a connection only: a GET on an SMS
     * gateway or a webhook could send something).
     *
     * @var array<string, string>
     */
    private array $targets = [];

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
            $t('smtp_condition'), $t('smtp_sent'), $server,
            $this->probe('smtp', empty($smtp['host']) ? '' : 'smtp://'.$smtp['host'].':'.($smtp['port'] ?? 25)));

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
            $t('sms_condition'), $t('sms_sent'), $server,
            $this->probe('sms', $smsHost !== '' ? 'tcp://'.self::host(str_contains((string) $smsHost, '://') ? (string) $smsHost : 'https://'.$smsHost) : ''));

        try {
            $sources = $this->maps->sources();
        } catch (Throwable) {
            $sources = collect();
        }
        foreach ($sources as $i => $s) {
            // A tile of the whole world: zoom 0, column 0, row 0, first sub-domain.
            $tile = strtr((string) $s->url, ['{z}' => '0', '{x}' => '0', '{y}' => '0', '{-y}' => '0', '{s}' => 'a', '{r}' => '']);
            $rows[] = $this->row($t('map_source', ['name' => $s->name]), true, [self::host($s->url)],
                $t('map_condition'), $t('map_sent'), $s->cache ? $server : $t('from_browser'), $this->probe('map-'.$i, $tile));
        }

        $lookup = (string) config('maps.lookup_url');
        $rows[] = $this->row($t('lookup'), $lookup !== '', [$lookup !== '' ? self::host($lookup) : $t('none')],
            $t('lookup_condition'), $t('lookup_sent'), $server, $this->probe('lookup', $lookup));

        $rows[] = $this->row($t('geocoding'), true, ['nominatim.openstreetmap.org:443'],
            $t('geocoding_condition'), $t('geocoding_sent'), $server, $this->probe('geocoding', 'https://nominatim.openstreetmap.org/status'));

        $rows[] = $this->row($t('postal_codes'), true, ['download.geonames.org:443'],
            $t('postal_codes_condition'), $t('postal_codes_sent'), $server, $this->probe('postal-codes', 'https://download.geonames.org/export/zip/'));

        $telemetry = (string) config('brigade.telemetry_url');
        $rows[] = $this->row($t('telemetry'), $this->general->telemetryEnabled(), [self::host($telemetry)],
            $t('telemetry_condition'), $t('telemetry_sent'), $server, $this->probe('telemetry', $telemetry !== '' ? 'tcp://'.self::host($telemetry) : ''));

        try {
            $registries = PluginRegistry::query()->where('enabled', true)->orderBy('id')->get();
        } catch (Throwable) {
            $registries = collect();
        }
        foreach ($registries as $r) {
            $rows[] = $this->row($t('plugins', ['name' => $r->name]), true, [self::host($r->url)],
                $t('plugins_condition'), $t('plugins_sent'), $server, $this->probe('plugins-'.$r->id, (string) $r->url));
        }

        $offsite = (string) config('backup.offsite_disk');
        $disk = $offsite !== '' ? (array) config('filesystems.disks.'.$offsite, []) : [];
        $backupHost = match ($disk['driver'] ?? '') {
            's3' => ! empty($disk['endpoint']) ? self::host((string) $disk['endpoint'])
                : ($disk['bucket'] ?? '?').'.s3.'.($disk['region'] ?? 'us-east-1').'.amazonaws.com:443',
            'sftp' => ($disk['host'] ?? '?').':'.($disk['port'] ?? 22),
            'ftp' => ($disk['host'] ?? '?').':'.($disk['port'] ?? 21),
            default => '',
        };
        $rows[] = $this->row($t('backup_offsite'), $backupHost !== '', [$backupHost !== '' ? $backupHost : $t('none')],
            $t('backup_offsite_condition'), $t('backup_offsite_sent'), $server, $this->probe('backup-offsite', $backupHost !== '' ? 'tcp://'.$backupHost : ''));

        try {
            $dsn = app(LoggingSettingService::class)->string('obs_sentry_dsn');
        } catch (Throwable) {
            $dsn = '';
        }
        $rows[] = $this->row($t('error_tracking'), $dsn !== '', [$dsn !== '' ? self::host($dsn) : $t('none')],
            $t('error_tracking_condition'), $t('error_tracking_sent'), $server, $this->probe('error-tracking', $dsn !== '' ? 'tcp://'.self::host($dsn) : ''));

        $webhook = (string) config('release.webhook', '');
        if ($webhook !== '') {
            $rows[] = $this->row($t('release_webhook'), true, [self::host($webhook)],
                $t('release_webhook_condition'), $t('release_webhook_sent'), $server, $this->probe('release-webhook', 'tcp://'.self::host($webhook)));
        }

        return $rows;
    }

    /**
     * Try the way out of one flow from this server: an HTTP GET (any answer, even an error
     * status, proves the destination is reachable), a TCP connection, or the SMTP banner.
     *
     * @return array{ok: bool, message: string}|null null: no such flow, or nothing to test
     */
    public function test(string $id): ?array
    {
        $this->flows();
        $target = $this->targets[$id] ?? null;
        if ($target === null) {
            return null;
        }
        $t = fn (string $k, array $r = []) => __('admin.security.net.'.$k, $r);

        if (preg_match('#^(tcp|smtp)://(.+):(\d+)$#', $target, $m) === 1) {
            $where = $m[2].':'.$m[3];
            $socket = $this->connect($m[2], (int) $m[3], $error);
            if ($socket === null) {
                return ['ok' => false, 'message' => $t('unreachable', ['target' => $where, 'error' => $error])];
            }
            $banner = $m[1] === 'smtp' ? trim((string) fgets($socket, 512)) : '';
            fclose($socket);
            if ($m[1] === 'smtp' && ! str_starts_with($banner, '220')) {
                return ['ok' => false, 'message' => $t('smtp_no_banner', ['target' => $where])];
            }

            return ['ok' => true, 'message' => $t('reachable', ['target' => $where])];
        }

        try {
            $status = Http::timeout(5)->withoutRedirecting()->get($target)->status();

            return ['ok' => true, 'message' => $t('reachable_http', ['target' => self::host($target), 'status' => $status])];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $t('unreachable', ['target' => self::host($target), 'error' => $e->getMessage()])];
        }
    }

    /**
     * Open a TCP connection; null with $error set when it fails. Overridable so tests open no socket.
     *
     * @return resource|null
     */
    protected function connect(string $host, int $port, ?string &$error = null)
    {
        $socket = @fsockopen($host, $port, $code, $message, 5);
        if ($socket === false) {
            $error = $message !== '' ? $message : 'error '.$code;

            return null;
        }
        stream_set_timeout($socket, 5);

        return $socket;
    }

    /** @return array{url: string, id: string}|null */
    private function probe(string $id, string $target): ?array
    {
        if ($target === '') {
            return null;
        }
        $this->targets[$id] = $target;

        return ['url' => route('admin.network.test', $id), 'id' => $id];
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
