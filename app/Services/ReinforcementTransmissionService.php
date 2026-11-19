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

use App\Models\User;
use App\Support\Notifications\NotificationContext;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Transmits an event's reinforcement request ("demande de renfort") to other
 * sections by email, and keeps a log of what was sent.
 *
 * Each target section raises the "renfort.demande" notification
 * ({@see NotificationEngine}): by default the holders of permission 15 in the
 * section and its organigramme role holders (ob_user_assignment). Wording and
 * recipients are editable in Administration ▸ Notifications.
 */
class ReinforcementTransmissionService
{
    /** Delivery channel recorded on each transmission (sms / in_app may follow). */
    public const CHANNEL_EMAIL = 'email';

    /** Notification event raised for each target section. */
    public const EVENT = 'renfort.demande';

    public function __construct(private readonly NotificationEngine $engine) {}

    /**
     * Sections a request can be sent to: every active section except the
     * event's own.
     *
     * @return Collection<int, stdClass>
     */
    public function targetSections(int $eventSectionId): Collection
    {
        return DB::table('section')
            ->where('S_INACTIVE', 0)
            ->where('S_ID', '<>', $eventSectionId)
            ->where('S_ID', '>=', 0)
            ->orderBy('S_CODE')
            ->get(['S_ID', 'S_CODE', 'S_DESCRIPTION']);
    }

    /**
     * People in a section who would receive the request, as configured on the
     * "Demande de renfort" notification (by default holders of permission 15
     * in the section, plus its organigramme role holders).
     *
     * @return Collection<int, stdClass> P_ID, P_NOM, P_PRENOM, P_EMAIL
     */
    public function recipients(int $sectionId): Collection
    {
        $context = $this->forSection(new NotificationContext, $sectionId);
        $out = collect();
        foreach (DB::table('ob_notification')->where('event_key', self::EVENT)->where('is_active', true)->pluck('id') as $id) {
            foreach ($this->engine->recipients((int) $id, $context) as $r) {
                $out->put(strtolower($r['email']), (object) [
                    'P_ID' => $r['person_id'], 'P_NOM' => $r['last_name'] !== '' ? $r['last_name'] : $r['email'],
                    'P_PRENOM' => $r['first_name'], 'P_EMAIL' => $r['email'],
                ]);
            }
        }

        return $out->sortBy('P_NOM')->values();
    }

    /**
     * Send the request to each section and log it.
     *
     * @param  array<int, int>  $sectionIds
     * @return array<int, int> section id => number of emails queued
     */
    public function transmit(object $event, array $sectionIds, ?string $note, User $sender): array
    {
        $allowed = $this->targetSections((int) $event->S_ID)->pluck('S_ID')->map(fn ($id) => (int) $id)->all();

        $sent = [];
        foreach (array_unique(array_map('intval', $sectionIds)) as $sid) {
            if (! in_array($sid, $allowed, true)) {
                continue;
            }

            $context = $this->forSection($this->context($event, $note, $sender), $sid);
            $count = $this->engine->raise(self::EVENT, $context);

            DB::table('ob_renfort_transmission')->insert([
                'event_code' => (int) $event->E_CODE,
                'section_id' => $sid,
                'sent_by' => (int) $sender->P_ID,
                'channel' => self::CHANNEL_EMAIL,
                'recipients' => $count,
                'message' => $note !== null && $note !== '' ? $note : null,
                'sent_at' => now(),
            ]);

            $sent[$sid] = $count;
        }

        return $sent;
    }

    /** Target section scope and its declared responsables (organigramme roles). */
    private function forSection(NotificationContext $context, int $sectionId): NotificationContext
    {
        return $context->scope('section_cible', [$sectionId])
            ->role('responsables_section_cible', DB::table('ob_user_assignment as ua')
                ->join('ob_group as g', 'g.id', '=', 'ua.group_id')
                ->where('ua.section_id', $sectionId)->where('g.kind', 'role')
                ->pluck('ua.person_id'));
    }

    /**
     * Previous transmissions of an event, newest first.
     *
     * @return Collection<int, stdClass>
     */
    public function history(int $eventCode): Collection
    {
        return DB::table('ob_renfort_transmission as t')
            ->leftJoin('section as s', 't.section_id', '=', 's.S_ID')
            ->leftJoin('pompier as p', 't.sent_by', '=', 'p.P_ID')
            ->where('t.event_code', $eventCode)
            ->orderByDesc('t.sent_at')
            ->get(['t.sent_at', 't.channel', 't.recipients', 't.message', 's.S_CODE', 'p.P_NOM', 'p.P_PRENOM']);
    }

    /** Template data describing the request. */
    private function context(object $event, ?string $note, User $sender): NotificationContext
    {
        $code = (int) $event->E_CODE;

        $first = DB::table('evenement_horaire')->where('E_CODE', $code)
            ->orderBy('EH_DATE_DEBUT')->orderBy('EH_DEBUT')
            ->first(['EH_DATE_DEBUT', 'EH_DEBUT']);
        $section = DB::table('section')->where('S_ID', $event->S_ID)->value('S_CODE');

        $global = DB::table('demande_renfort_vehicule')
            ->where('E_CODE', $code)->where('TV_CODE', '0')
            ->first(['NB_VEHICULES', 'POINT_REGROUPEMENT', 'DEMANDE_SPECIFIQUE']);

        $vehicles = DB::table('demande_renfort_vehicule as d')
            ->leftJoin('type_vehicule as tv', 'd.TV_CODE', '=', 'tv.TV_CODE')
            ->where('d.E_CODE', $code)->where('d.TV_CODE', '<>', '0')
            ->get(['d.TV_CODE', 'd.NB_VEHICULES', 'tv.TV_LIBELLE']);

        $materials = DB::table('demande_renfort_materiel')
            ->where('E_CODE', $code)->pluck('TYPE_MATERIEL');

        return (new NotificationContext($sender, 'evenement', $code))
            ->tags([
                'activite.libelle' => (string) ($event->E_LIBELLE ?: $event->E_CODE),
                'activite.date' => $first !== null
                    ? Carbon::parse($first->EH_DATE_DEBUT)->format('d/m/Y').($first->EH_DEBUT ? ' '.substr((string) $first->EH_DEBUT, 0, 5) : '')
                    : '',
                'activite.lieu' => (string) ($event->E_LIEU ?? ''),
                'activite.lien' => route('event.show', $code),
                'renfort.demandeur' => mb_strtoupper((string) $sender->P_NOM).' '.$sender->P_PRENOM,
                'renfort.demandeur_section' => (string) ($section ?? ''),
                'renfort.nb_vehicules' => $global && (int) $global->NB_VEHICULES > 0 ? (string) (int) $global->NB_VEHICULES : '',
                'renfort.materiel' => $materials->implode(', '),
                'renfort.point' => (string) ($global->POINT_REGROUPEMENT ?? ''),
                'renfort.demande_specifique' => (string) ($global->DEMANDE_SPECIFIQUE ?? ''),
                'renfort.message' => (string) ($note ?? ''),
            ])
            ->list('vehicules_demandes', $vehicles->map(fn ($v) => [
                'vehicule.nombre' => (string) (int) $v->NB_VEHICULES,
                'vehicule.type' => $v->TV_CODE.($v->TV_LIBELLE ? ' ('.$v->TV_LIBELLE.')' : ''),
            ])->all());
    }
}
