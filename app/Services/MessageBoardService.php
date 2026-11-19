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
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use stdClass;

/**
 * News and instructions board (#124, legacy message.php / delete_message.php).
 *
 * Two kinds: news ("amicale", permission 16) and duty instructions
 * ("consigne", permission 8), each written for a section and shown to it and
 * its sub-sections for M_DUREE days (0 = no end). The text is stored as HTML,
 * like eBrigade, and always displayed through the e-mail sanitiser. An
 * optional e-mail goes to the holders of permission 58 in the section tree.
 */
class MessageBoardService
{
    public const KINDS = ['consigne' => 8, 'amicale' => 16];

    public const FILE_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'odt', 'ods', 'txt'];

    public const FILE_MAX_KB = 10240;

    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly UploadSecurityService $uploads,
        private readonly NotificationEngine $engine,
    ) {}

    public function message(int $id): ?stdClass
    {
        return DB::table('message')->where('M_ID', $id)->first();
    }

    public function canWrite(User $user, string $kind, int $sectionId): bool
    {
        return isset(self::KINDS[$kind]) && $user->hasPermissionInSection(self::KINDS[$kind], $sectionId);
    }

    /** Kinds the user may write in at least one section. @return list<string> */
    public function writableKinds(User $user): array
    {
        return array_values(array_filter(array_keys(self::KINDS), fn ($k) => $user->hasPermission(self::KINDS[$k])));
    }

    /** Sections the user may write the kind for, in tree order. @return list<array{S_ID: int, S_CODE: ?string, depth: int}> */
    public function sections(User $user, string $kind): array
    {
        $options = $this->scope->options(ignoreChosen: true);
        if ($options === []) {
            // Single-site: the root section only.
            return $this->canWrite($user, $kind, 0) ? [['S_ID' => 0, 'S_CODE' => (string) DB::table('section')->where('S_ID', 0)->value('S_CODE'), 'depth' => 0]] : [];
        }

        return array_values(array_filter($options, fn ($s) => $this->canWrite($user, $kind, (int) $s['S_ID'])));
    }

    /** @return Collection<int, stdClass> */
    public function types(): Collection
    {
        return DB::table('type_message')->orderBy('TM_ID')->get();
    }

    /** True when the message is still shown (no end, or within its duration). */
    public function isCurrent(stdClass $message): bool
    {
        $days = (int) ($message->M_DUREE ?? 0);

        return $days === 0 || now()->startOfDay()->lte(Carbon::parse($message->M_DATE)->startOfDay()->addDays($days));
    }

    /** Plain text (edit form) <-> stored HTML. */
    public static function toHtml(string $text): string
    {
        return nl2br(e(trim($text)), false);
    }

    public static function toText(?string $html): string
    {
        return trim(html_entity_decode(strip_tags(preg_replace('#<br\s*/?>\r?\n?#i', "\n", (string) $html) ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Create or update a message. The kind and section are fixed once created.
     *
     * @param  array{kind?: string, section?: int, title: string, text: string, duration: int, type: int, notify?: bool, remove_file?: bool}  $data
     */
    public function save(?stdClass $message, array $data, ?UploadedFile $file, User $by): int
    {
        if ($file !== null) {
            $this->uploads->assertSafe($file, self::FILE_EXTENSIONS, self::FILE_MAX_KB, 'file');
        }
        $values = [
            'M_OBJET' => mb_substr(trim(str_replace('"', '', $data['title'])), 0, 50),
            'M_TEXTE' => mb_substr(self::toHtml($data['text']), 0, 2000),
            'M_DUREE' => max(0, min(3650, $data['duration'])),
            'TM_ID' => DB::table('type_message')->where('TM_ID', $data['type'])->exists() ? $data['type'] : 0,
        ];

        $id = DB::transaction(function () use ($message, $data, $values, $by): int {
            if ($message !== null) {
                DB::table('message')->where('M_ID', $message->M_ID)->update($values);

                return (int) $message->M_ID;
            }
            // Legacy: M_ID is not auto-incremented.
            $id = (int) DB::table('message')->lockForUpdate()->max('M_ID') + 1;
            DB::table('message')->insert($values + [
                'M_ID' => $id, 'M_TYPE' => $data['kind'] ?? 'consigne', 'S_ID' => $data['section'] ?? 0, 'M_DATE' => now(), 'P_ID' => (int) $by->P_ID,
            ]);

            return $id;
        });

        if (($data['remove_file'] ?? false) || $file !== null) {
            Storage::disk('local')->deleteDirectory($this->dir($id));
            DB::table('message')->where('M_ID', $id)->update(['M_FILE' => null]);
        }
        if ($file !== null) {
            $base = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'piece-jointe';
            $name = mb_substr($base, 0, 80).'.'.strtolower($file->getClientOriginalExtension());
            $file->storeAs($this->dir($id), $name, 'local');
            DB::table('message')->where('M_ID', $id)->update(['M_FILE' => $name]);
        }

        Audit::activity($message === null ? 'message.created' : 'message.updated', ['message' => $id]);
        if ($message === null && ($data['notify'] ?? false)) {
            $this->notify((int) $id, $by);
        }

        return $id;
    }

    public function delete(stdClass $message): void
    {
        DB::table('message')->where('M_ID', $message->M_ID)->delete();
        Storage::disk('local')->deleteDirectory($this->dir((int) $message->M_ID));
        Audit::activity('message.deleted', ['message' => (int) $message->M_ID, 'title' => $message->M_OBJET]);
    }

    /** Absolute path of the attachment, null when missing (files of eBrigade messages were not migrated). */
    public function filePath(stdClass $message): ?string
    {
        $path = $this->dir((int) $message->M_ID).'/'.basename((string) $message->M_FILE);

        return $message->M_FILE && Storage::disk('local')->exists($path) ? Storage::disk('local')->path($path) : null;
    }

    /** Readers: the visible sections, plus members of a section below the message's (it is shown downwards). */
    public function canRead(User $user, stdClass $message): bool
    {
        $visible = $this->scope->baseVisibleSectionIds();

        return $visible === null || in_array((int) $message->S_ID, $visible, true)
            || in_array((int) $user->P_SECTION, $this->scope->descendantIds((int) $message->S_ID), true);
    }

    private function notify(int $id, User $by): void
    {
        $m = DB::table('message as m')->leftJoin('section as s', 's.S_ID', '=', 'm.S_ID')->where('m.M_ID', $id)
            ->first(['m.*', 's.S_CODE', 's.S_DESCRIPTION']);
        if ($m === null) {
            return;
        }
        $context = (new NotificationContext($by, 'message', $id))
            ->tags([
                'information.titre' => (string) $m->M_OBJET,
                'information.texte' => self::toText($m->M_TEXTE),
                'information.section' => Typography::join($m->S_CODE, $m->S_DESCRIPTION),
                'information.lien' => route('news.index', ['tab' => $m->M_TYPE]),
            ])
            ->role('emetteur', [(int) $by->P_ID])
            ->scope('section_arbre', $this->scope->descendantIds((int) $m->S_ID), (int) $m->S_ID);
        $this->engine->raise('information.publiee', $context);
    }

    private function dir(int $id): string
    {
        return 'messages/'.$id;
    }
}
