<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Read model of the organigramme: the active sections as a tree of index
 * cards (name, chief, member count). Sections only: roles and members are
 * on the section sheet.
 */
class OrganizationService
{
    /**
     * @param  int[]|null  $visibleSectionIds  null = every section; otherwise only these, a section
     *                                         whose parent is hidden becomes a root.
     * @return array<int,array{id:int,code:string,name:string,chief:string,count:int,children:array}>
     */
    public function orgTree(?array $visibleSectionIds = null): array
    {
        $sections = DB::table('section')
            ->where('S_INACTIVE', 0)
            ->when($visibleSectionIds !== null, fn ($q) => $q->whereIn('S_ID', $visibleSectionIds))
            ->orderBy('S_ORDER')
            ->orderBy('S_CODE')
            ->get(['S_ID', 'S_PARENT', 'S_CODE', 'S_DESCRIPTION']);

        $counts = DB::table('pompier')
            ->where('P_OLD_MEMBER', 0)
            ->where('GP_ID', '<>', -1)
            ->whereNull('P_FIN')
            ->groupBy('P_SECTION')
            ->select('P_SECTION', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'P_SECTION');

        // Rows come sorted by role order, so the first row met for a section is its chief.
        $chiefs = [];
        $rows = DB::table('ob_user_assignment as ua')
            ->join('pompier as p', 'ua.person_id', '=', 'p.P_ID')
            ->join('ob_group as g', 'ua.group_id', '=', 'g.id')
            ->where('g.kind', 'role')
            ->orderBy('g.ordering')
            ->orderBy('p.P_NOM')
            ->get(['ua.section_id', 'p.P_NOM', 'p.P_PRENOM']);
        foreach ($rows as $r) {
            $chiefs[(int) $r->section_id] ??= trim(ucfirst(mb_strtolower((string) $r->P_PRENOM)).' '.mb_strtoupper((string) $r->P_NOM));
        }

        $ids = $sections->pluck('S_ID')->map(fn ($i) => (int) $i)->all();
        $byParent = $sections->groupBy(function ($s) use ($ids) {
            $parent = (int) ($s->S_PARENT ?? 0);

            return $parent !== (int) $s->S_ID && in_array($parent, $ids, true) ? $parent : -1;
        });

        $build = function (int $parent) use (&$build, $byParent, $counts, $chiefs): array {
            return ($byParent[$parent] ?? collect())->map(fn ($s) => [
                'id' => (int) $s->S_ID,
                'code' => (string) $s->S_CODE,
                'name' => (string) ($s->S_DESCRIPTION ?? ''),
                'chief' => $chiefs[(int) $s->S_ID] ?? '',
                'count' => (int) ($counts[$s->S_ID] ?? 0),
                'children' => $build((int) $s->S_ID),
            ])->values()->all();
        };

        return $build(-1);
    }

    /** Ids of the section and of every ancestor in the tree. */
    public function ancestorIds(array $tree, int $focusId): array
    {
        $walk = function (array $nodes, array $path) use (&$walk, $focusId): ?array {
            foreach ($nodes as $n) {
                $here = [...$path, $n['id']];
                if ($n['id'] === $focusId) {
                    return $here;
                }
                if (($found = $walk($n['children'], $here)) !== null) {
                    return $found;
                }
            }

            return null;
        };

        return $walk($tree, []) ?? [];
    }
}
