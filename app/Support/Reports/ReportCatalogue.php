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

namespace App\Support\Reports;

use App\Support\Typography;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Subjects of the report builder (#38, replaces the fixed reports of eBrigade's
 * export-sql.php). Each subject has a base query, whitelisted columns (SQL
 * expressions written here, never by the user), filters, the column(s) that
 * scope it to sections and the date column of the period filter.
 *
 * Column: label, expr, type (text|date|int|number|bool), group (can be a
 * "regrouper par" key), sum (numeric, can be totalled).
 */
final class ReportCatalogue
{
    /** Drawers of the Rapports filing cabinet: theme => subjects, in order. */
    public const DRAWERS = [
        'personnel' => ['membres', 'competences', 'formations'],
        'activites' => ['activites', 'participations', 'statistiques'],
        'logistique' => ['vehicules', 'materiel', 'consommations'],
        'organisation' => ['sections', 'clients'],
    ];

    /** @return array<string, array<string, mixed>> */
    public static function subjects(): array
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        $month = fn (string $col) => $sqlite ? "strftime('%Y-%m', {$col})" : "DATE_FORMAT({$col}, '%Y-%m')";
        $year = fn (string $col) => $sqlite ? "strftime('%Y', {$col})" : "YEAR({$col})";
        $age = $sqlite ? "(CAST(strftime('%Y','now') AS INTEGER) - CAST(strftime('%Y', p.P_BIRTHDATE) AS INTEGER))" : 'TIMESTAMPDIFF(YEAR, p.P_BIRTHDATE, CURDATE())';
        $name = $sqlite ? "UPPER(p.P_NOM) || ' ' || p.P_PRENOM" : "CONCAT(UPPER(p.P_NOM), ' ', p.P_PRENOM)";
        $dash = DB::connection()->getPdo()->quote(Typography::dash());
        $section = $sqlite ? "s.S_CODE || {$dash} || s.S_DESCRIPTION" : "CONCAT(s.S_CODE, {$dash}, s.S_DESCRIPTION)";
        $today = $sqlite ? "date('now')" : 'CURDATE()';
        $in90 = $sqlite ? "date('now', '+90 days')" : 'DATE_ADD(CURDATE(), INTERVAL 90 DAY)';

        $col = fn (string $label, string $expr, string $type = 'text', bool $group = false, bool $sum = false) => compact('label', 'expr', 'type', 'group', 'sum');
        $options = fn (string $table, string $key, string $label, ?callable $where = null) => fn () => DB::table($table)
            ->when($where !== null, $where)->orderBy($label)->pluck($label, $key)->all();
        $activeMembers = ['label' => 'reports.filter.members', 'type' => 'select', 'default' => 'actifs',
            'options' => fn () => ['actifs' => __('reports.value.active'), 'anciens' => __('reports.value.former'), 'tous' => __('reports.value.all')],
            'apply' => fn (Builder $q, string $v) => $v === 'tous' ? $q : $q->where('p.P_OLD_MEMBER', $v === 'anciens' ? '>' : '=', 0)];

        return [
            // ── Membres ───────────────────────────────────────────────────────
            'membres' => [
                'base' => fn () => DB::table('pompier as p')->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
                    ->leftJoin('statut as st', 'st.S_STATUT', '=', 'p.P_STATUT')->leftJoin('grade as g', 'g.G_GRADE', '=', 'p.P_GRADE')
                    ->where('p.P_SUPERADMIN', 0),
                'sections' => ['personne' => 'p.P_SECTION'],
                'date' => 'p.P_DATE_ENGAGEMENT',
                'columns' => [
                    'nom' => $col('reports.col.name', $name),
                    'code' => $col('reports.col.login', 'p.P_CODE'),
                    'section' => $col('reports.col.section', $section, 'text', true),
                    'statut' => $col('reports.col.status', 'st.S_DESCRIPTION', 'text', true),
                    'sexe' => $col('reports.col.sex', 'p.P_SEXE', 'text', true),
                    'grade' => $col('reports.col.grade', 'g.G_DESCRIPTION', 'text', true),
                    'profession' => $col('reports.col.profession', 'p.P_PROFESSION', 'text', true),
                    'naissance' => $col('reports.col.birthdate', 'p.P_BIRTHDATE', 'date'),
                    'age' => $col('reports.col.age', $age, 'int', true),
                    'entree' => $col('reports.col.joined', 'p.P_DATE_ENGAGEMENT', 'date'),
                    'annee_entree' => $col('reports.col.joined_year', $year('p.P_DATE_ENGAGEMENT'), 'text', true),
                    'adresse' => $col('reports.col.address', 'p.P_ADDRESS'),
                    'code_postal' => $col('reports.col.zip', 'p.P_ZIP_CODE', 'text', true),
                    'ville' => $col('reports.col.city', 'p.P_CITY', 'text', true),
                    'email' => $col('reports.col.email', 'p.P_EMAIL'),
                    'telephone' => $col('reports.col.phone', 'p.P_PHONE'),
                    'derniere_connexion' => $col('reports.col.last_login', 'p.P_LAST_CONNECT', 'date'),
                ],
                'default' => ['nom', 'section', 'statut', 'email', 'telephone'],
                'filters' => [
                    'membres' => $activeMembers,
                    'statut' => ['label' => 'reports.col.status', 'type' => 'select', 'options' => $options('statut', 'S_STATUT', 'S_DESCRIPTION'),
                        'apply' => fn (Builder $q, string $v) => $q->where('p.P_STATUT', $v)],
                    'sexe' => ['label' => 'reports.col.sex', 'type' => 'select', 'options' => fn () => ['M' => 'M', 'F' => 'F'],
                        'apply' => fn (Builder $q, string $v) => $q->where('p.P_SEXE', $v)],
                ],
            ],

            // ── Participations ────────────────────────────────────────────────
            'participations' => [
                'base' => fn () => DB::table('evenement_participation as ep')->join('evenement as e', 'e.E_CODE', '=', 'ep.E_CODE')
                    ->join('evenement_horaire as eh', fn ($j) => $j->on('eh.E_CODE', '=', 'ep.E_CODE')->on('eh.EH_ID', '=', 'ep.EH_ID'))
                    ->join('pompier as p', 'p.P_ID', '=', 'ep.P_ID')
                    ->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')->leftJoin('categorie_evenement as ce', 'ce.CEV_CODE', '=', 'te.CEV_CODE')
                    ->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')->leftJoin('section as so', 'so.S_ID', '=', 'e.S_ID')
                    ->leftJoin('type_participation as tp', 'tp.TP_ID', '=', 'ep.TP_ID')
                    ->where('e.E_CANCELED', 0),
                'sections' => ['personne' => 'p.P_SECTION', 'activite' => 'e.S_ID'],
                'date' => 'eh.EH_DATE_DEBUT',
                'columns' => [
                    'date' => $col('reports.col.date', 'eh.EH_DATE_DEBUT', 'date'),
                    'mois' => $col('reports.col.month', $month('eh.EH_DATE_DEBUT'), 'text', true),
                    'annee' => $col('reports.col.year', $year('eh.EH_DATE_DEBUT'), 'text', true),
                    'personne' => $col('reports.col.person', $name, 'text', true),
                    'section' => $col('reports.col.person_section', $section, 'text', true),
                    'activite' => $col('reports.col.activity', 'e.E_LIBELLE', 'text', true),
                    'type' => $col('reports.col.activity_type', 'te.TE_LIBELLE', 'text', true),
                    'categorie' => $col('reports.col.category', 'ce.CEV_DESCRIPTION', 'text', true),
                    'organisateur' => $col('reports.col.organiser', 'so.S_CODE', 'text', true),
                    'fonction' => $col('reports.col.function', 'tp.TP_LIBELLE', 'text', true),
                    'heures' => $col('reports.col.hours', 'COALESCE(ep.EP_DUREE, eh.EH_DUREE, 0)', 'number', false, true),
                    'km' => $col('reports.col.km', 'COALESCE(ep.EP_KM, 0)', 'int', false, true),
                    'absent' => $col('reports.col.absent', 'ep.EP_ABSENT', 'bool', true),
                ],
                'default' => ['date', 'personne', 'activite', 'type', 'heures'],
                'filters' => [
                    'absents' => ['label' => 'reports.filter.absents', 'type' => 'select', 'default' => 'non',
                        'options' => fn () => ['non' => __('reports.value.without_absents'), 'oui' => __('reports.value.absents_only'), 'tous' => __('reports.value.all')],
                        'apply' => fn (Builder $q, string $v) => match ($v) {
                            'oui' => $q->where('ep.EP_ABSENT', 1),
                            'tous' => $q,
                            default => $q->where(fn ($w) => $w->where('ep.EP_ABSENT', 0)->orWhereNull('ep.EP_ABSENT')),
                        }],
                    'type' => ['label' => 'reports.col.activity_type', 'type' => 'select', 'options' => $options('type_evenement', 'TE_CODE', 'TE_LIBELLE'),
                        'apply' => fn (Builder $q, string $v) => $q->where('e.TE_CODE', $v)],
                    'categorie' => ['label' => 'reports.col.category', 'type' => 'select', 'options' => $options('categorie_evenement', 'CEV_CODE', 'CEV_DESCRIPTION'),
                        'apply' => fn (Builder $q, string $v) => $q->where('te.CEV_CODE', $v)],
                    'membres' => $activeMembers,
                ],
            ],

            // ── Activités ─────────────────────────────────────────────────────
            'activites' => [
                'base' => fn () => DB::table('evenement as e')
                    ->joinSub(DB::table('evenement_horaire')->groupBy('E_CODE')
                        ->select('E_CODE', DB::raw('MIN(EH_DATE_DEBUT) as d1'), DB::raw('MAX(COALESCE(EH_DATE_FIN, EH_DATE_DEBUT)) as d2'), DB::raw('SUM(COALESCE(EH_DUREE, 0)) as h')), 'hh', 'hh.E_CODE', '=', 'e.E_CODE')
                    ->leftJoinSub(DB::table('evenement_participation')->where(fn ($w) => $w->where('EP_ABSENT', 0)->orWhereNull('EP_ABSENT'))->groupBy('E_CODE')
                        ->select('E_CODE', DB::raw('COUNT(DISTINCT P_ID) as n')), 'pp', 'pp.E_CODE', '=', 'e.E_CODE')
                    ->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')->leftJoin('categorie_evenement as ce', 'ce.CEV_CODE', '=', 'te.CEV_CODE')
                    ->leftJoin('section as s', 's.S_ID', '=', 'e.S_ID')->leftJoin('pompier as p', 'p.P_ID', '=', 'e.E_CHEF')
                    ->leftJoin('company as c', 'c.C_ID', '=', 'e.C_ID'),
                'sections' => ['activite' => 'e.S_ID'],
                'date' => 'hh.d1',
                'columns' => [
                    'code' => $col('reports.col.number', 'e.E_CODE', 'int'),
                    'libelle' => $col('reports.col.activity', 'e.E_LIBELLE'),
                    'type' => $col('reports.col.activity_type', 'te.TE_LIBELLE', 'text', true),
                    'categorie' => $col('reports.col.category', 'ce.CEV_DESCRIPTION', 'text', true),
                    'section' => $col('reports.col.organiser', $section, 'text', true),
                    'debut' => $col('reports.col.start', 'hh.d1', 'date'),
                    'fin' => $col('reports.col.end', 'hh.d2', 'date'),
                    'mois' => $col('reports.col.month', $month('hh.d1'), 'text', true),
                    'annee' => $col('reports.col.year', $year('hh.d1'), 'text', true),
                    'lieu' => $col('reports.col.place', 'e.E_LIEU', 'text', true),
                    'responsable' => $col('reports.col.responsable', $name, 'text', true),
                    'client' => $col('reports.col.client', 'c.C_NAME', 'text', true),
                    'cloturee' => $col('reports.col.closed', 'e.E_CLOSED', 'bool', true),
                    'annulee' => $col('reports.col.cancelled', 'e.E_CANCELED', 'bool', true),
                    'requis' => $col('reports.col.required', 'e.E_NB', 'int', false, true),
                    'participants' => $col('reports.col.participants', 'COALESCE(pp.n, 0)', 'int', false, true),
                    'heures' => $col('reports.col.duration', 'hh.h', 'number', false, true),
                ],
                'default' => ['debut', 'libelle', 'type', 'section', 'participants'],
                'filters' => [
                    'etat' => ['label' => 'reports.filter.state', 'type' => 'select', 'default' => 'actives',
                        'options' => fn () => ['actives' => __('reports.value.not_cancelled'), 'cloturees' => __('reports.value.closed'), 'annulees' => __('reports.value.cancelled'), 'tous' => __('reports.value.all')],
                        'apply' => fn (Builder $q, string $v) => match ($v) {
                            'cloturees' => $q->where('e.E_CLOSED', 1)->where('e.E_CANCELED', 0),
                            'annulees' => $q->where('e.E_CANCELED', 1),
                            'tous' => $q,
                            default => $q->where('e.E_CANCELED', 0),
                        }],
                    'type' => ['label' => 'reports.col.activity_type', 'type' => 'select', 'options' => $options('type_evenement', 'TE_CODE', 'TE_LIBELLE'),
                        'apply' => fn (Builder $q, string $v) => $q->where('e.TE_CODE', $v)],
                    'categorie' => ['label' => 'reports.col.category', 'type' => 'select', 'options' => $options('categorie_evenement', 'CEV_CODE', 'CEV_DESCRIPTION'),
                        'apply' => fn (Builder $q, string $v) => $q->where('te.CEV_CODE', $v)],
                    'renforts' => ['label' => 'reports.filter.reinforcements', 'type' => 'select', 'default' => 'avec',
                        'options' => fn () => ['avec' => __('reports.value.with_reinforcements'), 'sans' => __('reports.value.main_only')],
                        'apply' => fn (Builder $q, string $v) => $v === 'sans' ? $q->where(fn ($w) => $w->where('e.E_PARENT', 0)->orWhereNull('e.E_PARENT')) : $q],
                ],
            ],

            // ── Statistiques des activités (#123) ─────────────────────────────
            'statistiques' => [
                'base' => fn () => DB::table('bilan_evenement as be')->join('evenement as e', 'e.E_CODE', '=', 'be.E_CODE')
                    ->join('type_bilan as tb', fn ($j) => $j->on('tb.TE_CODE', '=', 'e.TE_CODE')->on('tb.TB_NUM', '=', 'be.TB_NUM'))
                    ->joinSub(DB::table('evenement_horaire')->groupBy('E_CODE')->select('E_CODE', DB::raw('MIN(EH_DATE_DEBUT) as d1')), 'hh', 'hh.E_CODE', '=', 'e.E_CODE')
                    ->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')->leftJoin('section as s', 's.S_ID', '=', 'e.S_ID')
                    ->where('e.E_CANCELED', 0),
                'sections' => ['activite' => 'e.S_ID'],
                'date' => 'hh.d1',
                'columns' => [
                    'date' => $col('reports.col.date', 'hh.d1', 'date'),
                    'mois' => $col('reports.col.month', $month('hh.d1'), 'text', true),
                    'annee' => $col('reports.col.year', $year('hh.d1'), 'text', true),
                    'activite' => $col('reports.col.activity', 'e.E_LIBELLE', 'text', true),
                    'type' => $col('reports.col.activity_type', 'te.TE_LIBELLE', 'text', true),
                    'section' => $col('reports.col.organiser', $section, 'text', true),
                    'statistique' => $col('reports.col.statistic', 'tb.TB_LIBELLE', 'text', true),
                    'valeur' => $col('reports.col.value', 'be.BE_VALUE', 'int', false, true),
                ],
                'default' => ['type', 'statistique', 'valeur'],
                'filters' => [
                    'type' => ['label' => 'reports.col.activity_type', 'type' => 'select', 'options' => $options('type_evenement', 'TE_CODE', 'TE_LIBELLE'),
                        'apply' => fn (Builder $q, string $v) => $q->where('e.TE_CODE', $v)],
                ],
            ],

            // ── Consommables utilisés (#123) ──────────────────────────────────
            'consommations' => [
                'base' => fn () => DB::table('evenement_consommable as ec')->join('evenement as e', 'e.E_CODE', '=', 'ec.E_CODE')
                    ->join('type_consommable as tc', 'tc.TC_ID', '=', 'ec.TC_ID')->leftJoin('categorie_consommable as cc', 'cc.CC_CODE', '=', 'tc.CC_CODE')
                    ->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'e.TE_CODE')->leftJoin('section as s', 's.S_ID', '=', 'e.S_ID'),
                'sections' => ['activite' => 'e.S_ID'],
                'date' => 'ec.EC_DATE_CONSO',
                'columns' => [
                    'date' => $col('reports.col.date', 'ec.EC_DATE_CONSO', 'date'),
                    'mois' => $col('reports.col.month', $month('ec.EC_DATE_CONSO'), 'text', true),
                    'annee' => $col('reports.col.year', $year('ec.EC_DATE_CONSO'), 'text', true),
                    'activite' => $col('reports.col.activity', 'e.E_LIBELLE', 'text', true),
                    'type' => $col('reports.col.activity_type', 'te.TE_LIBELLE', 'text', true),
                    'section' => $col('reports.col.organiser', $section, 'text', true),
                    'consommable' => $col('reports.col.consumable', 'tc.TC_DESCRIPTION', 'text', true),
                    'categorie' => $col('reports.col.category', 'cc.CC_NAME', 'text', true),
                    'quantite' => $col('reports.col.quantity', 'ec.EC_NOMBRE', 'int', false, true),
                ],
                'default' => ['consommable', 'quantite'],
                'filters' => [],
            ],

            // ── Compétences ───────────────────────────────────────────────────
            'competences' => [
                'base' => fn () => DB::table('qualification as q')->join('pompier as p', 'p.P_ID', '=', 'q.P_ID')->join('poste as ps', 'ps.PS_ID', '=', 'q.PS_ID')
                    ->leftJoin('equipe as eq', 'eq.EQ_ID', '=', 'ps.EQ_ID')->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION'),
                'sections' => ['personne' => 'p.P_SECTION'],
                'date' => 'q.Q_EXPIRATION',
                'columns' => [
                    'personne' => $col('reports.col.person', $name, 'text', true),
                    'section' => $col('reports.col.section', $section, 'text', true),
                    'competence' => $col('reports.col.competence', 'ps.TYPE', 'text', true),
                    'description' => $col('reports.col.description', 'ps.DESCRIPTION'),
                    'groupe' => $col('reports.col.competence_type', 'eq.EQ_NOM', 'text', true),
                    'expiration' => $col('reports.col.expiry', 'q.Q_EXPIRATION', 'date'),
                    'annee_expiration' => $col('reports.col.expiry_year', $year('q.Q_EXPIRATION'), 'text', true),
                ],
                'default' => ['personne', 'section', 'competence', 'expiration'],
                'filters' => [
                    'membres' => $activeMembers,
                    'competence' => ['label' => 'reports.col.competence', 'type' => 'select', 'options' => $options('poste', 'PS_ID', 'TYPE'),
                        'apply' => fn (Builder $q, string $v) => $q->where('q.PS_ID', (int) $v)],
                    'groupe' => ['label' => 'reports.col.competence_type', 'type' => 'select', 'options' => $options('equipe', 'EQ_ID', 'EQ_NOM'),
                        'apply' => fn (Builder $q, string $v) => $q->where('ps.EQ_ID', (int) $v)],
                    'validite' => ['label' => 'reports.filter.validity', 'type' => 'select',
                        'options' => fn () => ['valides' => __('reports.value.valid'), 'expirees' => __('reports.value.expired'), 'bientot' => __('reports.value.expiring')],
                        'apply' => fn (Builder $q, string $v) => match ($v) {
                            'expirees' => $q->whereNotNull('q.Q_EXPIRATION')->whereRaw("q.Q_EXPIRATION < {$today}"),
                            'bientot' => $q->whereNotNull('q.Q_EXPIRATION')->whereRaw("q.Q_EXPIRATION >= {$today}")->whereRaw("q.Q_EXPIRATION <= {$in90}"),
                            default => $q->where(fn ($w) => $w->whereNull('q.Q_EXPIRATION')->orWhereRaw("q.Q_EXPIRATION >= {$today}")),
                        }],
                ],
            ],

            // ── Formations suivies ────────────────────────────────────────────
            'formations' => [
                'base' => fn () => DB::table('personnel_formation as pf')->join('pompier as p', 'p.P_ID', '=', 'pf.P_ID')->join('poste as ps', 'ps.PS_ID', '=', 'pf.PS_ID')
                    ->leftJoin('type_formation as tf', 'tf.TF_CODE', '=', 'pf.TF_CODE')->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION'),
                'sections' => ['personne' => 'p.P_SECTION'],
                'date' => 'pf.PF_DATE',
                'columns' => [
                    'date' => $col('reports.col.date', 'pf.PF_DATE', 'date'),
                    'annee' => $col('reports.col.year', $year('pf.PF_DATE'), 'text', true),
                    'personne' => $col('reports.col.person', $name, 'text', true),
                    'section' => $col('reports.col.section', $section, 'text', true),
                    'competence' => $col('reports.col.competence', 'ps.TYPE', 'text', true),
                    'type_formation' => $col('reports.col.training_type', 'tf.TF_LIBELLE', 'text', true),
                    'diplome' => $col('reports.col.diploma', 'pf.PF_DIPLOME'),
                    'lieu' => $col('reports.col.place', 'pf.PF_LIEU', 'text', true),
                    'responsable' => $col('reports.col.responsable', 'pf.PF_RESPONSABLE', 'text', true),
                    'admis' => $col('reports.col.passed', 'pf.PF_ADMIS', 'bool', true),
                ],
                'default' => ['date', 'personne', 'competence', 'type_formation', 'diplome'],
                'filters' => [
                    'competence' => ['label' => 'reports.col.competence', 'type' => 'select', 'options' => $options('poste', 'PS_ID', 'TYPE'),
                        'apply' => fn (Builder $q, string $v) => $q->where('pf.PS_ID', (int) $v)],
                    'type_formation' => ['label' => 'reports.col.training_type', 'type' => 'select', 'options' => $options('type_formation', 'TF_CODE', 'TF_LIBELLE'),
                        'apply' => fn (Builder $q, string $v) => $q->where('pf.TF_CODE', $v)],
                ],
            ],

            // ── Véhicules ─────────────────────────────────────────────────────
            'vehicules' => [
                'base' => fn () => DB::table('vehicule as v')->leftJoin('type_vehicule as tv', 'tv.TV_CODE', '=', 'v.TV_CODE')
                    ->leftJoin('vehicule_position as vp', 'vp.VP_ID', '=', 'v.VP_ID')->leftJoin('section as s', 's.S_ID', '=', 'v.S_ID'),
                'sections' => ['vehicule' => 'v.S_ID'],
                'date' => null,
                'columns' => [
                    'indicatif' => $col('reports.col.callsign', 'v.V_INDICATIF'),
                    'immatriculation' => $col('reports.col.registration', 'v.V_IMMATRICULATION'),
                    'type' => $col('reports.col.vehicle_type', 'tv.TV_LIBELLE', 'text', true),
                    'modele' => $col('reports.col.model', 'v.V_MODELE', 'text', true),
                    'annee' => $col('reports.col.vehicle_year', 'v.V_ANNEE', 'text', true),
                    'section' => $col('reports.col.section', $section, 'text', true),
                    'position' => $col('reports.col.position', 'vp.VP_LIBELLE', 'text', true),
                    'operationnel' => $col('reports.col.operational', 'vp.VP_OPERATIONNEL', 'bool', true),
                    'km' => $col('reports.col.km', 'COALESCE(v.V_KM, 0)', 'int', false, true),
                    'ct' => $col('reports.col.inspection', 'v.V_CT_DATE', 'date'),
                    'assurance' => $col('reports.col.insurance', 'v.V_ASS_DATE', 'date'),
                    'revision' => $col('reports.col.service', 'v.V_REV_DATE', 'date'),
                ],
                'default' => ['indicatif', 'immatriculation', 'type', 'section', 'position', 'ct'],
                'filters' => [
                    'type' => ['label' => 'reports.col.vehicle_type', 'type' => 'select', 'options' => $options('type_vehicule', 'TV_CODE', 'TV_LIBELLE'),
                        'apply' => fn (Builder $q, string $v) => $q->where('v.TV_CODE', $v)],
                    'position' => ['label' => 'reports.col.position', 'type' => 'select', 'options' => $options('vehicule_position', 'VP_ID', 'VP_LIBELLE'),
                        'apply' => fn (Builder $q, string $v) => $q->where('v.VP_ID', (int) $v)],
                ],
            ],

            // ── Matériel ──────────────────────────────────────────────────────
            'materiel' => [
                'base' => fn () => DB::table('materiel as m')->leftJoin('type_materiel as tm', 'tm.TM_ID', '=', 'm.TM_ID')
                    ->leftJoin('categorie_materiel as cm', 'cm.TM_USAGE', '=', 'tm.TM_USAGE')
                    ->leftJoin('vehicule_position as vp', 'vp.VP_ID', '=', 'm.VP_ID')->leftJoin('section as s', 's.S_ID', '=', 'm.S_ID'),
                'sections' => ['materiel' => 'm.S_ID'],
                'date' => null,
                'columns' => [
                    'type' => $col('reports.col.equipment_type', 'tm.TM_DESCRIPTION', 'text', true),
                    'categorie' => $col('reports.col.category', 'cm.CM_DESCRIPTION', 'text', true),
                    'modele' => $col('reports.col.model', 'm.MA_MODELE', 'text', true),
                    'serie' => $col('reports.col.serial', 'm.MA_NUMERO_SERIE'),
                    'quantite' => $col('reports.col.quantity', 'COALESCE(m.MA_NB, 1)', 'int', false, true),
                    'stockage' => $col('reports.col.storage', 'm.MA_LIEU_STOCKAGE', 'text', true),
                    'section' => $col('reports.col.section', $section, 'text', true),
                    'position' => $col('reports.col.position', 'vp.VP_LIBELLE', 'text', true),
                    'revision' => $col('reports.col.service', 'm.MA_REV_DATE', 'date'),
                ],
                'default' => ['type', 'categorie', 'quantite', 'section', 'stockage'],
                'filters' => [
                    'categorie' => ['label' => 'reports.col.category', 'type' => 'select', 'options' => $options('categorie_materiel', 'TM_USAGE', 'CM_DESCRIPTION'),
                        'apply' => fn (Builder $q, string $v) => $q->where('tm.TM_USAGE', $v)],
                ],
            ],

            // ── Clients ───────────────────────────────────────────────────────
            'clients' => [
                'feature' => 'client',
                'base' => fn () => DB::table('company as c')->leftJoin('type_company as tc', 'tc.TC_CODE', '=', 'c.TC_CODE')
                    ->leftJoin('section as s', 's.S_ID', '=', 'c.S_ID')->where('c.C_ID', '>', 0),
                'sections' => ['client' => 'c.S_ID'],
                'date' => 'c.C_CREATE_DATE',
                'columns' => [
                    'nom' => $col('reports.col.client', 'c.C_NAME'),
                    'type' => $col('reports.col.client_type', 'tc.TC_LIBELLE', 'text', true),
                    'section' => $col('reports.col.section', $section, 'text', true),
                    'contact' => $col('reports.col.contact', 'c.C_CONTACT_NAME'),
                    'adresse' => $col('reports.col.address', 'c.C_ADDRESS'),
                    'code_postal' => $col('reports.col.zip', 'c.C_ZIP_CODE', 'text', true),
                    'ville' => $col('reports.col.city', 'c.C_CITY', 'text', true),
                    'email' => $col('reports.col.email', 'c.C_EMAIL'),
                    'telephone' => $col('reports.col.phone', 'c.C_PHONE'),
                    'siret' => $col('reports.col.siret', 'c.C_SIRET'),
                ],
                'default' => ['nom', 'type', 'ville', 'contact', 'email', 'telephone'],
                'filters' => [
                    'type' => ['label' => 'reports.col.client_type', 'type' => 'select', 'options' => $options('type_company', 'TC_CODE', 'TC_LIBELLE'),
                        'apply' => fn (Builder $q, string $v) => $q->where('c.TC_CODE', $v)],
                ],
            ],

            // ── Sections ──────────────────────────────────────────────────────
            'sections' => [
                'base' => fn () => DB::table('section as s')->leftJoin('section as sp', 'sp.S_ID', '=', 's.S_PARENT')
                    ->leftJoinSub(DB::table('pompier')->where('P_OLD_MEMBER', 0)->groupBy('P_SECTION')->select('P_SECTION', DB::raw('COUNT(*) as n')), 'pm', 'pm.P_SECTION', '=', 's.S_ID'),
                'sections' => ['section' => 's.S_ID'],
                'date' => null,
                'columns' => [
                    'code' => $col('reports.col.code', 's.S_CODE'),
                    'nom' => $col('reports.col.name_section', 's.S_DESCRIPTION'),
                    'parent' => $col('reports.col.parent', 'sp.S_CODE', 'text', true),
                    'adresse' => $col('reports.col.address', 's.S_ADDRESS'),
                    'code_postal' => $col('reports.col.zip', 's.S_ZIP_CODE', 'text', true),
                    'ville' => $col('reports.col.city', 's.S_CITY', 'text', true),
                    'email' => $col('reports.col.email', 's.S_EMAIL'),
                    'telephone' => $col('reports.col.phone', 's.S_PHONE'),
                    'membres' => $col('reports.col.members', 'COALESCE(pm.n, 0)', 'int', false, true),
                ],
                'default' => ['code', 'nom', 'parent', 'ville', 'membres'],
                'filters' => [],
            ],
        ];
    }
}
