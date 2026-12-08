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

use App\Models\User;
use App\Support\Audit;
use App\Support\Reports\ReportCatalogue;
use App\Support\Reports\ReportVocabulary;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Statistiques ▸ Rapports (#38, H8): runs a report definition composed by the user (Grafana's
 * query editor in plain French) against the whitelisted subjects of ReportCatalogue, scoped to
 * the sections the user sees; saved reports live in ob_report.
 *
 * The user never writes SQL. A definition is JSON (version 2): subject, fields[{col, agg,
 * label}], filters[{col, agg, op, value, value2, or}], group[{col, by}], sort[{key, dir}],
 * limit, panel, options{<subject presets>}, from, to, section, sub, scope. Every column,
 * calculation and operator is looked up in the catalogue and ReportVocabulary; values are bound.
 * Result keys are `g<i>` (a grouping) and `f<i>` (a field), never names typed by the user.
 */
class ReportBuilderService
{
    public const MAX_ROWS = 5000;

    public const DEFAULT_LIMIT = 100;

    public const MAX_FIELDS = 30;

    public const MAX_FILTERS = 30;

    public const MAX_GROUPS = 10;

    public const MAX_SORTS = 5;

    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly FeatureService $features,
    ) {}

    /** Subjects available on this install. @return array<string, array<string, mixed>> */
    public function subjects(): array
    {
        return array_filter(ReportCatalogue::subjects(), fn (array $s) => ! isset($s['feature']) || $this->features->isEnabled($s['feature']));
    }

    /**
     * Keep only what the subject allows; fill the defaults.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function normalize(array $input): array
    {
        $subjects = $this->subjects();
        $key = isset($input['subject'], $subjects[$input['subject']]) ? (string) $input['subject'] : (string) array_key_first($subjects);
        $s = $subjects[$key];
        $columns = $s['columns'];

        $fields = [];
        foreach (array_slice(array_values((array) ($input['fields'] ?? [])), 0, self::MAX_FIELDS) as $f) {
            $col = is_array($f) ? (string) ($f['col'] ?? '') : '';
            if ($col !== ReportVocabulary::ROWS && ! isset($columns[$col])) {
                continue;
            }
            $agg = (string) ($f['agg'] ?? 'value');
            if ($col === ReportVocabulary::ROWS) {
                $agg = 'count';
            } elseif (! in_array($agg, ReportVocabulary::aggs($columns[$col]['type']), true)) {
                $agg = 'value';
            }
            $fields[] = ['col' => $col, 'agg' => $agg, 'label' => $this->cleanLabel($f['label'] ?? '')];
        }
        if ($fields === []) {
            $fields = array_map(fn (string $c) => ['col' => $c, 'agg' => 'value', 'label' => ''], $s['default']);
        }

        $group = [];
        foreach (array_slice(array_values((array) ($input['group'] ?? [])), 0, self::MAX_GROUPS) as $g) {
            $col = is_array($g) ? (string) ($g['col'] ?? '') : (string) $g;
            if (! isset($columns[$col])) {
                continue;
            }
            $by = is_array($g) ? (string) ($g['by'] ?? '') : '';
            $group[] = ['col' => $col, 'by' => $columns[$col]['type'] === 'date' && in_array($by, ReportVocabulary::BY, true) ? $by : ''];
        }
        if ($group !== []) {
            // With a grouping the rows are the groups: a plain field would split them again.
            $fields = array_values(array_filter($fields, fn (array $f) => $f['agg'] !== 'value'));
        }
        if ($group !== [] && ! $this->aggregated($fields)) {
            $fields[] = ['col' => ReportVocabulary::ROWS, 'agg' => 'count', 'label' => ''];
        }

        $filters = [];
        foreach (array_slice(array_values((array) ($input['filters'] ?? [])), 0, self::MAX_FILTERS) as $f) {
            if (! is_array($f) || ! ($clean = $this->cleanFilter($f, $columns))) {
                continue;
            }
            $filters[] = $clean;
        }

        $rawOptions = (array) ($input['options'] ?? []);
        $options = [];
        foreach ($s['filters'] as $name => $f) {
            $allowed = ($f['options'])();
            $value = isset($rawOptions[$name]) && $rawOptions[$name] !== '' ? (string) $rawOptions[$name] : '';
            if ($value === '' || ! array_key_exists($value, $allowed)) {
                $value = (string) ($f['default'] ?? ''); // unknown values fall back to the default
            }
            if ($value !== '' && array_key_exists($value, $allowed)) {
                $options[$name] = $value;
            }
        }

        $def = [
            'version' => ReportVocabulary::VERSION,
            'subject' => $key,
            'fields' => $fields,
            'filters' => $filters,
            'group' => $group,
            'sort' => [],
            'limit' => min(self::MAX_ROWS, max(1, (int) ($input['limit'] ?? self::DEFAULT_LIMIT))),
            'panel' => in_array($input['panel'] ?? null, ReportVocabulary::PANELS, true) ? (string) $input['panel'] : 'table',
            'options' => $options,
        ];
        foreach (['from', 'to'] as $d) {
            if ($s['date'] !== null && is_string($input[$d] ?? null) && $this->isDate($input[$d])) {
                $def[$d] = $input[$d];
            }
        }
        if (! empty($input['section'])) {
            $def['section'] = (string) (int) $input['section'];
            $def['sub'] = ! empty($input['sub']) ? '1' : '0';
        }
        $scopes = array_keys($s['sections']);
        $def['scope'] = in_array($input['scope'] ?? null, $scopes, true) ? (string) $input['scope'] : $scopes[0];

        $keys = array_column($this->plan($def), 'key');
        foreach (array_slice(array_values((array) ($input['sort'] ?? [])), 0, self::MAX_SORTS) as $o) {
            $sortKey = is_array($o) ? (string) ($o['key'] ?? '') : '';
            if (in_array($sortKey, $keys, true) && ! in_array($sortKey, array_column($def['sort'], 'key'), true)) {
                $def['sort'][] = ['key' => $sortKey, 'dir' => ($o['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc'];
            }
        }

        return $def;
    }

    /**
     * The columns of the result, in order: the groupings (`g<i>`), then the fields (`f<i>`).
     * `expr` is the SQL of the cell, `group` the expression it is grouped by (null: not grouped).
     *
     * @param  array<string, mixed>  $def  a normalized definition
     * @return list<array{key: string, expr: string, group: ?string, label: string, type: string, agg: string, col: string}>
     */
    public function plan(array $def): array
    {
        $columns = $this->subjects()[$def['subject']]['columns'];
        $aggregated = $def['group'] !== [] || $this->aggregated($def['fields']);
        $plan = [];
        foreach ($def['group'] as $i => $g) {
            $c = $columns[$g['col']];
            $expr = $g['by'] !== '' ? $this->dateBucket($c['expr'], $g['by']) : $c['expr'];
            $label = __($c['label']).($g['by'] !== '' ? ' ('.__('reports.by.'.$g['by']).')' : '');
            $plan[] = ['key' => 'g'.$i, 'expr' => $expr, 'group' => $expr, 'label' => $label, 'type' => $g['by'] !== '' ? 'text' : $c['type'], 'agg' => 'value', 'col' => $g['col']];
        }
        foreach ($def['fields'] as $i => $f) {
            $c = $f['col'] === ReportVocabulary::ROWS ? null : $columns[$f['col']];
            $type = $c['type'] ?? 'int';
            $expr = $this->aggregate($f['agg'], $c['expr'] ?? '*');
            $name = $c === null ? __('reports.count_rows') : __($c['label']);
            $plan[] = [
                'key' => 'f'.$i, 'expr' => $expr, 'group' => $aggregated && $f['agg'] === 'value' ? $expr : null,
                'label' => $f['label'] !== '' ? $f['label'] : ($f['agg'] === 'value' || $c === null ? $name : $name.' ('.__('reports.agg_short.'.$f['agg']).')'),
                'type' => ReportVocabulary::resultType($f['agg'], $type), 'agg' => $f['agg'], 'col' => $f['col'],
            ];
        }

        return $plan;
    }

    /** @param  array<string, mixed>  $def */
    private function query(array $def): Builder
    {
        $s = $this->subjects()[$def['subject']];
        $columns = $s['columns'];
        $q = ($s['base'])();
        $this->scopeSections($q, $s['sections'][$def['scope']], $def);
        if ($s['date'] !== null) {
            if (isset($def['from'])) {
                $q->where($s['date'], '>=', $def['from']);
            }
            if (isset($def['to'])) {
                $q->where($s['date'], '<=', $def['to'].' 23:59:59');
            }
        }
        foreach ($s['filters'] as $name => $f) {
            if (isset($def['options'][$name])) {
                ($f['apply'])($q, $def['options'][$name]);
            }
        }

        // Filters are ANDed; a filter marked « ou » joins the one before it in an OR group.
        $groups = [];
        foreach ($def['filters'] as $f) {
            $c = $f['col'] === ReportVocabulary::ROWS ? null : $columns[$f['col']];
            $expr = $this->aggregate($f['agg'], $c['expr'] ?? '*');
            $condition = $this->condition($expr, ReportVocabulary::resultType($f['agg'], $c['type'] ?? 'int'), $f['op'], $f['value'], $f['value2']);
            if ($condition === null) {
                continue;
            }
            if ($f['agg'] !== 'value') {
                $q->havingRaw($condition[0], $condition[1]);
            } elseif ($f['or'] && $groups !== []) {
                $groups[array_key_last($groups)][] = $condition;
            } else {
                $groups[] = [$condition];
            }
        }
        foreach ($groups as $group) {
            $sql = implode(' OR ', array_column($group, 0));
            $q->whereRaw(count($group) > 1 ? "({$sql})" : $sql, array_merge(...array_column($group, 1)));
        }

        foreach ($this->plan($def) as $p) {
            $q->selectRaw($p['expr'].' as '.$p['key']);
            if ($p['group'] !== null) {
                $q->groupBy($p['key']); // by alias: the same expression selected twice stays valid on MariaDB
            }
        }
        $sort = $def['sort'] !== [] ? $def['sort'] : [['key' => $this->plan($def)[0]['key'], 'dir' => 'asc']];
        foreach ($sort as $o) {
            $q->orderBy($o['key'], $o['dir']);
        }

        return $q;
    }

    /**
     * @param  array<string, mixed>  $def  a normalized definition
     * @return array{columns: list<array{key: string, label: string, type: string}>, rows: list<array<string, mixed>>, totals: array<string, float|int>, truncated: bool}
     */
    public function run(array $def): array
    {
        $plan = $this->plan($def);
        $rows = $this->query($def)->limit($def['limit'] + 1)->get()->map(fn ($r) => (array) $r)->all();
        $truncated = count($rows) > $def['limit'];
        $rows = array_slice($rows, 0, $def['limit']);

        $columns = $this->subjects()[$def['subject']]['columns'];
        $aggregated = $def['group'] !== [] || $this->aggregated($def['fields']);
        $meta = [];
        $totals = [];
        foreach ($plan as $p) {
            $meta[] = ['key' => $p['key'], 'label' => $p['label'], 'type' => $p['type']];
            $summable = in_array($p['agg'], ['count', 'sum'], true) || (! $aggregated && $p['agg'] === 'value' && ($columns[$p['col']]['sum'] ?? false));
            if ($summable && $p['key'][0] === 'f') {
                $totals[$p['key']] = array_sum(array_map(fn ($r) => (float) ($r[$p['key']] ?? 0), $rows));
            }
        }

        return ['columns' => $meta, 'rows' => $rows, 'totals' => $totals, 'truncated' => $truncated];
    }

    /**
     * The query that will run, as a volunteer can read it: the French names as aliases, the
     * values inlined. For understanding only: it is never executed from this text.
     *
     * @param  array<string, mixed>  $def  a normalized definition
     */
    public function sql(array $def): string
    {
        $q = $this->query($def)->limit($def['limit']);
        $i = -1;
        $bindings = $q->getBindings();
        $sql = str_replace(['`', '"'], '', $q->toSql());
        $sql = (string) preg_replace_callback('/\?/', function () use (&$i, $bindings) {
            $v = $bindings[++$i] ?? '';

            return is_int($v) || is_float($v) ? (string) $v : "'".str_replace("'", "''", (string) $v)."'";
        }, $sql);
        $labels = [];
        foreach ($this->plan($def) as $p) {
            $labels[$p['key']] = '« '.str_replace(['«', '»'], '', $p['label']).' »';
        }
        $sql = (string) preg_replace_callback('/\b([fg]\d+)\b/', fn ($m) => $labels[$m[1]] ?? $m[1], $sql);

        return (string) preg_replace('/ (from|left join|inner join|where|group by|having|order by|limit) /i', "\n$1 ", $sql);
    }

    /**
     * What the panels other than the table draw: labels (the non-numeric columns of a row,
     * joined) and the values of the first numeric column.
     *
     * @param  array{columns: list<array{key: string, label: string, type: string}>, rows: list<array<string, mixed>>, totals: array<string, float|int>, truncated: bool}  $result
     * @return array{label: string, labels: list<string>, values: list<float>, total: float}|null
     */
    public function chart(array $result): ?array
    {
        $numeric = array_values(array_filter($result['columns'], fn ($c) => in_array($c['type'], ['int', 'number'], true)));
        if ($numeric === [] || $result['rows'] === []) {
            return null;
        }
        $value = $numeric[0];
        $names = array_values(array_filter($result['columns'], fn ($c) => $c['key'] !== $value['key'] && ! in_array($c['type'], ['int', 'number'], true)));
        $labels = [];
        $values = [];
        foreach (array_slice($result['rows'], 0, 60) as $row) {
            $labels[] = $names === [] ? $value['label'] : implode(' · ', array_map(fn ($c) => $this->format($row[$c['key']] ?? null, $c['type']), $names));
            $values[] = (float) ($row[$value['key']] ?? 0);
        }

        return ['label' => $value['label'], 'labels' => $labels, 'values' => $values, 'total' => array_sum($values)];
    }

    /** Display value of a cell. */
    public function format(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match ($type) {
            'date' => Carbon::parse((string) $value)->format('d/m/Y'),
            'bool' => (int) $value === 1 ? __('reports.value.yes') : __('reports.value.no'),
            'number' => number_format((float) $value, (float) $value == floor((float) $value) ? 0 : 1, ',', ' '),
            'int' => (string) (int) $value,
            default => (string) $value,
        };
    }

    // ── Pieces of SQL: fixed shapes around catalogue expressions ─────────────

    /** @param  list<array{agg: string}>  $fields */
    private function aggregated(array $fields): bool
    {
        return array_filter($fields, fn (array $f) => $f['agg'] !== 'value') !== [];
    }

    private function aggregate(string $agg, string $expr): string
    {
        return match ($agg) {
            'count' => $expr === '*' ? 'COUNT(*)' : "COUNT({$expr})",
            'sum' => "SUM({$expr})",
            'avg' => "AVG({$expr})",
            'min' => "MIN({$expr})",
            'max' => "MAX({$expr})",
            'distinct' => "COUNT(DISTINCT {$expr})",
            default => $expr,
        };
    }

    private function dateBucket(string $expr, string $by): string
    {
        $format = ['day' => '%Y-%m-%d', 'month' => '%Y-%m', 'year' => '%Y'][$by];

        return DB::getDriverName() === 'sqlite' ? "strftime('{$format}', {$expr})" : "DATE_FORMAT({$expr}, '{$format}')";
    }

    /**
     * One filter as SQL with bound values, or null when the operator does not fit the type or
     * the value does not parse (the filter is then left out, never passed on).
     *
     * @return array{0: string, 1: list<mixed>}|null
     */
    private function condition(string $expr, string $type, string $op, string $v, string $v2): ?array
    {
        if (! in_array($op, ReportVocabulary::ops($type), true)) {
            return null;
        }
        $isText = ! in_array($type, ['int', 'number', 'date', 'bool'], true);
        $blank = $isText ? "({$expr} IS NULL OR {$expr} = '')" : "{$expr} IS NULL";

        switch ($op) {
            case 'empty':
                return [$blank, []];
            case 'filled':
                return ['NOT '.$blank, []];
            case 'yes':
                return ["{$expr} = 1", []];
            case 'no':
                return ["({$expr} = 0 OR {$expr} IS NULL)", []];
            case 'is':
            case 'not':
                if ($v === '') {
                    return null;
                }

                return $op === 'is' ? ["LOWER({$expr}) = ?", [mb_strtolower($v)]] : ["({$expr} IS NULL OR LOWER({$expr}) <> ?)", [mb_strtolower($v)]];
            case 'contains':
            case 'starts':
                if ($v === '') {
                    return null;
                }
                $like = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($v));

                return ["LOWER({$expr}) LIKE ? ESCAPE '!'", [$op === 'contains' ? "%{$like}%" : "{$like}%"]];
            case 'in':
                $list = array_slice(array_values(array_filter(array_map(fn ($x) => mb_strtolower(trim($x)), explode(',', $v)), fn ($x) => $x !== '')), 0, 50);

                return $list === [] ? null : ['LOWER('.$expr.') IN ('.implode(',', array_fill(0, count($list), '?')).')', $list];
        }

        if ($type === 'date') {
            return $this->dateCondition($expr, $op, $v, $v2);
        }
        if (! is_numeric($v)) {
            return null;
        }
        $n = $v + 0;
        $sql = ['eq' => '=', 'ne' => '<>', 'gt' => '>', 'gte' => '>=', 'lt' => '<', 'lte' => '<='];
        if ($op === 'between') {
            return is_numeric($v2) ? ["{$expr} BETWEEN ? AND ?", [$n, $v2 + 0]] : null;
        }

        return isset($sql[$op]) ? ["{$expr} {$sql[$op]} ?", [$n]] : null;
    }

    /** @return array{0: string, 1: list<string>}|null */
    private function dateCondition(string $expr, string $op, string $v, string $v2): ?array
    {
        $today = CarbonImmutable::today();
        $day = fn (string $d) => CarbonImmutable::parse($d);
        $between = fn (CarbonImmutable $a, CarbonImmutable $b) => ["({$expr} >= ? AND {$expr} < ?)", [$a->toDateString(), $b->addDay()->toDateString()]];

        switch ($op) {
            case 'last_days':
                $n = (int) $v;

                return $n >= 1 && $n <= 3650 ? $between($today->subDays($n - 1), $today) : null;
            case 'this_month':
                return $between($today->startOfMonth(), $today->endOfMonth());
            case 'this_year':
                return $between($today->startOfYear(), $today->endOfYear());
        }
        if (! $this->isDate($v)) {
            return null;
        }
        $a = $day($v);

        return match ($op) {
            'eq' => $between($a, $a),
            'ne' => ["({$expr} < ? OR {$expr} >= ?)", [$a->toDateString(), $a->addDay()->toDateString()]],
            'gt' => ["{$expr} >= ?", [$a->addDay()->toDateString()]],
            'gte' => ["{$expr} >= ?", [$a->toDateString()]],
            'lt' => ["{$expr} < ?", [$a->toDateString()]],
            'lte' => ["{$expr} < ?", [$a->addDay()->toDateString()]],
            'between' => $this->isDate($v2) ? $between($a, $day($v2)) : null,
            default => null,
        };
    }

    private function isDate(string $v): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) !== 1) {
            return false;
        }
        $d = Carbon::createFromFormat('!Y-m-d', $v);

        return $d !== null && $d->format('Y-m-d') === $v;
    }

    private function cleanLabel(mixed $label): string
    {
        return is_string($label) ? mb_substr(trim(strip_tags($label)), 0, 60) : '';
    }

    /**
     * @param  array<string, mixed>  $f
     * @param  array<string, array<string, mixed>>  $columns
     * @return array<string, mixed>|null
     */
    private function cleanFilter(array $f, array $columns): ?array
    {
        $col = (string) ($f['col'] ?? '');
        if ($col !== ReportVocabulary::ROWS && ! isset($columns[$col])) {
            return null;
        }
        $type = $columns[$col]['type'] ?? 'int';
        $agg = (string) ($f['agg'] ?? 'value');
        if ($col === ReportVocabulary::ROWS) {
            $agg = 'count';
        } elseif (! in_array($agg, ReportVocabulary::aggs($type), true)) {
            $agg = 'value';
        }
        $resultType = ReportVocabulary::resultType($agg, $type);
        $op = (string) ($f['op'] ?? '');
        if (! in_array($op, ReportVocabulary::ops($resultType), true)) {
            return null;
        }
        $value = in_array($op, ReportVocabulary::valueless(), true) ? '' : mb_substr(trim((string) ($f['value'] ?? '')), 0, 500);
        $value2 = $op === 'between' ? mb_substr(trim((string) ($f['value2'] ?? '')), 0, 100) : '';
        if ($this->condition('x', $resultType, $op, $value, $value2) === null) {
            return null; // a value that does not parse for its type: the filter is not kept
        }

        return ['col' => $col, 'agg' => $agg, 'op' => $op, 'value' => $value, 'value2' => $value2, 'or' => ! empty($f['or'])];
    }

    /**
     * Export columns for TableExportService.
     *
     * @param  list<array{key: string, label: string, type: string}>  $columns
     * @return list<array{0: string, 1: callable(array<string, mixed>): mixed}>
     */
    public function exportColumns(array $columns): array
    {
        return array_map(fn ($c) => [$c['label'], fn (array $row) => in_array($c['type'], ['int', 'number'], true)
            ? ($row[$c['key']] === null ? '' : round((float) $row[$c['key']], 2))
            : $this->format($row[$c['key']] ?? null, $c['type'])], $columns);
    }

    /**
     * The filing cabinet: one drawer per theme with its available subjects
     * and the reports the user may open, by subject.
     *
     * @return array<string, array{subjects: list<string>, reports: array<string, list<stdClass>>, count: int}>
     */
    public function drawers(User $user): array
    {
        $subjects = $this->subjects();
        $saved = $this->saved($user)->groupBy('subject');
        $placed = array_merge(...array_values(ReportCatalogue::DRAWERS));
        $themes = ReportCatalogue::DRAWERS;
        // A subject added to the catalogue without a drawer still shows, in the last one.
        $themes[array_key_last($themes)] = [...$themes[array_key_last($themes)], ...array_diff(array_keys($subjects), $placed)];

        $drawers = [];
        foreach ($themes as $theme => $keys) {
            $keys = array_values(array_filter($keys, fn (string $k) => isset($subjects[$k])));
            if ($keys === []) {
                continue;
            }
            $reports = [];
            foreach ($keys as $k) {
                $reports[$k] = ($saved[$k] ?? collect())->values()->all();
            }
            $drawers[$theme] = ['subjects' => $keys, 'reports' => $reports, 'count' => array_sum(array_map('count', $reports))];
        }

        return $drawers;
    }

    /** The drawer a subject is filed in. */
    public function drawerOf(string $subject): string
    {
        foreach (ReportCatalogue::DRAWERS as $theme => $keys) {
            if (in_array($subject, $keys, true)) {
                return $theme;
            }
        }

        return (string) array_key_last(ReportCatalogue::DRAWERS);
    }

    // ── Saved reports ────────────────────────────────────────────────────────

    /** Own reports and the shared ones. @return \Illuminate\Support\Collection<int, stdClass> */
    public function saved(User $user): Collection
    {
        return DB::table('ob_report')->where(fn ($q) => $q->where('owner_id', $user->P_ID)->orWhere('shared', true))
            ->orderBy('name')->get()
            ->filter(fn ($r) => isset($this->subjects()[$r->subject]))
            ->values();
    }

    public function find(int $id, User $user): ?stdClass
    {
        $report = DB::table('ob_report')->where('id', $id)->first();

        return $report !== null && ((bool) $report->shared || (int) $report->owner_id === (int) $user->P_ID) ? $report : null;
    }

    /** Own reports; shared and predefined ones with permission 14. */
    public function canManage(stdClass $report, User $user): bool
    {
        return ($report->owner_id !== null && (int) $report->owner_id === (int) $user->P_ID) || $user->hasPermission(14);
    }

    /** @param  array<string, mixed>  $def */
    public function save(string $name, array $def, bool $shared, User $user, ?int $id = null): int
    {
        $values = ['name' => mb_substr($name, 0, 100), 'subject' => $def['subject'], 'definition' => json_encode($def, JSON_UNESCAPED_UNICODE),
            'shared' => $shared, 'updated_at' => now()];
        if ($id !== null) {
            DB::table('ob_report')->where('id', $id)->update($values);
        } else {
            $id = (int) DB::table('ob_report')->insertGetId($values + ['owner_id' => (int) $user->P_ID, 'created_at' => now()]);
        }
        Audit::activity('report.saved', ['report' => $id]);

        return $id;
    }

    public function delete(int $id): void
    {
        DB::table('ob_report')->where('id', $id)->delete();
    }

    /** @param  array<string, mixed>  $def */
    private function scopeSections(Builder $q, string $column, array $def): void
    {
        $visible = $this->scope->visibleSectionIds();
        $chosen = isset($def['section']) ? (int) $def['section'] : null;
        $ids = $chosen === null ? $visible : (($def['sub'] ?? '0') === '1' ? $this->scope->descendantIds($chosen) : [$chosen]);
        if ($visible !== null && $ids !== null) {
            $ids = array_values(array_intersect($ids, $visible));
        }
        if ($ids !== null) {
            $q->whereIn($column, $ids === [] ? [-1] : $ids);
        }
    }
}
