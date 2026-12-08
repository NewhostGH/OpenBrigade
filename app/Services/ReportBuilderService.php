<?php

// project: OpenBrigade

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
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Statistiques ▸ Reporting (#38): runs a report definition built by the user
 * (subject, columns, filters, grouping) against the whitelisted subjects of
 * ReportCatalogue, scoped to the sections the user sees; saved reports live in
 * ob_report.
 *
 * Definition: subject, columns[], group[] (≤ 2), sums[], filters{section, sub,
 * from, to, scope, <subject filters>}, sort, dir.
 */
class ReportBuilderService
{
    public const MAX_ROWS = 5000;

    public const MAX_GROUPS = 2;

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
     * @return array{subject: string, columns: list<string>, group: list<string>, sums: list<string>, filters: array<string, string>, sort: ?string, dir: string}
     */
    public function normalize(array $input): array
    {
        $subjects = $this->subjects();
        $key = isset($input['subject'], $subjects[$input['subject']]) ? (string) $input['subject'] : (string) array_key_first($subjects);
        $s = $subjects[$key];
        $columns = array_values(array_intersect(array_map('strval', (array) ($input['columns'] ?? [])), array_keys($s['columns'])));
        $groupable = array_keys(array_filter($s['columns'], fn ($c) => $c['group']));
        $summable = array_keys(array_filter($s['columns'], fn ($c) => $c['sum']));
        $group = array_slice(array_values(array_unique(array_intersect(array_filter(array_map('strval', (array) ($input['group'] ?? []))), $groupable))), 0, self::MAX_GROUPS);
        $sums = array_values(array_intersect(array_map('strval', (array) ($input['sums'] ?? [])), $summable));

        $raw = (array) ($input['filters'] ?? []);
        $filters = [];
        foreach ($s['filters'] as $name => $f) {
            $allowed = ($f['options'])();
            $value = isset($raw[$name]) && $raw[$name] !== '' ? (string) $raw[$name] : '';
            if ($value === '' || ! array_key_exists($value, $allowed)) {
                $value = (string) ($f['default'] ?? ''); // unknown values fall back to the default
            }
            if ($value !== '' && array_key_exists($value, $allowed)) {
                $filters[$name] = $value;
            }
        }
        foreach (['from', 'to'] as $d) {
            if ($s['date'] !== null && is_string($raw[$d] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw[$d]) === 1) {
                $filters[$d] = $raw[$d];
            }
        }
        if (! empty($raw['section'])) {
            $filters['section'] = (string) (int) $raw['section'];
            $filters['sub'] = ! empty($raw['sub']) ? '1' : '0';
        }
        $scopes = array_keys($s['sections']);
        $filters['scope'] = in_array($raw['scope'] ?? null, $scopes, true) ? (string) $raw['scope'] : $scopes[0];

        $sortable = $group !== [] ? array_merge($group, ['_count'], $sums) : $columns;
        $sort = in_array($input['sort'] ?? null, $sortable, true) ? (string) $input['sort'] : null;

        return [
            'subject' => $key,
            'columns' => $columns !== [] ? $columns : $s['default'],
            'group' => $group,
            'sums' => $sums,
            'filters' => $filters,
            'sort' => $sort,
            'dir' => ($input['dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc',
        ];
    }

    /**
     * @param  array{subject: string, columns: list<string>, group: list<string>, sums: list<string>, filters: array<string, string>, sort: ?string, dir: string}  $def
     * @return array{columns: list<array{key: string, label: string, type: string}>, rows: list<array<string, mixed>>, totals: array<string, float|int>, truncated: bool}
     */
    public function run(array $def): array
    {
        $s = $this->subjects()[$def['subject']];
        $q = ($s['base'])();
        $this->scopeSections($q, $s['sections'][$def['filters']['scope']], $def['filters']);
        if ($s['date'] !== null) {
            if (isset($def['filters']['from'])) {
                $q->where($s['date'], '>=', $def['filters']['from']);
            }
            if (isset($def['filters']['to'])) {
                $q->where($s['date'], '<=', $def['filters']['to'].' 23:59:59');
            }
        }
        foreach ($s['filters'] as $name => $f) {
            if (isset($def['filters'][$name])) {
                ($f['apply'])($q, $def['filters'][$name]);
            }
        }

        $meta = [];
        if ($def['group'] !== []) {
            foreach ($def['group'] as $g) {
                $q->addSelect(DB::raw($s['columns'][$g]['expr'].' as '.$g))->groupBy(DB::raw($s['columns'][$g]['expr']));
                $meta[] = ['key' => $g, 'label' => __($s['columns'][$g]['label']), 'type' => $s['columns'][$g]['type']];
            }
            $q->addSelect(DB::raw('COUNT(*) as _count'));
            $meta[] = ['key' => '_count', 'label' => __('reports.count'), 'type' => 'int'];
            foreach ($def['sums'] as $c) {
                $q->addSelect(DB::raw('SUM('.$s['columns'][$c]['expr'].') as '.$c));
                $meta[] = ['key' => $c, 'label' => __($s['columns'][$c]['label']), 'type' => $s['columns'][$c]['type']];
            }
            $q->orderBy($def['sort'] ?? $def['group'][0], $def['dir']);
        } else {
            foreach ($def['columns'] as $c) {
                $q->addSelect(DB::raw($s['columns'][$c]['expr'].' as '.$c));
                $meta[] = ['key' => $c, 'label' => __($s['columns'][$c]['label']), 'type' => $s['columns'][$c]['type']];
            }
            $q->orderBy($def['sort'] ?? $def['columns'][0], $def['dir']);
        }

        $rows = $q->limit(self::MAX_ROWS + 1)->get()->map(fn ($r) => (array) $r)->all();
        $truncated = count($rows) > self::MAX_ROWS;
        $rows = array_slice($rows, 0, self::MAX_ROWS);

        $totals = [];
        foreach ($meta as $m) {
            if ($m['key'] === '_count' || in_array($m['key'], $def['sums'], true) || ($def['group'] === [] && ($s['columns'][$m['key']]['sum'] ?? false))) {
                $totals[$m['key']] = array_sum(array_map(fn ($r) => (float) ($r[$m['key']] ?? 0), $rows));
            }
        }

        return ['columns' => $meta, 'rows' => $rows, 'totals' => $totals, 'truncated' => $truncated];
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

    /** @param  array<string, string>  $filters */
    private function scopeSections(Builder $q, string $column, array $filters): void
    {
        $visible = $this->scope->visibleSectionIds();
        $chosen = isset($filters['section']) ? (int) $filters['section'] : null;
        $ids = $chosen === null ? $visible : (($filters['sub'] ?? '0') === '1' ? $this->scope->descendantIds($chosen) : [$chosen]);
        if ($visible !== null && $ids !== null) {
            $ids = array_values(array_intersect($ids, $visible));
        }
        if ($ids !== null) {
            $q->whereIn($column, $ids === [] ? [-1] : $ids);
        }
    }
}
