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
use App\Support\Notifications\NotificationContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Chat (#121, legacy chat.php / chat_message.php): one room for the whole
 * organisation (permission 51), kept in eBrigade's `chat` table.
 *
 * The page polls for new messages; who has the page open is kept in the cache
 * for a minute. Only the last KEEP messages are kept. Each member's last read
 * message (ob_chat_read) gives the unread counter of the navbar. Holders of
 * permission 62 can be told of each message by e-mail (event chat.message).
 */
class ChatService
{
    public const KEEP = 200;

    private const PRESENCE_KEY = 'chat.presence';

    /** Legacy palette: one colour per member and day. */
    private const COLORS = ['#ff6900', '#7f0000', '#7f007f', '#00007f', '#007f7f', '#004200', '#827f00', '#000000', '#333333', '#4c4c4c',
        '#dc007f', '#889f00', '#ff6f6f', '#756f97', '#00b992', '#006852', '#3b003b', '#3b273b', '#a5273b', '#4141ff'];

    public function __construct(private readonly NotificationEngine $engine) {}

    /**
     * Messages after $afterId (the last KEEP when 0), oldest first.
     *
     * @return list<array{id: int, author: string, mine: bool, own_id: int, text: string, color: string, at: string}>
     */
    public function messages(User $user, int $afterId = 0): array
    {
        $rows = DB::table('chat as c')->leftJoin('pompier as p', 'p.P_ID', '=', 'c.P_ID')
            ->where('c.C_ID', '>', $afterId)->orderByDesc('c.C_ID')->limit(self::KEEP)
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

    public function post(User $user, string $text): int
    {
        $text = mb_substr(trim(strip_tags($text)), 0, 500);
        if ($text === '') {
            return 0;
        }
        $id = (int) DB::table('chat')->insertGetId([
            'P_ID' => (int) $user->P_ID, 'C_MSG' => $text, 'C_DATE' => now(),
            'C_COLOR' => self::COLORS[((int) $user->P_ID + (int) date('d')) % count(self::COLORS)],
        ], 'C_ID');
        // Keep the last KEEP messages only (legacy: maxchatmessages).
        $floor = DB::table('chat')->orderByDesc('C_ID')->skip(self::KEEP)->value('C_ID');
        if ($floor !== null) {
            DB::table('chat')->where('C_ID', '<=', $floor)->delete();
        }
        $this->markRead($user, $id);

        $this->engine->raise('chat.message', (new NotificationContext($user, 'chat', $id))->tags([
            'chat.auteur' => trim($user->P_PRENOM.' '.mb_strtoupper((string) $user->P_NOM)),
            'chat.message' => $text,
            'chat.lien' => route('chat.index'),
        ])->scope('racine', [0], 0));

        return $id;
    }

    /** Permission 14 (administration), as in eBrigade. */
    public function delete(int $id): void
    {
        DB::table('chat')->where('C_ID', $id)->delete();
        Audit::activity('chat.deleted', ['message' => $id]);
    }

    public function markRead(User $user, int $lastId): void
    {
        $current = (int) DB::table('ob_chat_read')->where('person_id', $user->P_ID)->value('last_id');
        if ($lastId > $current) {
            DB::table('ob_chat_read')->updateOrInsert(['person_id' => (int) $user->P_ID], ['last_id' => $lastId, 'updated_at' => now()]);
        }
    }

    public function unread(User $user): int
    {
        $last = (int) DB::table('ob_chat_read')->where('person_id', $user->P_ID)->value('last_id');

        return DB::table('chat')->where('C_ID', '>', $last)->where('P_ID', '<>', $user->P_ID)->count();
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
