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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use stdClass;

/**
 * Files attached to a member, a vehicle, an equipment or an activity (#125,
 * legacy save_personnel.php / save_vehicule.php / save_materiel.php /
 * evenement_save.php uploads, showfile.php, delete_event_file.php).
 *
 * Rows live in the legacy `document` table (P_ID / V_ID / M_ID / E_CODE), with
 * a security level (`document_security.F_ID`: permission needed in the
 * record's section, 0 = public). Files are stored under
 * storage/app/private/attachments/{kind}/{id}.
 */
class AttachmentService
{
    /** kind => document column, legacy folder, managing permissions */
    public const KINDS = [
        'personnel' => ['column' => 'P_ID', 'manage' => [2]],
        'vehicule' => ['column' => 'V_ID', 'manage' => [17]],
        'materiel' => ['column' => 'M_ID', 'manage' => [70]],
        'evenement' => ['column' => 'E_CODE', 'manage' => [15, 47]],
        'victime' => ['column' => 'VI_ID', 'manage' => [15]],
    ];

    public const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'doc', 'docx', 'xls', 'xlsx', 'odt', 'ods', 'txt', 'csv', 'zip'];

    public const MAX_KB = 20480;

    public function __construct(private readonly UploadSecurityService $uploads) {}

    /** Section of the record, or null when it does not exist. */
    public function sectionOf(string $kind, int $id): ?int
    {
        $row = match ($kind) {
            'personnel' => DB::table('pompier')->where('P_ID', $id)->value('P_SECTION'),
            'vehicule' => DB::table('vehicule')->where('V_ID', $id)->value('S_ID'),
            'materiel' => DB::table('materiel')->where('MA_ID', $id)->value('S_ID'),
            'evenement' => DB::table('evenement')->where('E_CODE', $id)->value('S_ID'),
            'victime' => ($v = app(VictimService::class)->victim($id)) && $v->E_CODE ? DB::table('evenement')->where('E_CODE', $v->E_CODE)->value('S_ID') : null,
            default => null,
        };

        return $row === null ? null : (int) $row;
    }

    /** Upload, delete and change the security of the record's files. */
    public function canManage(User $user, string $kind, int $id): bool
    {
        $section = $this->sectionOf($kind, $id);
        if ($section === null) {
            return false;
        }
        foreach (self::KINDS[$kind]['manage'] as $permission) {
            if ($user->hasPermissionInSection($permission, $section)) {
                return true;
            }
        }

        return $kind === 'evenement' && $this->isChief($user, $id);
    }

    /** A member's files are private to them and to holders of permission 2 (legacy showfile.php). */
    public function canSeeRecord(User $user, string $kind, int $id): bool
    {
        $section = $this->sectionOf($kind, $id);
        if ($section === null) {
            return false;
        }

        return $kind !== 'personnel' || (int) $user->P_ID === $id || $user->hasPermissionInSection(2, $section);
    }

    /** The document's own security level, checked in the record's section. */
    public function canDownload(User $user, stdClass $doc): bool
    {
        [$kind, $id] = $this->owner($doc);
        if ($kind === null || ! $this->canSeeRecord($user, $kind, $id)) {
            return false;
        }
        $fid = (int) DB::table('document_security')->where('DS_ID', $doc->DS_ID)->value('F_ID');

        return $fid === 0 || (int) $doc->D_CREATED_BY === (int) $user->P_ID
            || $user->hasPermissionInSection($fid, (int) $this->sectionOf($kind, $id))
            || $this->canManage($user, $kind, $id);
    }

    /**
     * The panel shown on the record's page.
     *
     * @return array{kind: string, id: int, canManage: bool, files: Collection<int, stdClass>, securities: Collection<int, stdClass>}
     */
    public function panel(User $user, string $kind, int $id): array
    {
        $files = DB::table('document as d')
            ->leftJoin('document_security as ds', 'ds.DS_ID', '=', 'd.DS_ID')
            ->leftJoin('pompier as p', 'p.P_ID', '=', 'd.D_CREATED_BY')
            ->where('d.'.self::KINDS[$kind]['column'], $id)
            ->orderByDesc('d.D_CREATED_DATE')->orderBy('d.D_NAME')
            ->get(['d.D_ID', 'd.D_NAME', 'd.DS_ID', 'd.D_CREATED_BY', 'd.D_CREATED_DATE', 'd.P_ID', 'd.V_ID', 'd.M_ID', 'd.E_CODE',
                'ds.DS_LIBELLE', 'ds.F_ID', 'p.P_NOM', 'p.P_PRENOM'])
            ->filter(fn ($d) => $this->canDownload($user, $d))->values();

        return [
            'kind' => $kind,
            'id' => $id,
            'canManage' => $this->canManage($user, $kind, $id),
            'files' => $files,
            'securities' => DB::table('document_security')->orderBy('DS_ID')->get(['DS_ID', 'DS_LIBELLE']),
        ];
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return int the number of files stored
     */
    public function upload(string $kind, int $id, array $files, int $security, User $by): int
    {
        $section = (int) $this->sectionOf($kind, $id);
        $security = DB::table('document_security')->where('DS_ID', $security)->exists() ? $security : 1;
        foreach ($files as $file) {
            $this->uploads->assertSafe($file, self::EXTENSIONS, self::MAX_KB, 'files');
        }
        $stored = 0;
        foreach ($files as $file) {
            $name = $this->freeName($kind, $id, $file);
            File::ensureDirectoryExists($this->dir($kind, $id));
            $file->move($this->dir($kind, $id), $name);
            DB::table('document')->insert([
                'S_ID' => $section, 'D_NAME' => $name, self::KINDS[$kind]['column'] => $id, 'TD_CODE' => 'DIV', 'DS_ID' => $security,
                'D_CREATED_BY' => (int) $by->P_ID, 'D_CREATED_DATE' => now(),
            ]);
            $stored++;
        }
        Audit::activity('attachment.uploaded', ['kind' => $kind, 'id' => $id, 'count' => $stored]);

        return $stored;
    }

    public function document(int $docId): ?stdClass
    {
        return DB::table('document')->where('D_ID', $docId)->first();
    }

    /** @return array{0: ?string, 1: int} the kind and record id of a document (library documents have none) */
    public function owner(stdClass $doc): array
    {
        foreach (self::KINDS as $kind => $k) {
            if ((int) ($doc->{$k['column']} ?? 0) > 0) {
                return [$kind, (int) $doc->{$k['column']}];
            }
        }

        return [null, 0];
    }

    public function setSecurity(stdClass $doc, int $security): void
    {
        if (DB::table('document_security')->where('DS_ID', $security)->exists()) {
            DB::table('document')->where('D_ID', $doc->D_ID)->update(['DS_ID' => $security]);
            Audit::activity('attachment.security', ['document' => (int) $doc->D_ID, 'security' => $security]);
        }
    }

    public function delete(stdClass $doc): void
    {
        [$kind, $id] = $this->owner($doc);
        if ($kind !== null) {
            File::delete($this->dir($kind, $id).'/'.basename((string) $doc->D_NAME));
        }
        DB::table('document')->where('D_ID', $doc->D_ID)->delete();
        Audit::activity('attachment.deleted', ['document' => (int) $doc->D_ID, 'name' => $doc->D_NAME]);
    }

    /** Where the file is, or null when it is missing. */
    public function path(stdClass $doc): ?string
    {
        [$kind, $id] = $this->owner($doc);
        if ($kind === null) {
            return null;
        }
        $name = basename((string) $doc->D_NAME);
        $path = $this->dir($kind, $id).'/'.$name;

        return File::exists($path) ? $path : null;
    }

    /** Route of the record's page, to come back after an action. */
    public function recordUrl(string $kind, int $id): string
    {
        return match ($kind) {
            'personnel' => route('personnel.show', [$id, 'tab' => 'documents']),
            'vehicule' => route('vehicle.show', $id),
            'materiel' => route('equipment.edit', $id),
            'victime' => route('victim.edit', [$id, 'tab' => 'documents']),
            default => route('event.show', [$id, 'tab' => 'documents']),
        };
    }

    private function dir(string $kind, int $id): string
    {
        return storage_path('app/private/attachments/'.$kind.'/'.$id);
    }

    private function freeName(string $kind, int $id, UploadedFile $file): string
    {
        $base = mb_substr(preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'document', 0, 100);
        $ext = strtolower($file->getClientOriginalExtension());
        $name = $base.'.'.$ext;
        for ($i = 2; DB::table('document')->where(self::KINDS[$kind]['column'], $id)->where('D_NAME', $name)->exists(); $i++) {
            $name = $base.'-'.$i.'.'.$ext;
        }

        return $name;
    }

    private function isChief(User $user, int $code): bool
    {
        $pid = (int) $user->P_ID;

        return (int) DB::table('evenement')->where('E_CODE', $code)->value('E_CHEF') === $pid
            || DB::table('evenement_chef')->where(['E_CODE' => $code, 'E_CHEF' => $pid])->exists();
    }
}
