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
     * @return array<int,array{id:int,code:string,name:string,chief:string,count:int,members:array,children:array}>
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

        $members = [];
        $people = DB::table('pompier')
            ->where('P_OLD_MEMBER', 0)
            ->where('GP_ID', '<>', -1)
            ->whereNull('P_FIN')
            ->orderBy('P_NOM')
            ->orderBy('P_PRENOM')
            ->get(['P_ID', 'P_NOM', 'P_PRENOM', 'P_SECTION']);
        foreach ($people as $m) {
            $members[(int) $m->P_SECTION][] = [
                'id' => (int) $m->P_ID,
                'name' => $this->personName($m->P_PRENOM, $m->P_NOM),
                'role' => '',
            ];
        }

        // Rows come sorted by role order, so the first row met for a section is its chief.
        $chiefs = [];
        $rows = DB::table('ob_user_assignment as ua')
            ->join('pompier as p', 'ua.person_id', '=', 'p.P_ID')
            ->join('ob_group as g', 'ua.group_id', '=', 'g.id')
            ->where('g.kind', 'role')
            ->orderBy('g.ordering')
            ->orderBy('p.P_NOM')
            ->get(['ua.section_id', 'ua.person_id', 'p.P_NOM', 'p.P_PRENOM', 'g.name as role_name']);
        $roles = [];
        foreach ($rows as $r) {
            $chiefs[(int) $r->section_id] ??= $this->personName($r->P_PRENOM, $r->P_NOM);
            $roles[(int) $r->section_id][(int) $r->person_id][] = $r->role_name;
        }
        foreach ($members as $sid => $list) {
            foreach ($list as $i => $m) {
                $members[$sid][$i]['role'] = implode(', ', $roles[$sid][$m['id']] ?? []);
            }
        }

        $ids = $sections->pluck('S_ID')->map(fn ($i) => (int) $i)->all();
        $byParent = $sections->groupBy(function ($s) use ($ids) {
            $parent = (int) ($s->S_PARENT ?? 0);

            return $parent !== (int) $s->S_ID && in_array($parent, $ids, true) ? $parent : -1;
        });

        $build = function (int $parent) use (&$build, $byParent, $counts, $chiefs, $members): array {
            return ($byParent[$parent] ?? collect())->map(fn ($s) => [
                'id' => (int) $s->S_ID,
                'code' => (string) $s->S_CODE,
                'name' => (string) ($s->S_DESCRIPTION ?? ''),
                'chief' => $chiefs[(int) $s->S_ID] ?? '',
                'count' => (int) ($counts[$s->S_ID] ?? 0),
                'members' => $members[(int) $s->S_ID] ?? [],
                'children' => $build((int) $s->S_ID),
            ])->values()->all();
        };

        return $build(-1);
    }

    private function personName(?string $first, ?string $last): string
    {
        return trim(ucfirst(mb_strtolower((string) $first)).' '.mb_strtoupper((string) $last));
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
