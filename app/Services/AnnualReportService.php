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

use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Bilan annuel: three worksheets of figures about one section and one year (effectifs and means,
 * activities, training). Each sheet is a list of blocks the view draws generically:
 *
 *  - ['kind' => 'heading', 'title', 'icon']
 *  - ['kind' => 'kpis', 'items' => [['label', 'value', 'sub']]]
 *  - ['kind' => 'chart', 'type' => bar|hbar|line|pie, 'title', 'labels', 'series' => [['name', 'data']], 'note']
 *  - ['kind' => 'table', 'title', 'head', 'rows', 'total' (optional row), 'num' (right-aligned column indexes)]
 */
class AnnualReportService
{
    /** @return list<string> */
    private function months(): array
    {
        return array_values((array) __('bilan.months'));
    }

    /** @return list<string> */
    private function weekdays(): array
    {
        return array_values((array) __('bilan.weekdays'));
    }

    /** @return list<array<string,mixed>> */
    public function effectifs(array $sections, int $year): array
    {
        $members = fn (string $alias = 'p') => DB::table("pompier as $alias")
            ->whereIn("$alias.P_SECTION", $sections)->where("$alias.P_OLD_MEMBER", 0)
            ->where("$alias.GP_ID", '<>', -1)->whereNull("$alias.P_FIN");

        $total = $members()->count();
        $women = $members()->where('p.P_SEXE', 'F')->count();
        $avgAge = $members()->whereNotNull('p.P_BIRTHDATE')->avg(DB::raw('TIMESTAMPDIFF(YEAR, p.P_BIRTHDATE, CURDATE())'));
        $avgSeniority = $members()->whereNotNull('p.P_DATE_ENGAGEMENT')->avg(DB::raw('TIMESTAMPDIFF(YEAR, p.P_DATE_ENGAGEMENT, CURDATE())'));
        $arrivals = DB::table('pompier')->whereIn('P_SECTION', $sections)->whereYear('P_DATE_ENGAGEMENT', $year)->count();
        $departures = DB::table('pompier')->whereIn('P_SECTION', $sections)->whereYear('P_FIN', $year)->count();

        $blocks = [
            $this->heading('A', __('bilan.effectifs'), 'users'),
            ['kind' => 'kpis', 'items' => [
                $this->kpi(__('bilan.membres_actifs'), $total, __('bilan.as_of', ['date' => now()->format('d/m/Y')])),
                $this->kpi(__('bilan.arrivals_year', ['year' => $year]), $arrivals, __('bilan.engagements_dans_l_annee')),
                $this->kpi(__('bilan.departures_year', ['year' => $year]), $departures, __('bilan.fins_d_engagement')),
                $this->kpi(__('bilan.balance_year', ['year' => $year]), ($arrivals - $departures) > 0 ? '+'.($arrivals - $departures) : (string) ($arrivals - $departures), __('bilan.arrivees_moins_departs')),
                $this->kpi(__('bilan.part_de_femmes'), $total ? round($women * 100 / $total).' %' : __('common.empty_value'), __('bilan.x_of_y', ['x' => $women, 'y' => $total])),
                $this->kpi(__('bilan.age_moyen'), $avgAge !== null ? __('bilan.years_unit', ['n' => round((float) $avgAge, 1)]) : __('common.empty_value'), __('bilan.date_de_naissance_connue')),
                $this->kpi(__('bilan.anciennete_moyenne'), $avgSeniority !== null ? __('bilan.years_unit', ['n' => round((float) $avgSeniority, 1)]) : __('common.empty_value'), __('bilan.depuis_l_engagement')),
            ]],
        ];

        // Groups, status and sex.
        $byGroup = $members()->leftJoin('groupe as g', 'g.GP_ID', '=', 'p.GP_ID')
            ->groupBy('p.GP_ID', 'g.GP_DESCRIPTION')
            ->select(DB::raw('COALESCE(g.GP_DESCRIPTION, CONCAT('.$this->q(__('bilan.group_n')).', p.GP_ID)) as label'), DB::raw('COUNT(*) as nb'))
            ->orderByDesc('nb')->pluck('nb', 'label')->all();
        $byStatus = $members()->leftJoin('statut as s', 's.S_STATUT', '=', 'p.P_STATUT')
            ->groupBy('p.P_STATUT', 's.S_DESCRIPTION')
            ->select(DB::raw('COALESCE(s.S_DESCRIPTION, p.P_STATUT, '.$this->q(__('bilan.unknown')).') as label'), DB::raw('COUNT(*) as nb'))
            ->orderByDesc('nb')->pluck('nb', 'label')->all();
        $bySex = $members()->groupBy('p.P_SEXE')
            ->select(DB::raw('CASE p.P_SEXE WHEN \'F\' THEN '.$this->q(__('bilan.women')).' WHEN \'M\' THEN '.$this->q(__('bilan.men')).' ELSE '.$this->q(__('bilan.unknown')).' END as label'), DB::raw('COUNT(*) as nb'))
            ->pluck('nb', 'label')->all();

        $blocks[] = $this->pie(__('bilan.repartition_par_groupe'), $byGroup);
        $blocks[] = $this->pie(__('bilan.repartition_par_statut'), $byStatus);
        $blocks[] = $this->pie(__('bilan.repartition_par_sexe'), $bySex);
        $blocks[] = $this->distribution(__('bilan.effectifs_par_groupe'), __('bilan.groupe'), $byGroup);

        // Age pyramid and seniority.
        $bands = [__('bilan.18_ans') => [0, 17], __('bilan.18_25_ans') => [18, 25], __('bilan.26_35_ans') => [26, 35], __('bilan.36_45_ans') => [36, 45], __('bilan.46_55_ans') => [46, 55], __('bilan.56_65_ans') => [56, 65], __('bilan.65_ans') => [66, 200]];
        $ages = $members()->whereNotNull('p.P_BIRTHDATE')
            ->select('p.P_SEXE', DB::raw('TIMESTAMPDIFF(YEAR, p.P_BIRTHDATE, CURDATE()) as age'))->get();
        $women = $men = [];
        foreach ($bands as $label => [$lo, $hi]) {
            $women[] = $ages->filter(fn ($a) => $a->P_SEXE === 'F' && $a->age >= $lo && $a->age <= $hi)->count();
            $men[] = $ages->filter(fn ($a) => $a->P_SEXE !== 'F' && $a->age >= $lo && $a->age <= $hi)->count();
        }
        $blocks[] = $this->chart('bar', __('bilan.pyramide_des_ages'), array_keys($bands), [['name' => __('bilan.hommes'), 'data' => $men], ['name' => __('bilan.femmes'), 'data' => $women]], __('bilan.membres_actifs_dont_la_date_de_naiss'), true);

        // Arrivals and departures over six years.
        $years = range($year - 5, $year);
        $in = DB::table('pompier')->whereIn('P_SECTION', $sections)->whereNotNull('P_DATE_ENGAGEMENT')
            ->whereBetween(DB::raw('YEAR(P_DATE_ENGAGEMENT)'), [$year - 5, $year])
            ->groupBy(DB::raw('YEAR(P_DATE_ENGAGEMENT)'))->select(DB::raw('YEAR(P_DATE_ENGAGEMENT) as y'), DB::raw('COUNT(*) as nb'))->pluck('nb', 'y')->all();
        $out = DB::table('pompier')->whereIn('P_SECTION', $sections)->whereNotNull('P_FIN')
            ->whereBetween(DB::raw('YEAR(P_FIN)'), [$year - 5, $year])
            ->groupBy(DB::raw('YEAR(P_FIN)'))->select(DB::raw('YEAR(P_FIN) as y'), DB::raw('COUNT(*) as nb'))->pluck('nb', 'y')->all();
        $blocks[] = $this->chart('bar', __('bilan.arrivees_et_departs_sur_six_ans'), array_map('strval', $years), [
            ['name' => __('bilan.arrivees'), 'data' => array_map(fn ($y) => (int) ($in[$y] ?? 0), $years)],
            ['name' => __('bilan.departs'), 'data' => array_map(fn ($y) => (int) ($out[$y] ?? 0), $years)],
        ]);

        // Qualifications.
        $blocks[] = $this->heading('B', __('bilan.competences'), 'id-badge');
        $quals = DB::table('qualification as q')->join('poste as ps', 'ps.PS_ID', '=', 'q.PS_ID')
            ->join('pompier as p', 'p.P_ID', '=', 'q.P_ID')
            ->whereIn('p.P_SECTION', $sections)->where('p.P_OLD_MEMBER', 0)->whereNull('p.P_FIN')
            ->groupBy('ps.PS_ID', 'ps.TYPE', 'ps.DESCRIPTION')
            ->select('ps.TYPE as code', 'ps.DESCRIPTION as label',
                DB::raw('SUM(CASE WHEN q.Q_EXPIRATION IS NULL OR q.Q_EXPIRATION >= CURDATE() THEN 1 ELSE 0 END) as valid'),
                DB::raw('SUM(CASE WHEN q.Q_EXPIRATION >= CURDATE() AND q.Q_EXPIRATION < DATE_ADD(CURDATE(), INTERVAL 90 DAY) THEN 1 ELSE 0 END) as soon'),
                DB::raw('SUM(CASE WHEN q.Q_EXPIRATION < CURDATE() THEN 1 ELSE 0 END) as expired'))
            ->orderByDesc('valid')->limit(15)->get();
        $blocks[] = $this->chart('hbar', __('bilan.competences_les_plus_detenues'), $quals->pluck('code')->all(), [['name' => __('bilan.detenteurs_valides'), 'data' => $quals->pluck('valid')->map(fn ($v) => (int) $v)->all()]]);
        $blocks[] = ['kind' => 'table', 'title' => __('bilan.competences_validite'), 'head' => [__('bilan.code'), __('bilan.competence'), __('bilan.valides'), __('bilan.a_renouveler_90_j'), __('bilan.expirees')],
            'rows' => $quals->map(fn ($r) => [$r->code, $r->label, (int) $r->valid, (int) $r->soon, (int) $r->expired])->all(), 'num' => [2, 3, 4],
            'total' => [__('bilan.total'), '', (int) $quals->sum('valid'), (int) $quals->sum('soon'), (int) $quals->sum('expired')]];

        // Absences.
        $abs = DB::table('indisponibilite as i')->join('pompier as p', 'p.P_ID', '=', 'i.P_ID')
            ->leftJoin('type_indisponibilite as t', 't.TI_CODE', '=', 'i.TI_CODE')
            ->whereIn('p.P_SECTION', $sections)->whereYear('i.I_DEBUT', $year)
            ->groupBy('i.TI_CODE', 't.TI_LIBELLE')
            ->select(DB::raw('COALESCE(t.TI_LIBELLE, i.TI_CODE) as label'), DB::raw('COUNT(*) as nb'), DB::raw('SUM(DATEDIFF(i.I_FIN, i.I_DEBUT) + 1) as days'))
            ->orderByDesc('days')->get();
        $blocks[] = $this->heading('C', __('bilan.absences_et_indisponibilites'), 'calendar-xmark');
        $blocks[] = $this->chart('hbar', __('bilan.journees_d_absence_par_motif'), $abs->pluck('label')->all(), [['name' => __('bilan.journees'), 'data' => $abs->pluck('days')->map(fn ($v) => (int) $v)->all()]]);
        $blocks[] = ['kind' => 'table', 'title' => __('bilan.absences_year', ['year' => $year]), 'head' => [__('bilan.motif'), __('bilan.periodes'), __('bilan.journees')],
            'rows' => $abs->map(fn ($r) => [$r->label, (int) $r->nb, (int) $r->days])->all(), 'num' => [1, 2],
            'total' => [__('bilan.total'), (int) $abs->sum('nb'), (int) $abs->sum('days')]];

        // Records and connections.
        $blocks[] = $this->heading('D', __('bilan.h_records'), 'database');
        $missing = [
            __('bilan.no_email') => $members()->where(fn ($q) => $q->whereNull('p.P_EMAIL')->orWhere('p.P_EMAIL', ''))->count(),
            __('bilan.no_phone') => $members()->where(fn ($q) => $q->whereNull('p.P_PHONE')->orWhere('p.P_PHONE', ''))->count(),
            __('bilan.no_birthdate') => $members()->whereNull('p.P_BIRTHDATE')->count(),
            __('bilan.no_photo') => $members()->where(fn ($q) => $q->whereNull('p.P_PHOTO')->orWhere('p.P_PHOTO', ''))->count(),
            __('bilan.no_qualification') => $members()->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('qualification as qq')->whereColumn('qq.P_ID', 'p.P_ID'))->count(),
        ];
        $blocks[] = $this->chart('hbar', __('bilan.c_missing'), array_keys($missing), [['name' => __('bilan.members'), 'data' => array_values($missing)]], __('bilan.n_missing'));
        $blocks[] = $this->distribution(__('bilan.t_missing'), __('bilan.col_record'), $missing, __('bilan.n_missing'));
        $connected = $members()->where('p.P_LAST_CONNECT', '>=', now()->subDays(30))->count();
        $blocks[] = $this->pie(__('bilan.c_connections'), [__('bilan.connected_30') => $connected, __('bilan.not_connected_30') => max(0, $total - $connected)]);

        return [...$blocks, ...$this->means($sections, $year)];
    }

    /** @return list<array<string,mixed>> */
    private function means(array $sections, int $year): array
    {
        $vehicles = DB::table('vehicule as v')->leftJoin('type_vehicule as tv', 'tv.TV_CODE', '=', 'v.TV_CODE')
            ->whereIn('v.S_ID', $sections)->groupBy('v.TV_CODE', 'tv.TV_LIBELLE')
            ->select(DB::raw('COALESCE(tv.TV_LIBELLE, v.TV_CODE, '.$this->q(__('bilan.unclassified')).') as label'), DB::raw('COUNT(*) as nb'),
                DB::raw('COALESCE(SUM(v.V_KM), 0) as km'), DB::raw('AVG(NULLIF(v.V_ANNEE, 0)) as avg_year'))
            ->orderByDesc('nb')->get();
        $due = DB::table('vehicule')->whereIn('S_ID', $sections)
            ->whereRaw('(V_CT_DATE IS NOT NULL AND V_CT_DATE < DATE_ADD(CURDATE(), INTERVAL 60 DAY)) OR (V_ASS_DATE IS NOT NULL AND V_ASS_DATE < DATE_ADD(CURDATE(), INTERVAL 60 DAY))')->count();
        $equipment = DB::table('materiel as m')->leftJoin('type_materiel as tm', 'tm.TM_ID', '=', 'm.TM_ID')
            ->whereIn('m.S_ID', $sections)->groupBy('m.TM_ID', 'tm.TM_DESCRIPTION')
            ->select(DB::raw('COALESCE(tm.TM_DESCRIPTION, '.$this->q(__('bilan.unclassified')).') as label'), DB::raw('COUNT(*) as nb'))
            ->orderByDesc('nb')->pluck('nb', 'label')->all();
        $consumables = DB::table('consommable as c')->leftJoin('type_consommable as tc', 'tc.TC_ID', '=', 'c.TC_ID')
            ->whereIn('c.S_ID', $sections)
            ->select(DB::raw('COALESCE(tc.TC_DESCRIPTION, c.C_DESCRIPTION, '.$this->q(__('bilan.unclassified')).') as label'), 'c.C_NOMBRE', 'c.C_MINIMUM', 'c.C_DATE_PEREMPTION')->get();
        $low = $consumables->filter(fn ($c) => $c->C_MINIMUM !== null && $c->C_NOMBRE <= $c->C_MINIMUM);
        $expired = $consumables->filter(fn ($c) => $c->C_DATE_PEREMPTION !== null && $c->C_DATE_PEREMPTION < now()->toDateString());

        $ageBands = [__('bilan.5_ans') => [0, 4], __('bilan.5_9_ans') => [5, 9], __('bilan.10_14_ans') => [10, 14], __('bilan.15_19_ans') => [15, 19], __('bilan.20_ans') => [20, 200]];
        $years = DB::table('vehicule')->whereIn('S_ID', $sections)->where('V_ANNEE', '>', 0)->pluck('V_ANNEE');
        $ageData = [];
        foreach ($ageBands as [$lo, $hi]) {
            $ageData[] = $years->filter(fn ($y) => ($age = now()->year - (int) $y) >= $lo && $age <= $hi)->count();
        }

        return [
            $this->heading('E', __('bilan.moyens'), 'truck'),
            ['kind' => 'kpis', 'items' => [
                $this->kpi(__('bilan.vehicules'), (int) $vehicles->sum('nb'), __('bilan.fleet_due', ['count' => $due])),
                $this->kpi(__('bilan.kilometrage_cumule'), __('bilan.km_unit', ['n' => number_format((float) $vehicles->sum('km'), 0, ',', ' ')]), __('bilan.tous_vehicules')),
                $this->kpi(__('bilan.materiels'), array_sum($equipment), __('bilan.n_types', ['n' => count($equipment)])),
                $this->kpi(__('bilan.consommables'), $consumables->count(), __('bilan.consumable_sub', ['low' => $low->count(), 'expired' => $expired->count()])),
            ]],
            $this->chart('bar', __('bilan.vehicules_par_type'), $vehicles->pluck('label')->all(), [['name' => __('bilan.vehicules'), 'data' => $vehicles->pluck('nb')->map(fn ($v) => (int) $v)->all()]]),
            $this->chart('bar', __('bilan.age_du_parc'), array_keys($ageBands), [['name' => __('bilan.vehicules'), 'data' => $ageData]], __('bilan.annee_de_mise_en_circulation_connue')),
            ['kind' => 'table', 'title' => __('bilan.parc_de_vehicules'), 'head' => [__('bilan.type'), __('bilan.nombre'), __('bilan.kilometrage'), __('bilan.annee_moyenne')],
                'rows' => $vehicles->map(fn ($r) => [$r->label, (int) $r->nb, number_format((float) $r->km, 0, ',', ' '), $r->avg_year ? (int) round($r->avg_year) : __('common.empty_value')])->all(), 'num' => [1, 2, 3],
                'total' => [__('bilan.total'), (int) $vehicles->sum('nb'), number_format((float) $vehicles->sum('km'), 0, ',', ' '), '']],
            $this->chart('hbar', __('bilan.materiels_par_type_12_premiers'), array_slice(array_keys($equipment), 0, 12), [['name' => __('bilan.materiels'), 'data' => array_slice(array_values($equipment), 0, 12)]]),
            $this->pie(__('bilan.etat_des_consommables'), [__('bilan.conformes') => $consumables->count() - $consumables->filter(fn ($c) => $low->contains($c) || $expired->contains($c))->count(), __('bilan.sous_le_seuil') => $low->count(), __('bilan.perimes') => $expired->count()]),
        ];
    }

    /** @return list<array<string,mixed>> */
    public function activites(array $sections, int $year): array
    {
        $scope = fn () => DB::table('evenement as e')->join('evenement_horaire as eh', 'eh.E_CODE', '=', 'e.E_CODE')
            ->whereIn('e.S_ID', $sections)->where('e.E_CANCELED', 0)->where('e.TE_CODE', '<>', 'MC')->whereYear('eh.EH_DATE_DEBUT', $year);
        $presence = fn () => DB::table('evenement_participation as ep')
            ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'ep.E_CODE')->on('eh.EH_ID', '=', 'ep.EH_ID'))
            ->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
            ->whereIn('e.S_ID', $sections)->where('e.E_CANCELED', 0)->where('e.TE_CODE', '<>', 'MC')->whereYear('eh.EH_DATE_DEBUT', $year);
        $hours = 'GREATEST(TIMESTAMPDIFF(MINUTE, eh.EH_DEBUT, eh.EH_FIN), 0) / 60';

        $events = (clone $scope())->distinct()->count('e.E_CODE');
        $cancelled = DB::table('evenement as e')->join('evenement_horaire as eh', 'eh.E_CODE', '=', 'e.E_CODE')
            ->whereIn('e.S_ID', $sections)->where('e.E_CANCELED', 1)->whereYear('eh.EH_DATE_DEBUT', $year)->distinct()->count('e.E_CODE');
        $people = $presence()->where('ep.EP_ABSENT', 0)->distinct()->count('ep.P_ID');
        $manHours = (float) $presence()->where('ep.EP_ABSENT', 0)->sum(DB::raw($hours));
        $present = $presence()->where('ep.EP_ABSENT', 0)->count();
        $absent = $presence()->where('ep.EP_ABSENT', 1)->count();

        $victimsQuery = fn () => DB::table('victime as v')->join('evenement_log as el', 'el.EL_ID', '=', 'v.EL_ID')
            ->join('evenement as e', 'e.E_CODE', '=', 'el.E_CODE')->whereIn('e.S_ID', $sections)
            ->whereIn('e.E_CODE', DB::table('evenement_horaire')->whereYear('EH_DATE_DEBUT', $year)->select('E_CODE'));
        $victims = $victimsQuery()->count();

        $blocks = [
            $this->heading('A', __('bilan.activite'), 'calendar-alt'),
            ['kind' => 'kpis', 'items' => [
                $this->kpi(__('bilan.activites'), $events, __('bilan.hors_main_courante_hors_annulees')),
                $this->kpi(__('bilan.annulees'), $cancelled, __('bilan.sur_l_annee')),
                $this->kpi(__('bilan.participants_distincts'), $people, __('bilan.presents_au_moins_une_fois')),
                $this->kpi(__('bilan.heures_hommes'), __('bilan.hours_unit', ['n' => number_format($manHours, 0, ',', ' ')]), __('bilan.somme_des_presences')),
                $this->kpi(__('bilan.presences_par_activite'), $events ? round($present / $events, 1) : __('common.empty_value'), __('bilan.average')),
                $this->kpi(__('bilan.taux_de_presence'), ($present + $absent) ? round($present * 100 / ($present + $absent)).' %' : __('common.empty_value'), __('bilan.declared_absences', ['count' => $absent])),
                $this->kpi(__('bilan.victimes_prises_en_charge'), $victims, __('bilan.fiches_victimes')),
            ]],
        ];

        // Monthly series: this year against the previous one, hours, people.
        $perMonth = fn (int $y) => DB::table('evenement as e')->join('evenement_horaire as eh', 'eh.E_CODE', '=', 'e.E_CODE')
            ->whereIn('e.S_ID', $sections)->where('e.E_CANCELED', 0)->where('e.TE_CODE', '<>', 'MC')->whereYear('eh.EH_DATE_DEBUT', $y)
            ->groupBy(DB::raw('MONTH(eh.EH_DATE_DEBUT)'))->select(DB::raw('MONTH(eh.EH_DATE_DEBUT) as m'), DB::raw('COUNT(DISTINCT e.E_CODE) as nb'))->pluck('nb', 'm')->all();
        $months = range(1, 12);
        $cur = $perMonth($year);
        $prev = $perMonth($year - 1);
        $hoursByMonth = $presence()->where('ep.EP_ABSENT', 0)->groupBy(DB::raw('MONTH(eh.EH_DATE_DEBUT)'))
            ->select(DB::raw('MONTH(eh.EH_DATE_DEBUT) as m'), DB::raw("SUM($hours) as h"), DB::raw('COUNT(DISTINCT ep.P_ID) as p'))->get()->keyBy('m');
        $blocks[] = $this->chart('bar', __('bilan.activites_par_mois'), $this->months(), [
            ['name' => (string) ($year - 1), 'data' => array_map(fn ($m) => (int) ($prev[$m] ?? 0), $months)],
            ['name' => (string) $year, 'data' => array_map(fn ($m) => (int) ($cur[$m] ?? 0), $months)],
        ]);
        $blocks[] = $this->chart('line', __('bilan.heures_hommes_et_participants_par_mo'), $this->months(), [
            ['name' => __('bilan.heures_hommes'), 'data' => array_map(fn ($m) => round((float) ($hoursByMonth[$m]->h ?? 0)), $months)],
            ['name' => __('bilan.participants_distincts'), 'data' => array_map(fn ($m) => (int) ($hoursByMonth[$m]->p ?? 0), $months)],
        ]);

        // By type.
        $byType = $presence()->where('ep.EP_ABSENT', 0)->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')
            ->groupBy('e.TE_CODE', 'te.TE_LIBELLE')
            ->select(DB::raw('COALESCE(te.TE_LIBELLE, e.TE_CODE) as label'), DB::raw('COUNT(DISTINCT e.E_CODE) as events'), DB::raw('COUNT(*) as presences'), DB::raw("SUM($hours) as h"))
            ->orderByDesc('events')->get();
        $blocks[] = $this->pie(__('bilan.activites_par_type'), $byType->pluck('events', 'label')->map(fn ($v) => (int) $v)->all());
        $blocks[] = ['kind' => 'table', 'title' => __('bilan.activites_par_type'), 'head' => [__('bilan.type'), __('bilan.activites'), __('bilan.presences'), __('bilan.heures_hommes'), __('bilan.part_des_heures')],
            'rows' => $byType->map(fn ($r) => [$r->label, (int) $r->events, (int) $r->presences, number_format((float) $r->h, 0, ',', ' '), $manHours > 0 ? round($r->h * 100 / $manHours, 1).' %' : __('common.empty_value')])->all(), 'num' => [1, 2, 3, 4],
            'total' => [__('bilan.total'), (int) $byType->sum('events'), (int) $byType->sum('presences'), number_format((float) $byType->sum('h'), 0, ',', ' '), '100 %']];

        // Rhythm of the activity: weekday and start hour.
        $weekday = (clone $scope())->groupBy(DB::raw('WEEKDAY(eh.EH_DATE_DEBUT)'))->select(DB::raw('WEEKDAY(eh.EH_DATE_DEBUT) as d'), DB::raw('COUNT(DISTINCT e.E_CODE) as nb'))->pluck('nb', 'd')->all();
        $blocks[] = $this->chart('bar', __('bilan.activites_par_jour_de_la_semaine'), $this->weekdays(), [['name' => __('bilan.activites'), 'data' => array_map(fn ($d) => (int) ($weekday[$d] ?? 0), range(0, 6))]]);
        $bands = [__('bilan.matin_avant_12_h') => [0, 11], __('bilan.apres_midi_12_18_h') => [12, 17], __('bilan.soiree_18_22_h') => [18, 21], __('bilan.nuit_22_6_h') => [22, 29]];
        $startHours = (clone $scope())->whereNotNull('eh.EH_DEBUT')->select('e.E_CODE', DB::raw('HOUR(eh.EH_DEBUT) as hr'))->distinct()->get();
        $blocks[] = $this->chart('bar', __('bilan.activites_par_plage_horaire_de_debut'), array_keys($bands), [['name' => __('bilan.activites'), 'data' => array_map(
            fn ($b) => $startHours->filter(fn ($r) => ($r->hr >= $b[0] && $r->hr <= $b[1]) || ($b[0] === 22 && $r->hr < 6))->count(), array_values($bands))]]);

        // Calendar and places.
        $weekend = $weekday[5] ?? 0;
        $weekend += $weekday[6] ?? 0;
        $blocks[] = $this->pie(__('bilan.c_weekend'), [__('bilan.weekdays_label') => max(0, $events - $weekend), __('bilan.weekend_label') => $weekend]);
        $places = (clone $scope())->whereNotNull('e.E_LIEU')->where('e.E_LIEU', '<>', '')->groupBy('e.E_LIEU')
            ->select('e.E_LIEU as place', DB::raw('COUNT(DISTINCT e.E_CODE) as nb'))->orderByDesc('nb')->limit(10)->get();
        $blocks[] = $this->chart('hbar', __('bilan.c_places'), $places->pluck('place')->all(), [['name' => __('bilan.activities'), 'data' => $places->pluck('nb')->map(fn ($v) => (int) $v)->all()]]);

        // Presence and people.
        $blocks[] = $this->pie(__('bilan.presences_et_absences_declarees'), [__('bilan.presents') => $present, __('bilan.absents') => $absent]);
        $top = $presence()->where('ep.EP_ABSENT', 0)->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
            ->groupBy('ep.P_ID', 'p.P_NOM', 'p.P_PRENOM')
            ->select('p.P_NOM', 'p.P_PRENOM', DB::raw('COUNT(DISTINCT ep.E_CODE) as events'), DB::raw("SUM($hours) as h"))
            ->orderByDesc('h')->limit(10)->get();
        $blocks[] = $this->chart('hbar', __('bilan.les_dix_plus_actifs_heures'), $top->map(fn ($r) => mb_strtoupper($r->P_NOM).' '.mb_substr((string) $r->P_PRENOM, 0, 1).'.')->all(), [['name' => __('bilan.heures'), 'data' => $top->map(fn ($r) => (int) round($r->h))->all()]]);
        $blocks[] = ['kind' => 'table', 'title' => __('bilan.les_dix_plus_actifs'), 'head' => [__('bilan.membre'), __('bilan.activites'), __('bilan.heures')],
            'rows' => $top->map(fn ($r) => [mb_strtoupper($r->P_NOM).' '.$r->P_PRENOM, (int) $r->events, number_format((float) $r->h, 0, ',', ' ')])->all(), 'num' => [1, 2]];

        $perMember = $presence()->where('ep.EP_ABSENT', 0)->groupBy('ep.P_ID')->select(DB::raw('COUNT(DISTINCT ep.E_CODE) as nb'))->pluck('nb');
        $engagement = [__('bilan.band_1_5') => [1, 5], __('bilan.band_6_15') => [6, 15], __('bilan.band_16_40') => [16, 40], __('bilan.band_41') => [41, 100000]];
        $dataBands = array_map(fn ($b) => $perMember->filter(fn ($n) => $n >= $b[0] && $n <= $b[1])->count(), array_values($engagement));
        $blocks[] = $this->chart('bar', __('bilan.c_engagement'), array_keys($engagement), [['name' => __('bilan.members'), 'data' => $dataBands]], __('bilan.n_engagement'));

        // Victims.
        $blocks[] = $this->heading('B', __('bilan.victimes'), 'user-injured');
        $bySex = $victimsQuery()->groupBy('v.VI_SEXE')->select(DB::raw('CASE v.VI_SEXE WHEN \'F\' THEN '.$this->q(__('bilan.women')).' WHEN \'M\' THEN '.$this->q(__('bilan.men')).' ELSE '.$this->q(__('bilan.unknown')).' END as label'), DB::raw('COUNT(*) as nb'))->pluck('nb', 'label')->all();
        $vAges = $victimsQuery()->whereNotNull('v.VI_AGE')->pluck('v.VI_AGE');
        $vBands = [__('bilan.0_14_ans') => [0, 14], __('bilan.15_29_ans') => [15, 29], __('bilan.30_44_ans') => [30, 44], __('bilan.45_59_ans') => [45, 59], __('bilan.60_74_ans') => [60, 74], __('bilan.75_ans') => [75, 200]];
        $blocks[] = $this->pie(__('bilan.victimes_par_sexe'), $bySex);
        $blocks[] = $this->chart('bar', __('bilan.victimes_par_tranche_d_age'), array_keys($vBands), [['name' => __('bilan.victimes'), 'data' => array_map(fn ($b) => $vAges->filter(fn ($a) => $a >= $b[0] && $a <= $b[1])->count(), array_values($vBands))]]);
        $outcome = [
            __('bilan.vital_distress') => $victimsQuery()->where('v.VI_DETRESSE_VITALE', 1)->count(),
            __('bilan.transported') => $victimsQuery()->where('v.VI_TRANSPORT', 1)->count(),
            __('bilan.on_site_care') => $victimsQuery()->where('v.VI_SOINS', 1)->count(),
            __('bilan.deaths') => $victimsQuery()->where('v.VI_DECEDE', 1)->count(),
            __('bilan.care_refused') => $victimsQuery()->where('v.VI_REFUS', 1)->count(),
        ];
        $blocks[] = $this->distribution(__('bilan.prise_en_charge_des_victimes'), __('bilan.situation'), $outcome, __('bilan.une_victime_peut_relever_de_plusieur'));

        // Expense claims.
        $blocks[] = $this->heading('C', __('bilan.notes_de_frais'), 'receipt');
        $notes = DB::table('note_de_frais')->whereIn('S_ID', $sections)->whereYear('NF_CREATE_DATE', $year)
            ->groupBy(DB::raw('MONTH(NF_CREATE_DATE)'))->select(DB::raw('MONTH(NF_CREATE_DATE) as m'), DB::raw('COUNT(*) as nb'), DB::raw('SUM(TOTAL_AMOUNT) as total'))->get()->keyBy('m');
        $blocks[] = ['kind' => 'kpis', 'items' => [
            $this->kpi(__('bilan.notes_de_frais'), (int) $notes->sum('nb'), __('bilan.created_in', ['year' => $year])),
            $this->kpi(__('bilan.montant_total'), number_format((float) $notes->sum('total'), 2, ',', ' ').' '.Money::symbol(), __('bilan.toutes_notes')),
            $this->kpi(__('bilan.note_moyenne'), $notes->sum('nb') ? number_format((float) $notes->sum('total') / $notes->sum('nb'), 2, ',', ' ').' '.Money::symbol() : __('common.empty_value'), ''),
        ]];
        $blocks[] = $this->chart('bar', __('bilan.montant_des_notes_de_frais_par_mois'), $this->months(), [['name' => __('bilan.montant'), 'data' => array_map(fn ($m) => round((float) ($notes[$m]->total ?? 0), 2), $months)]]);

        // Figures recorded per activity type.
        $figures = DB::table('bilan_evenement as be')->join('evenement as e', 'e.E_CODE', '=', 'be.E_CODE')
            ->join('type_bilan as tb', fn ($j) => $j->on('tb.TE_CODE', '=', 'e.TE_CODE')->on('tb.TB_NUM', '=', 'be.TB_NUM'))
            ->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')
            ->whereIn('e.S_ID', $sections)->where('e.E_CANCELED', 0)
            ->whereIn('e.E_CODE', DB::table('evenement_horaire')->groupBy('E_CODE')->havingRaw('MIN(EH_DATE_DEBUT) BETWEEN ? AND ?', [$year.'-01-01', $year.'-12-31'])->select('E_CODE'))
            ->groupBy('e.TE_CODE', 'te.TE_LIBELLE', 'tb.TB_NUM', 'tb.TB_LIBELLE')
            ->orderBy('te.TE_LIBELLE')->orderBy('tb.TB_NUM')
            ->select(DB::raw('COALESCE(te.TE_LIBELLE, e.TE_CODE) as type'), 'tb.TB_LIBELLE as label', DB::raw('SUM(be.BE_VALUE) as total'))->get();
        if ($figures->isNotEmpty()) {
            $blocks[] = $this->heading('D', __('bilan.chiffres_saisis_dans_les_bilans_d_ac'), 'clipboard-check');
            $blocks[] = ['kind' => 'table', 'title' => __('bilan.chiffres_par_type_d_activite'), 'head' => [__('bilan.type'), __('bilan.donnee'), __('bilan.total')],
                'rows' => $figures->map(fn ($r) => [$r->type, $r->label, (float) $r->total == (int) $r->total ? (int) $r->total : (float) $r->total])->all(), 'num' => [2]];
        }

        return $blocks;
    }

    /** @return list<array<string,mixed>> */
    public function formations(array $sections, int $year): array
    {
        $form = "(LOWER(COALESCE(c.CEV_DESCRIPTION, '')) LIKE '%form%' OR LOWER(te.TE_LIBELLE) LIKE '%form%')";
        $base = fn () => DB::table('evenement as e')->join('evenement_horaire as eh', 'eh.E_CODE', '=', 'e.E_CODE')
            ->join('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')->leftJoin('categorie_evenement as c', 'c.CEV_CODE', '=', 'te.CEV_CODE')
            ->whereIn('e.S_ID', $sections)->where('e.E_CANCELED', 0)->whereYear('eh.EH_DATE_DEBUT', $year)->whereRaw($form);

        $sessions = $base()->leftJoin('evenement_participation as ep', fn ($j) => $j->on('ep.E_CODE', '=', 'e.E_CODE')->on('ep.EH_ID', '=', 'eh.EH_ID')->where('ep.EP_ABSENT', 0))
            ->groupBy('e.E_CODE', 'e.E_LIBELLE', 'e.E_LIEU', 'eh.EH_ID', 'eh.EH_DATE_DEBUT', 'eh.EH_DEBUT', 'eh.EH_FIN', 'te.TE_CODE', 'te.TE_LIBELLE', 'e.E_NB_STAGIAIRES')
            ->select('e.E_LIBELLE as label', 'e.E_LIEU as lieu', 'eh.EH_DATE_DEBUT as date', 'te.TE_CODE as code', 'te.TE_LIBELLE as type',
                DB::raw('GREATEST(TIMESTAMPDIFF(MINUTE, eh.EH_DEBUT, eh.EH_FIN), 0) / 60 as h'), DB::raw('COUNT(DISTINCT ep.P_ID) as trained'), 'e.E_NB_STAGIAIRES as planned')
            ->orderBy('eh.EH_DATE_DEBUT')->get();

        $months = range(1, 12);
        $perMonth = fn (string $field) => array_map(fn ($m) => $sessions->filter(fn ($s) => (int) substr((string) $s->date, 5, 2) === $m)->sum($field), $months);
        $trained = (int) $sessions->sum('trained');
        $hours = (float) $sessions->sum('h');

        $blocks = [
            $this->heading('A', __('bilan.formation'), 'graduation-cap'),
            ['kind' => 'kpis', 'items' => [
                $this->kpi(__('bilan.sessions'), $sessions->count(), __('bilan.jours_de_formation')),
                $this->kpi(__('bilan.heures_de_formation'), __('bilan.hours_unit', ['n' => number_format($hours, 0, ',', ' ')]), __('bilan.duree_des_sessions')),
                $this->kpi(__('bilan.stagiaires_presences'), $trained, __('bilan.toutes_sessions')),
                $this->kpi(__('bilan.heures_stagiaires'), __('bilan.hours_unit', ['n' => number_format($sessions->sum(fn ($s) => $s->h * $s->trained), 0, ',', ' ')]), __('bilan.duree_stagiaires')),
                $this->kpi(__('bilan.stagiaires_par_session'), $sessions->count() ? round($trained / $sessions->count(), 1) : __('common.empty_value'), __('bilan.average')),
            ]],
            $this->chart('bar', __('bilan.sessions_et_stagiaires_par_mois'), $this->months(), [
                ['name' => __('bilan.sessions'), 'data' => array_map(fn ($m) => $sessions->filter(fn ($s) => (int) substr((string) $s->date, 5, 2) === $m)->count(), $months)],
                ['name' => __('bilan.stagiaires'), 'data' => array_map('intval', $perMonth('trained'))],
            ]),
            $this->chart('line', __('bilan.heures_de_formation_par_mois'), $this->months(), [['name' => __('bilan.heures'), 'data' => array_map(fn ($v) => round($v), $perMonth('h'))]]),
        ];

        $byType = $sessions->groupBy('type')->map(fn ($g, $type) => [$type, $g->count(), round($g->sum('h')), (int) $g->sum('trained')])->sortByDesc(fn ($r) => $r[1])->values();
        $blocks[] = $this->pie(__('bilan.sessions_par_type_de_formation'), $byType->mapWithKeys(fn ($r) => [$r[0] => $r[1]])->all());
        $blocks[] = ['kind' => 'table', 'title' => __('bilan.formations_par_type'), 'head' => [__('bilan.type'), __('bilan.sessions'), __('bilan.heures'), __('bilan.stagiaires')],
            'rows' => $byType->all(), 'num' => [1, 2, 3],
            'total' => [__('bilan.total'), $sessions->count(), round($hours), $trained]];

        $blocks[] = $this->heading('B', __('bilan.detail_des_sessions'), 'list');
        $blocks[] = ['kind' => 'table', 'title' => __('bilan.sessions_de_l_annee'), 'head' => [__('bilan.date'), __('bilan.formation'), __('bilan.lieu'), __('bilan.duree'), __('bilan.stagiaires')],
            'rows' => $sessions->map(fn ($s) => [Carbon::parse($s->date)->format('d/m/Y'), $s->label, $s->lieu ?: __('common.empty_value'), __('bilan.hours_unit', ['n' => number_format((float) $s->h, 1, ',', '')]), (int) $s->trained])->all(), 'num' => [3, 4]];

        return $blocks;
    }

    private function q(string $value): string
    {
        return DB::getPdo()->quote($value);
    }

    // ── Block builders ───────────────────────────────────────────────────────

    private function heading(string $n, string $title, string $icon): array
    {
        return ['kind' => 'heading', 'n' => $n, 'title' => $title, 'icon' => $icon];
    }

    private function kpi(string $label, mixed $value, string $sub = ''): array
    {
        return ['label' => $label, 'value' => (string) $value, 'sub' => $sub];
    }

    /** @param list<array{name:string,data:list<int|float>}> $series */
    private function chart(string $type, string $title, array $labels, array $series, string $note = '', bool $mirror = false): array
    {
        return ['kind' => 'chart', 'type' => $type, 'title' => $title, 'labels' => array_values($labels), 'series' => $series, 'note' => $note, 'mirror' => $mirror];
    }

    /** @param array<string,int|float> $data */
    private function pie(string $title, array $data): array
    {
        return $this->chart('pie', $title, array_keys($data), [['name' => $title, 'data' => array_values($data)]]);
    }

    /** A frequency table: value, count and share of the total. @param array<string,int|float> $data */
    private function distribution(string $title, string $head, array $data, string $note = ''): array
    {
        $sum = array_sum($data);

        return ['kind' => 'table', 'title' => $title, 'head' => [$head, __('bilan.effectif'), __('bilan.part')], 'note' => $note, 'num' => [1, 2],
            'rows' => array_map(fn ($k, $v) => [$k, $v, $sum > 0 ? round($v * 100 / $sum, 1).' %' : __('common.empty_value')], array_keys($data), array_values($data)),
            'total' => $note === '' ? [__('bilan.total'), $sum, '100 %'] : null];
    }
}
