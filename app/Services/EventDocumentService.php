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

use App\Models\Section;
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use stdClass;

/**
 * Documents printed from an activity (#127, legacy pdf_document.php): each
 * kind is one method returning page descriptions for ob-pdf-attestation.js
 * (section letterhead; title, info lines, paragraphs, ruled table, signatory).
 *
 * Adding a document: a KINDS entry, a method named after it taking
 * (object $event, ?int $personId) and returning the pages, labels in
 * lang/fr/event_documents.php, a Pest case. Nothing else changes: the route,
 * the access rule and the activity's « Documents » menu follow KINDS.
 */
class EventDocumentService
{
    /**
     * kind => [method, who: 'manager' (activity responsable or permission 15)
     * or 'member' (also the participant, for their own page), only: activity
     * types it is offered for (null = all), icon].
     *
     * @var array<string, array{method: string, who: string, only: list<string>|null, icon: string}>
     */
    public const KINDS = [
        'attendance' => ['method' => 'attendance', 'who' => 'manager', 'only' => null, 'icon' => 'fa-signature'],
        'callup' => ['method' => 'callUp', 'who' => 'member', 'only' => null, 'icon' => 'fa-envelope-open-text'],
        'trainees' => ['method' => 'trainees', 'who' => 'manager', 'only' => ['FOR'], 'icon' => 'fa-user-graduate'],
        'callup-group' => ['method' => 'callUpGroup', 'who' => 'manager', 'only' => null, 'icon' => 'fa-users'],
        'mission-order' => ['method' => 'missionOrder', 'who' => 'member', 'only' => null, 'icon' => 'fa-file-signature'],
        'minutes' => ['method' => 'minutes', 'who' => 'manager', 'only' => ['FOR'], 'icon' => 'fa-clipboard-check'],
        'evaluation' => ['method' => 'evaluation', 'who' => 'manager', 'only' => ['FOR'], 'icon' => 'fa-star-half-stroke'],
        'consumables' => ['method' => 'consumables', 'who' => 'manager', 'only' => null, 'icon' => 'fa-box-open'],
        'request' => ['method' => 'request', 'who' => 'manager', 'only' => null, 'icon' => 'fa-truck-medical'],
    ];

    /** Blank lines kept on a sheet people sign by hand. */
    private const MIN_ROWS = 12;

    public function __construct(private readonly AttestationService $attestations, private readonly EventConsumableService $consumables) {}

    /** Kinds offered for this activity. @return list<string> */
    public function kinds(object $event): array
    {
        $kinds = [];
        foreach (self::KINDS as $kind => $definition) {
            /** @var list<string>|null $only */
            $only = $definition['only'];
            if ($only === null || in_array($event->TE_CODE, $only, true)) {
                $kinds[] = $kind;
            }
        }

        return $kinds;
    }

    /**
     * The document as data for ob-pdf-attestation.js.
     *
     * @return array<string, mixed>
     */
    public function document(string $kind, object $event, ?int $personId = null): array
    {
        if (! in_array($kind, $this->kinds($event), true)) {
            throw new InvalidArgumentException("Unknown activity document: {$kind}");
        }
        $pages = $this->{self::KINDS[$kind]['method']}($event, $personId);

        return $this->attestations->document(
            Section::find((int) $event->S_ID), $pages,
            __('event_documents.'.$kind.'.file').'-'.$event->E_CODE.($personId !== null ? '-'.$personId : '').'.pdf',
        );
    }

    // ── Documents ────────────────────────────────────────────────────────────

    /**
     * Attendance sheet (legacy mode 1): the people signed up (trainees only on
     * a training), one signature column per shift (one column past six).
     *
     * @return list<array<string, mixed>>
     */
    protected function attendance(object $event, ?int $personId): array
    {
        $shifts = $this->shifts($event);
        $people = $this->participants($event, trainers: $event->TE_CODE === 'FOR' ? false : null);
        $columns = $shifts->count() > 1 && $shifts->count() <= 6
            ? $shifts->map(fn ($h) => Carbon::parse($h->EH_DATE_DEBUT)->format('d/m'))->all()
            : [__('event_documents.attendance.signature')];

        $rows = $people->map(fn ($p) => [
            $this->name($p),
            $p->P_BIRTHDATE ? Carbon::parse($p->P_BIRTHDATE)->format('d/m/Y') : '',
            ...array_fill(0, count($columns), ''),
        ])->all();
        while (count($rows) < self::MIN_ROWS) {
            $rows[] = array_fill(0, 2 + count($columns), '');
        }

        return [[
            'title' => __('event_documents.attendance.title'),
            'subtitle' => $this->heading($event),
            'info' => $this->info($event, $shifts),
            'table' => [
                'headers' => [__('event_documents.col_name'), __('event_documents.col_born'), ...$columns],
                'widths' => [5, 2.2, ...array_fill(0, count($columns), max(1.5, 7 / count($columns)))],
                'rows' => $rows,
                'rowHeight' => 24,
            ],
            'reference' => $this->reference($event),
        ]];
    }

    /**
     * Individual call-up (legacy mode 18): one page per person signed up, or
     * only $personId.
     *
     * @return list<array<string, mixed>>
     */
    protected function callUp(object $event, ?int $personId): array
    {
        $shifts = $this->shifts($event);
        $signatory = $this->attestations->signatory((int) $event->S_ID);
        $chief = $event->E_CHEF ? DB::table('pompier')->where('P_ID', $event->E_CHEF)->first(['P_NOM', 'P_PRENOM', 'P_PHONE']) : null;
        $pages = [];

        foreach ($this->participants($event, only: $personId) as $p) {
            $paragraphs = [__('event_documents.callup.body', [
                'activity' => (string) $event->E_LIBELLE, 'dates' => $this->dates($event, $shifts),
                'place' => trim($event->E_LIEU.' '.($event->E_ADDRESS ?? '')),
            ])];
            if ($chief !== null) {
                $paragraphs[] = __('event_documents.callup.contact', ['name' => $this->name($chief, false), 'phone' => (string) ($chief->P_PHONE ?? '')]);
            }
            if (trim((string) ($event->E_COMMENT ?? '')) !== '') {
                $paragraphs[] = trim((string) $event->E_COMMENT);
            }
            $paragraphs[] = __('event_documents.callup.closing');

            $pages[] = [
                'title' => __('event_documents.callup.title'),
                'subtitle' => $this->heading($event),
                'person' => $this->name($p),
                'personDetail' => trim(implode(' ', array_filter([$p->P_ADDRESS ?? null, $p->P_ZIP_CODE ?? null, $p->P_CITY ?? null]))),
                'paragraphs' => $paragraphs,
                'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => now()->format('d/m/Y')]),
                'signatory' => $signatory['lines'],
                'reference' => $this->reference($event),
            ];
        }

        return $pages;
    }

    /**
     * Group call-up (legacy mode 15): one page naming everyone convened, with
     * their phone and their function in the activity.
     *
     * @return list<array<string, mixed>>
     */
    protected function callUpGroup(object $event, ?int $personId): array
    {
        $shifts = $this->shifts($event);
        $signatory = $this->attestations->signatory((int) $event->S_ID);
        $functions = DB::table('evenement_participation as ep')
            ->join('type_participation as tp', 'tp.TP_ID', '=', 'ep.TP_ID')
            ->where('ep.E_CODE', $event->E_CODE)
            ->orderBy('ep.TP_ID')
            ->pluck('tp.TP_LIBELLE', 'ep.P_ID');

        return [[
            'title' => __('event_documents.callup-group.title'),
            'subtitle' => $this->heading($event),
            'info' => $this->info($event, $shifts),
            'paragraphs' => [__('event_documents.callup-group.body')],
            'table' => [
                'headers' => [__('event_documents.col_name'), __('event_documents.callup-group.phone'), __('event_documents.callup-group.function')],
                'widths' => [5, 3, 4],
                'rows' => $this->participants($event)->map(fn ($p) => [
                    $this->name($p),
                    (string) ($p->P_PHONE ?? ''),
                    (string) ($functions[$p->P_ID] ?? ''),
                ])->all(),
            ],
            'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => now()->format('d/m/Y')]),
            'signatory' => $signatory['lines'],
            'reference' => $this->reference($event),
        ]];
    }

    /**
     * Trainee list (legacy mode 10): who is on the training, born when and
     * where, from which section. No blank lines: it is a list, not a sheet.
     *
     * @return list<array<string, mixed>>
     */
    protected function trainees(object $event, ?int $personId): array
    {
        $shifts = $this->shifts($event);
        $people = $this->participants($event, trainers: false);
        $sections = DB::table('section')->whereIn('S_ID', $people->pluck('P_SECTION')->unique())->pluck('S_CODE', 'S_ID');

        return [[
            'title' => __('event_documents.trainees.title'),
            'subtitle' => $this->heading($event),
            'info' => $this->info($event, $shifts),
            'table' => [
                'headers' => [__('event_documents.col_name'), __('event_documents.col_born'), __('event_documents.trainees.birthplace'), __('event_documents.trainees.section')],
                'widths' => [4.5, 2.2, 3.5, 2.5],
                'rows' => $people->map(fn ($p) => [
                    $this->name($p),
                    $p->P_BIRTHDATE ? Carbon::parse($p->P_BIRTHDATE)->format('d/m/Y') : '',
                    (string) ($p->P_BIRTHPLACE ?? ''),
                    (string) ($sections[$p->P_SECTION] ?? ''),
                ])->all(),
            ],
            'reference' => $this->reference($event),
        ]];
    }

    /**
     * Mission order (legacy mode 4): one page per person signed up, or only
     * $personId, the section's signatory giving the order.
     *
     * @return list<array<string, mixed>>
     */
    protected function missionOrder(object $event, ?int $personId): array
    {
        $shifts = $this->shifts($event);
        $signatory = $this->attestations->signatory((int) $event->S_ID);
        $pages = [];

        foreach ($this->participants($event, only: $personId) as $p) {
            $pages[] = [
                'title' => __('event_documents.mission-order.title'),
                'subtitle' => $this->heading($event),
                'intro' => __('event_documents.mission-order.intro', ['signatory' => $signatory['intro']]),
                'person' => $this->name($p),
                'paragraphs' => [__('event_documents.mission-order.body', [
                    'activity' => (string) $event->E_LIBELLE, 'dates' => $this->dates($event, $shifts),
                    'place' => trim($event->E_LIEU.' '.($event->E_ADDRESS ?? '')),
                ])],
                'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => now()->format('d/m/Y')]),
                'signatory' => $signatory['lines'],
                'reference' => $this->reference($event),
            ];
        }

        return $pages;
    }

    /**
     * Training minutes (legacy mode 5): each trainee's result and diploma
     * number, the counts, signed by the section's signatory.
     *
     * @return list<array<string, mixed>>
     */
    protected function minutes(object $event, ?int $personId): array
    {
        $shifts = $this->shifts($event);
        $signatory = $this->attestations->signatory((int) $event->S_ID);
        $people = $this->participants($event, trainers: false);
        $results = DB::table('personnel_formation')->where('E_CODE', $event->E_CODE)->get(['P_ID', 'PF_ADMIS', 'PF_DIPLOME'])->keyBy('P_ID');
        $admitted = 0;
        $failed = 0;

        $rows = $people->map(function ($p) use ($results, &$admitted, &$failed): array {
            $result = $results->get($p->P_ID);
            if ($result === null) {
                $label = '—';
            } elseif ((int) $result->PF_ADMIS === 1) {
                $label = __('event_documents.minutes.admitted');
                $admitted++;
            } else {
                $label = __('event_documents.minutes.failed');
                $failed++;
            }

            return [
                $this->name($p),
                $p->P_BIRTHDATE ? Carbon::parse($p->P_BIRTHDATE)->format('d/m/Y') : '',
                $label,
                (string) ($result->PF_DIPLOME ?? ''),
            ];
        })->all();

        return [[
            'title' => __('event_documents.minutes.title'),
            'subtitle' => $this->heading($event),
            'info' => $this->info($event, $shifts),
            'table' => [
                'headers' => [__('event_documents.col_name'), __('event_documents.col_born'), __('event_documents.minutes.result'), __('event_documents.minutes.diploma')],
                'widths' => [4.5, 2.2, 2.5, 3.5],
                'rows' => $rows,
            ],
            'paragraphs' => [__('event_documents.minutes.counts', ['trainees' => count($rows), 'admitted' => $admitted, 'failed' => $failed])],
            'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => now()->format('d/m/Y')]),
            'signatory' => $signatory['lines'],
            'reference' => $this->reference($event),
        ]];
    }

    /**
     * Training evaluation form (legacy mode 3): a blank sheet each trainee
     * ticks by hand, one row per criterion and four levels of satisfaction.
     *
     * @return list<array<string, mixed>>
     */
    protected function evaluation(object $event, ?int $personId): array
    {
        $levels = __('event_documents.evaluation.levels');
        $criteria = __('event_documents.evaluation.criteria');

        return [[
            'title' => __('event_documents.evaluation.title'),
            'subtitle' => $this->heading($event),
            'info' => $this->info($event, $this->shifts($event)),
            'table' => [
                'headers' => [__('event_documents.evaluation.criterion'), ...$levels],
                'widths' => [5, 2, 2, 2, 2],
                'rows' => array_map(fn (string $criterion): array => [$criterion, ...array_fill(0, count($levels), '')], $criteria),
                'rowHeight' => 22,
            ],
            'paragraphs' => [__('event_documents.evaluation.strengths'), __('event_documents.evaluation.improvements')],
            'reference' => $this->reference($event),
        ]];
    }

    /**
     * Consumables used (legacy mode 27): the activity's consumable lines (and
     * its reinforcements') with a total.
     *
     * @return list<array<string, mixed>>
     */
    protected function consumables(object $event, ?int $personId): array
    {
        $lines = $this->consumables->lines($event instanceof stdClass ? $event : (object) (array) $event);
        $rows = $lines->map(fn ($l): array => [
            $l->EC_DATE_CONSO ? Carbon::parse($l->EC_DATE_CONSO)->format('d/m/Y') : '',
            trim(ucfirst((string) $l->TC_DESCRIPTION).' '.($l->C_DESCRIPTION ?? '')),
            (string) (int) $l->EC_NOMBRE,
        ])->all();
        $rows[] = [__('event_documents.consumables.total'), '', (string) $lines->sum(fn ($l) => (int) $l->EC_NOMBRE)];

        return [[
            'title' => __('event_documents.consumables.title'),
            'subtitle' => $this->heading($event),
            'info' => $this->info($event, $this->shifts($event)),
            'paragraphs' => [__('event_documents.consumables.body')],
            'table' => [
                'headers' => [__('event_documents.consumables.date'), __('event_documents.consumables.item'), __('event_documents.consumables.quantity')],
                'widths' => [2.5, 8, 2],
                'rows' => $rows,
            ],
            'reference' => $this->reference($event),
        ]];
    }

    /**
     * Request for people and vehicles (legacy mode 25): what the activity
     * asks for (people per competence, vehicles per type), then the comment.
     *
     * @return list<array<string, mixed>>
     */
    protected function request(object $event, ?int $personId): array
    {
        $signatory = $this->attestations->signatory((int) $event->S_ID);
        $rows = [];

        foreach (DB::table('evenement_competences as ec')->leftJoin('poste as p', 'p.PS_ID', '=', 'ec.PS_ID')
            ->where('ec.E_CODE', $event->E_CODE)->where('ec.EH_ID', 1)->orderBy('ec.PS_ID')->get(['ec.PS_ID', 'ec.NB', 'p.TYPE']) as $line) {
            $rows[] = [(int) $line->PS_ID === 0 ? __('event_documents.request.people') : (string) $line->TYPE, (string) (int) $line->NB];
        }
        foreach (DB::table('evenement_vehicule as ev')->join('vehicule as v', 'v.V_ID', '=', 'ev.V_ID')
            ->where('ev.E_CODE', $event->E_CODE)->groupBy('v.TV_CODE')->orderBy('v.TV_CODE')
            ->selectRaw('v.TV_CODE, COUNT(DISTINCT v.V_ID) as nb')->get() as $line) {
            $rows[] = [__('event_documents.request.vehicle', ['type' => (string) $line->TV_CODE]), (string) (int) $line->nb];
        }

        $paragraphs = [__('event_documents.request.body')];
        if (trim((string) ($event->E_COMMENT ?? '')) !== '') {
            $paragraphs[] = trim((string) $event->E_COMMENT);
        }

        return [[
            'title' => __('event_documents.request.title'),
            'subtitle' => $this->heading($event),
            'info' => $this->info($event, $this->shifts($event)),
            'paragraphs' => $paragraphs,
            'table' => [
                'headers' => [__('event_documents.request.means'), __('event_documents.request.number')],
                'widths' => [9, 3],
                'rows' => $rows,
            ],
            'placeDate' => __('attestation.done_at', ['city' => $signatory['city'], 'date' => now()->format('d/m/Y')]),
            'signatory' => $signatory['lines'],
            'reference' => $this->reference($event),
        ]];
    }

    // ── Building blocks (shared by every document) ───────────────────────────

    /** Shifts of the activity, in order. @return Collection<int, stdClass> */
    protected function shifts(object $event): Collection
    {
        return DB::table('evenement_horaire')->where('E_CODE', $event->E_CODE)->orderBy('EH_DATE_DEBUT')->orderBy('EH_ID')->get();
    }

    /**
     * People signed up to the activity or its reinforcements, once each, by
     * name. $trainers: true = only trainers, false = no trainer, null = all.
     *
     * @return Collection<int, stdClass>
     */
    protected function participants(object $event, ?bool $trainers = null, ?int $only = null): Collection
    {
        return DB::table('evenement_participation as ep')
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->leftJoin('type_participation as tp', 'tp.TP_ID', '=', 'ep.TP_ID')
            ->where(fn ($q) => $q->where('e.E_CODE', $event->E_CODE)->orWhere('e.E_PARENT', $event->E_CODE))
            ->when($trainers === true, fn ($q) => $q->where('tp.INSTRUCTOR', 1))
            ->when($trainers === false, fn ($q) => $q->where(fn ($q) => $q->whereNull('tp.INSTRUCTOR')->orWhere('tp.INSTRUCTOR', 0)))
            ->when($only !== null, fn ($q) => $q->where('p.P_ID', $only))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->distinct()
            ->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_BIRTHDATE', 'p.P_BIRTHPLACE', 'p.P_PHONE', 'p.P_SECTION', 'p.P_ADDRESS', 'p.P_ZIP_CODE', 'p.P_CITY']);
    }

    /** « Type : libellé » under the title. */
    protected function heading(object $event): string
    {
        $type = (string) DB::table('type_evenement')->where('TE_CODE', $event->TE_CODE)->value('TE_LIBELLE');

        return trim($type.' : '.$event->E_LIBELLE, ' :');
    }

    /**
     * Facts printed under the title: dates, place, responsable, trainers.
     *
     * @param  Collection<int, stdClass>  $shifts
     * @return list<array{0: string, 1: string}>
     */
    protected function info(object $event, Collection $shifts): array
    {
        $chief = $event->E_CHEF ? DB::table('pompier')->where('P_ID', $event->E_CHEF)->first(['P_NOM', 'P_PRENOM']) : null;
        $trainers = $event->TE_CODE === 'FOR' ? $this->participants($event, trainers: true)->map(fn ($p) => $this->name($p, false))->implode(', ') : '';

        return array_values(array_filter([
            [__('event_documents.info_dates'), $this->dates($event, $shifts)],
            [__('event_documents.info_place'), trim($event->E_LIEU.' '.($event->E_ADDRESS ?? ''))],
            [__('event_documents.info_chief'), $chief !== null ? $this->name($chief, false) : ''],
            [__('event_documents.info_trainers'), $trainers],
        ], fn (array $line) => $line[1] !== ''));
    }

    /** @param  Collection<int, stdClass>  $shifts */
    protected function dates(object $event, Collection $shifts): string
    {
        if (trim((string) ($event->E_CUSTOM_HORAIRE ?? '')) !== '') {
            return (string) $event->E_CUSTOM_HORAIRE;
        }

        return $shifts->map(function ($h): string {
            $from = Carbon::parse($h->EH_DATE_DEBUT);
            $to = Carbon::parse($h->EH_DATE_FIN ?: $h->EH_DATE_DEBUT);
            $hours = ! empty($h->EH_DEBUT) ? ' '.Typography::range(substr((string) $h->EH_DEBUT, 0, 5), substr((string) ($h->EH_FIN ?? ''), 0, 5)) : '';

            return ($from->isSameDay($to) ? $from->format('d/m/Y') : $from->format('d/m/Y').' au '.$to->format('d/m/Y')).$hours;
        })->implode(', ');
    }

    /** « NOM Prénom » for lists, « Prénom NOM » in sentences. */
    protected function name(object $p, bool $surnameFirst = true): string
    {
        $surname = mb_strtoupper((string) $p->P_NOM);

        return trim($surnameFirst ? $surname.' '.$p->P_PRENOM : $p->P_PRENOM.' '.$surname);
    }

    protected function reference(object $event): string
    {
        return __('event_documents.reference', ['code' => $event->E_CODE, 'date' => now()->format('d/m/Y')]);
    }
}
