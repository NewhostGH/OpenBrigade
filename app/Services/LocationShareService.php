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

use App\Mail\LocateMessage;
use App\Support\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Locate a member on request through OwnTracks (#122, docs/admin/geolocation.md).
 *
 * A manager (permission 41) asks for a window; the member gets the install message, accepts or
 * refuses on the consent page, then gets the setup message (OwnTracks link, QR code, values). The
 * app posts its positions to /api/owntracks inside the window; outside it, or once the consent is
 * withdrawn, the answer is the stop order (quiet monitoring). Positions are kept 24 hours.
 */
class LocationShareService
{
    public const KEEP_HOURS = 24;

    /** OwnTracks monitoring mode « quiet »: the app stops reporting. */
    private const QUIET = -1;

    public function __construct(private readonly NotificationService $notify) {}

    /**
     * Record the request and send the first message (install + consent link).
     *
     * @return array{id: int, sent: bool}
     */
    public function ask(int $personId, int $askedBy, Carbon $start, Carbon $end, string $channel, ?string $reason): array
    {
        $token = Str::random(40);
        $id = (int) DB::table('ob_location_request')->insertGetId([
            'person_id' => $personId, 'asked_by' => $askedBy, 'reason' => $reason,
            'starts_at' => $start, 'ends_at' => $end, 'channel' => $channel,
            'token_hash' => hash('sha256', $token), 'state' => 'asked',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Audit::activity('location.requested', ['request' => $id, 'person' => $personId, 'channel' => $channel]);

        $asker = DB::table('pompier')->where('P_ID', $askedBy)->first(['P_PRENOM', 'P_NOM']);
        $values = [
            'asker' => trim(($asker->P_PRENOM ?? '').' '.mb_strtoupper((string) ($asker->P_NOM ?? ''))),
            'from' => $start->format('d/m/Y H:i'), 'to' => $end->format('d/m/Y H:i'),
            'reason' => $reason ?: '-', 'ios' => config('locate.app_ios'), 'android' => config('locate.app_android'),
            'link' => route('locate.show', $token),
        ];
        $sent = $this->send($personId, $channel, __('locate.msg_install_subject'), __('locate.msg_install', $values),
            __('locate.msg_install_email', $values), [
                [__('locate.link_ios'), (string) config('locate.app_ios')],
                [__('locate.link_android'), (string) config('locate.app_android')],
                [__('locate.link_consent'), route('locate.show', $token)],
            ]);

        return ['id' => $id, 'sent' => $sent];
    }

    /** The request behind a consent link token, or null. */
    public function byToken(string $token): ?object
    {
        return DB::table('ob_location_request')->where('token_hash', hash('sha256', $token))->first();
    }

    /** The member accepts: a device secret is made and the setup message is sent. */
    public function accept(object $request, string $token): void
    {
        if ($request->state !== 'asked' || Carbon::parse($request->ends_at)->isPast()) {
            return;
        }
        DB::table('ob_location_request')->where('id', $request->id)->update([
            'state' => 'accepted', 'answered_at' => now(), 'updated_at' => now(),
            'device_secret' => Crypt::encryptString(Str::random(32)),
        ]);
        Audit::activity('location.accepted', ['request' => $request->id, 'person' => $request->person_id]);
        $this->send((int) $request->person_id, (string) $request->channel, __('locate.msg_setup_subject'),
            __('locate.msg_setup', ['link' => route('locate.show', $token)]), __('locate.msg_setup_email'),
            [[__('locate.link_setup'), route('locate.show', $token)]]);
    }

    public function refuse(object $request): void
    {
        if ($request->state !== 'asked') {
            return;
        }
        DB::table('ob_location_request')->where('id', $request->id)
            ->update(['state' => 'refused', 'answered_at' => now(), 'updated_at' => now()]);
        Audit::activity('location.refused', ['request' => $request->id, 'person' => $request->person_id]);
    }

    /** Consent withdrawn (consent page or Mon compte): the next report from the app gets the stop order. */
    public function withdraw(object $request): void
    {
        if (! in_array($request->state, ['asked', 'accepted'], true)) {
            return;
        }
        DB::table('ob_location_request')->where('id', $request->id)
            ->update(['state' => 'withdrawn', 'withdrawn_at' => now(), 'updated_at' => now()]);
        DB::table('gps')->where('P_ID', $request->person_id)->delete();
        Audit::activity('location.withdrawn', ['request' => $request->id, 'person' => $request->person_id]);
    }

    /** OwnTracks login of a request (username part of the basic auth). */
    public function deviceUser(object $request): string
    {
        return 'ob-'.$request->id;
    }

    public function devicePassword(object $request): ?string
    {
        return $request->device_secret ? Crypt::decryptString($request->device_secret) : null;
    }

    /**
     * The .otrc configuration of the app (HTTP mode, this site, this request's login). Remote
     * configuration and commands are on so that the site can send the stop order.
     *
     * @return array<string, mixed>
     */
    public function configuration(object $request): array
    {
        return [
            '_type' => 'configuration',
            'mode' => 3,
            'url' => route('owntracks'),
            'auth' => true,
            'username' => $this->deviceUser($request),
            'password' => $this->devicePassword($request),
            'deviceId' => 'openbrigade',
            'tid' => 'OB',
            'monitoring' => 1,
            'remoteConfiguration' => true,
            'cmd' => true,
        ];
    }

    /** The link that opens OwnTracks already set up (owntracks:///config?inline=<base64 .otrc>). */
    public function setupLink(object $request): string
    {
        return 'owntracks:///config?inline='.base64_encode((string) json_encode($this->configuration($request)));
    }

    /** The request a device login belongs to, when the password matches. */
    public function authenticate(?string $user, ?string $password): ?object
    {
        if ($user === null || $password === null || preg_match('/^ob-(\d+)$/', $user, $m) !== 1) {
            return null;
        }
        $request = DB::table('ob_location_request')->where('id', (int) $m[1])->first();
        $secret = $request !== null ? $this->devicePassword($request) : null;

        return $secret !== null && hash_equals($secret, $password) ? $request : null;
    }

    /**
     * A message from the app. Inside an accepted window a location is kept; once the window is
     * over or the consent is gone, the answer is the stop order.
     *
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>> the answer body (OwnTracks HTTP mode)
     */
    public function report(object $request, array $payload): array
    {
        $now = now();
        $open = $request->state === 'accepted' && $now->betweenIncluded(Carbon::parse($request->starts_at), Carbon::parse($request->ends_at));
        if (! $open) {
            if ($request->state === 'accepted' || $request->stop_sent_at === null) {
                DB::table('ob_location_request')->where('id', $request->id)->update(array_filter([
                    'state' => $request->state === 'accepted' && $now->greaterThan(Carbon::parse($request->ends_at)) ? 'expired' : null,
                    'stop_sent_at' => $request->stop_sent_at === null ? $now : null,
                    'updated_at' => $now,
                ]));
                Audit::activity('location.stop_sent', ['request' => $request->id, 'person' => $request->person_id]);
            }
            if ($request->state === 'accepted' && $now->lessThan(Carbon::parse($request->starts_at))) {
                return []; // accepted, window not started yet: keep the app as it is
            }

            return [$this->stopOrder()];
        }

        if (($payload['_type'] ?? null) === 'location' && is_numeric($payload['lat'] ?? null) && is_numeric($payload['lon'] ?? null)) {
            $at = isset($payload['tst']) && is_numeric($payload['tst']) ? Carbon::createFromTimestamp((int) $payload['tst']) : $now;
            DB::table('gps')->updateOrInsert(['P_ID' => $request->person_id], [
                'DATE_LOC' => $at->min($now), 'LAT' => (float) $payload['lat'], 'LNG' => (float) $payload['lon'], 'ADDRESS' => '',
            ]);
            DB::table('ob_location_request')->where('id', $request->id)->update(['last_position_at' => $now, 'updated_at' => $now]);
        }

        return [];
    }

    /** @return array<string, mixed> */
    public function stopOrder(): array
    {
        return ['_type' => 'cmd', 'action' => 'setConfiguration', 'configuration' => ['_type' => 'configuration', 'monitoring' => self::QUIET]];
    }

    /** Hourly: positions older than 24 hours go, finished windows expire. Returns [positions, requests]. */
    public function purge(): array
    {
        $positions = DB::table('gps')->where('DATE_LOC', '<', now()->subHours(self::KEEP_HOURS))->delete();
        $requests = DB::table('ob_location_request')->whereIn('state', ['asked', 'accepted'])->where('ends_at', '<', now())
            ->update(['state' => 'expired', 'updated_at' => now()]);

        return [$positions, $requests];
    }

    /** Requests of a member still open (asked or accepted, window not over). */
    public function openFor(int $personId): Collection
    {
        return DB::table('ob_location_request as r')
            ->leftJoin('pompier as a', 'a.P_ID', '=', 'r.asked_by')
            ->where('r.person_id', $personId)->whereIn('r.state', ['asked', 'accepted'])->where('r.ends_at', '>', now())
            ->orderBy('r.starts_at')
            ->get(['r.*', 'a.P_PRENOM as asker_first', 'a.P_NOM as asker_last']);
    }

    /**
     * SMS: $sms, links written out. E-mail: $email and each link with its QR code.
     *
     * @param  list<array{0: string, 1: string}>  $links  label, address
     */
    private function send(int $personId, string $channel, string $subject, string $sms, string $email, array $links): bool
    {
        $member = DB::table('pompier')->where('P_ID', $personId)->first(['P_EMAIL', 'P_PHONE']);
        if ($member === null) {
            return false;
        }
        if ($channel === 'sms') {
            return $member->P_PHONE ? $this->notify->sendSms((string) $member->P_PHONE, $sms)->success : false;
        }
        if (! $member->P_EMAIL || ! $this->notify->isMailAllowed()) {
            return false;
        }
        $qr = app(QrCodeService::class);
        try {
            Mail::to((string) $member->P_EMAIL)->send(new LocateMessage($subject, $email, array_map(
                fn (array $l) => ['label' => $l[0], 'url' => $l[1], 'qr' => base64_encode($qr->png($l[1]))], $links)));

            return true;
        } catch (\Throwable $e) {
            Log::warning('LocationShareService: e-mail failed', ['person' => $personId, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
