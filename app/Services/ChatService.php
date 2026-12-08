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
use App\Support\Notifications\NotificationContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Chat (#121, legacy chat.php / chat_message.php): the general room, one room per section of the
 * member and direct rooms between two members (permission 51), kept in eBrigade's `chat` table
 * (`C_ROOM`).
 *
 * The page polls for new messages; who has the page open is kept in the cache
 * for a minute. Only the last KEEP messages are kept. Each member's last read
 * message per room (ob_chat_room_read) gives the unread counter of the navbar. Holders of
 * permission 62 can be told of each message by e-mail (event chat.message).
 */
class ChatService
{
    public const KEEP = 200;

    /** Longest message, in characters (line breaks allowed). */
    public const MAX = 140;

    private const PRESENCE_KEY = 'chat.presence';

    /** Legacy palette: one colour per member and day. */
    private const COLORS = ['#ff6900', '#7f0000', '#7f007f', '#00007f', '#007f7f', '#004200', '#827f00', '#000000', '#333333', '#4c4c4c',
        '#dc007f', '#889f00', '#ff6f6f', '#756f97', '#00b992', '#006852', '#3b003b', '#3b273b', '#a5273b', '#4141ff'];

    public function __construct(private readonly NotificationEngine $engine) {}

    /**
     * Resolve a room key sent by the page (`all`, `s<section>`, `d<member>`) into the stored room,
     * or null when the member may not use it: sections need membership, a direct room needs an
     * existing other member. A direct room is stored as `d<low>-<high>` so both sides share it.
     */
    public function room(User $user, string $key): ?string
    {
        $me = (int) $user->P_ID;
        if ($key === 'all') {
            return 'all';
        }
        if (preg_match('/^s(\d+)$/', $key, $m) === 1) {
            return in_array((int) $m[1], $this->sectionIds($user), true) ? 's'.(int) $m[1] : null;
        }
        if (preg_match('/^d(\d+)$/', $key, $m) === 1 && (int) $m[1] !== $me && DB::table('pompier')->where('P_ID', (int) $m[1])->exists()) {
            return 'd'.min($me, (int) $m[1]).'-'.max($me, (int) $m[1]);
        }

        return null;
    }

    /** Sections the member belongs to (home section and memberships). @return list<int> */
    public function sectionIds(User $user): array
    {
        $ids = DB::table('ob_personnel_section')->where('person_id', (int) $user->P_ID)->pluck('section_id')->all();
        if ($user->P_SECTION !== null) {
            $ids[] = $user->P_SECTION;
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /**
     * Messages of a room after $afterId (the last KEEP when 0), oldest first.
     *
     * @return list<array{id: int, author: string, mine: bool, own_id: int, text: string, color: string, at: string}>
     */
    public function messages(User $user, int $afterId = 0, string $room = 'all'): array
    {
        $room = $this->room($user, $room) ?? abort(403);
        $rows = DB::table('chat as c')->leftJoin('pompier as p', 'p.P_ID', '=', 'c.P_ID')
            ->where('c.C_ROOM', $room)->where('c.C_ID', '>', $afterId)->orderByDesc('c.C_ID')->limit(self::KEEP)
            ->get(['c.C_ID', 'c.P_ID', 'c.C_MSG', 'c.C_DATE', 'c.C_COLOR', 'p.P_NOM', 'p.P_PRENOM'])->reverse();

        return $rows->map(fn ($r) => [
            'id' => (int) $r->C_ID,
            'author' => trim($r->P_PRENOM.' '.mb_strtoupper((string) $r->P_NOM)) ?: '?',
            'mine' => (int) $r->P_ID === (int) $user->P_ID,
            'own_id' => (int) $r->P_ID,
            'text' => (string) $r->C_MSG,
            'color' => (string) $r->C_COLOR,
            'at' => Carbon::parse($r->C_DATE)->format('d/m H:i'),
        ])->values()->all();
    }

    public function post(User $user, string $text, string $room = 'all'): int
    {
        $stored = $this->room($user, $room) ?? abort(403);
        $text = mb_substr(trim(strip_tags($text)), 0, self::MAX);
        if ($text === '') {
            return 0;
        }
        $id = (int) DB::table('chat')->insertGetId([
            'P_ID' => (int) $user->P_ID, 'C_MSG' => $text, 'C_DATE' => now(), 'C_ROOM' => $stored,
            'C_COLOR' => self::COLORS[((int) $user->P_ID + (int) date('d')) % count(self::COLORS)],
        ], 'C_ID');
        // Keep the last KEEP messages of the room only (legacy: maxchatmessages).
        $floor = DB::table('chat')->where('C_ROOM', $stored)->orderByDesc('C_ID')->skip(self::KEEP)->value('C_ID');
        if ($floor !== null) {
            DB::table('chat')->where('C_ROOM', $stored)->where('C_ID', '<=', $floor)->delete();
        }
        $this->markRead($user, $id, $room);

        // E-mail only for the room of the whole organisation: sections and direct rooms stay private.
        if ($stored === 'all') {
            $this->engine->raise('chat.message', (new NotificationContext($user, 'chat', $id))->tags([
                'chat.auteur' => trim($user->P_PRENOM.' '.mb_strtoupper((string) $user->P_NOM)),
                'chat.message' => $text,
                'chat.lien' => route('chat.index'),
            ])->scope('racine', [0], 0));
        }

        return $id;
    }

    /** Permission 14 (administration), as in eBrigade. */
    public function delete(int $id): void
    {
        DB::table('chat')->where('C_ID', $id)->delete();
        Audit::activity('chat.deleted', ['message' => $id]);
    }

    public function markRead(User $user, int $lastId, string $room = 'all'): void
    {
        $stored = $this->room($user, $room) ?? abort(403);
        $current = (int) DB::table('ob_chat_room_read')->where('person_id', $user->P_ID)->where('room', $stored)->value('last_id');
        if ($lastId > $current) {
            DB::table('ob_chat_room_read')->updateOrInsert(
                ['person_id' => (int) $user->P_ID, 'room' => $stored],
                ['last_id' => $lastId, 'updated_at' => now()],
            );
        }
    }

    /** Unread messages per stored room, over every room the member can read. @return array<string, int> */
    private function unreadByRoom(User $user): array
    {
        $me = (int) $user->P_ID;
        $sections = array_map(fn (int $id) => 's'.$id, $this->sectionIds($user));

        return DB::table('chat as c')
            ->leftJoin('ob_chat_room_read as r', fn ($j) => $j->on('r.room', '=', 'c.C_ROOM')->where('r.person_id', $me))
            ->where('c.P_ID', '<>', $me)
            ->whereRaw('c.C_ID > COALESCE(r.last_id, 0)')
            ->where(fn ($q) => $q->where('c.C_ROOM', 'all')
                ->orWhereIn('c.C_ROOM', $sections)
                ->orWhere('c.C_ROOM', 'like', 'd'.$me.'-%')
                ->orWhere('c.C_ROOM', 'like', 'd%-'.$me))
            ->groupBy('c.C_ROOM')->selectRaw('c.C_ROOM as room, COUNT(*) as n')->pluck('n', 'room')
            ->map(fn ($n) => (int) $n)->all();
    }

    public function unread(User $user): int
    {
        return array_sum($this->unreadByRoom($user));
    }

    /**
     * The summary page: the general room, the member's sections and the direct rooms with someone,
     * each with its unread count and last line.
     *
     * @return array{all: array<string, mixed>, sections: list<array<string, mixed>>, direct: list<array<string, mixed>>}
     */
    public function rooms(User $user): array
    {
        $me = (int) $user->P_ID;
        $unread = $this->unreadByRoom($user);
        $last = function (string $room): array {
            $row = DB::table('chat')->where('C_ROOM', $room)->orderByDesc('C_ID')->first(['C_MSG', 'C_DATE']);

            return ['last' => $row ? mb_substr((string) $row->C_MSG, 0, 60) : '', 'at' => $row ? Carbon::parse($row->C_DATE)->format('d/m H:i') : ''];
        };

        $sections = DB::table('section')->whereIn('S_ID', $this->sectionIds($user))->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION'])
            ->map(fn ($s) => ['key' => 's'.$s->S_ID, 'label' => trim($s->S_CODE.' '.$s->S_DESCRIPTION), 'unread' => $unread['s'.$s->S_ID] ?? 0] + $last('s'.$s->S_ID))->all();

        $pairs = DB::table('chat')->where(fn ($q) => $q->where('C_ROOM', 'like', 'd'.$me.'-%')->orWhere('C_ROOM', 'like', 'd%-'.$me))
            ->distinct()->pluck('C_ROOM');
        $peers = [];
        foreach ($pairs as $room) {
            [$low, $high] = array_map('intval', explode('-', substr((string) $room, 1)));
            $peers[$low === $me ? $high : $low] = (string) $room;
        }
        $names = DB::table('pompier')->whereIn('P_ID', array_keys($peers))->get(['P_ID', 'P_NOM', 'P_PRENOM'])->keyBy('P_ID');
        $direct = [];
        foreach ($peers as $pid => $room) {
            $p = $names->get($pid);
            $direct[] = ['key' => 'd'.$pid, 'label' => $p ? trim($p->P_PRENOM.' '.mb_strtoupper((string) $p->P_NOM)) : '?', 'unread' => $unread[$room] ?? 0] + $last($room);
        }
        usort($direct, fn ($a, $b) => strcmp($b['at'], $a['at']) ?: strcmp($a['label'], $b['label']));

        return ['all' => ['key' => 'all', 'unread' => $unread['all'] ?? 0] + $last('all'), 'sections' => $sections, 'direct' => $direct];
    }

    /**
     * Who or which section to write to: members by name (not the caller), the caller's sections by code.
     *
     * @return list<array{key: string, label: string, kind: string}>
     */
    public function search(User $user, string $q): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) {
            return [];
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
        $out = DB::table('section')->whereIn('S_ID', $this->sectionIds($user))
            ->where(fn ($w) => $w->where('S_CODE', 'like', $like)->orWhere('S_DESCRIPTION', 'like', $like))
            ->orderBy('S_CODE')->limit(5)->get(['S_ID', 'S_CODE', 'S_DESCRIPTION'])
            ->map(fn ($s) => ['key' => 's'.$s->S_ID, 'label' => trim($s->S_CODE.' '.$s->S_DESCRIPTION), 'kind' => 'section'])->all();
        $people = DB::table('pompier')->where('P_ID', '<>', (int) $user->P_ID)->where('P_OLD_MEMBER', 0)
            ->where(fn ($w) => $w->where('P_NOM', 'like', $like)->orWhere('P_PRENOM', 'like', $like)
                ->orWhereRaw("CONCAT(P_PRENOM, ' ', P_NOM) like ?", [$like]))
            ->orderBy('P_NOM')->limit(8)->get(['P_ID', 'P_NOM', 'P_PRENOM'])
            ->map(fn ($p) => ['key' => 'd'.$p->P_ID, 'label' => trim($p->P_PRENOM.' '.mb_strtoupper((string) $p->P_NOM)), 'kind' => 'person'])->all();

        return [...$out, ...$people];
    }

    /** Record that the member has the page open; returns who else has it open (last minute). @return list<string> */
    public function presence(User $user): array
    {
        $now = time();
        $seen = array_filter((array) Cache::get(self::PRESENCE_KEY, []), fn ($t) => $now - (int) $t < 60);
        $seen[(int) $user->P_ID] = $now;
        Cache::put(self::PRESENCE_KEY, $seen, 300);

        return DB::table('pompier')->whereIn('P_ID', array_keys($seen))->orderBy('P_NOM')->get(['P_NOM', 'P_PRENOM'])
            ->map(fn ($p) => trim($p->P_PRENOM.' '.mb_strtoupper((string) $p->P_NOM)))->all();
    }
}
