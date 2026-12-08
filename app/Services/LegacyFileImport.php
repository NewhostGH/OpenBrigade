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
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Cutover: copy the files of an eBrigade install into OpenBrigade's storage. Runs after the
 * dump is loaded and BEFORE the 6.0.0 migration (its letterhead, badge and diploma steps read
 * the files from storage). Driven by the database rows, so only referenced files move; files
 * with no OpenBrigade screen of their own go to the Documents library (« Import eBrigade »).
 * Nothing is deleted on the eBrigade side.
 */
class LegacyFileImport
{
    /** document row id column => [legacy folder(s), OpenBrigade target] in eBrigade's precedence. */
    private const DOCUMENT_KINDS = [
        'EL_ID' => [['files_interventions'], 'intervention'],
        'VI_ID' => [['files_victime', 'files_victimes'], 'victime'],
        'NF_ID' => [['files_note'], 'note'],
        'P_ID' => [['files_personnel'], 'personnel'],
        'E_CODE' => [['files'], 'evenement'],
        'V_ID' => [['files_vehicule'], 'vehicule'],
        'M_ID' => [['files_materiel'], 'materiel'],
    ];

    public const IMPORT_FOLDER = 'Import eBrigade';

    /** @var array<string, int> */
    private array $counts = [];

    /** @var list<string> */
    private array $missing = [];

    private string $root;

    private string $data;

    public function __construct(private readonly DocumentService $documents) {}

    /** @return array{counts: array<string, int>, missing: list<string>} */
    public function import(string $root): array
    {
        $this->root = rtrim($root, '/');
        $configured = (string) DB::table('configuration')->where('ID', 21)->value('VALUE');
        $this->data = $configured !== '' && is_dir($configured) ? rtrim($configured, '/')
            : (is_dir($this->root.'/'.$configured) && $configured !== '' ? $this->root.'/'.$configured : $this->root.'/user-data');

        $this->documentRows();
        $this->messages();
        $this->photos();
        $this->charter();
        $this->sections();
        $this->diplomas();
        $this->gradeIcons();
        $this->leftovers();

        ksort($this->counts);

        return ['counts' => $this->counts, 'missing' => $this->missing];
    }

    private function documentRows(): void
    {
        foreach (DB::table('document')->orderBy('D_ID')->get() as $d) {
            $name = basename((string) $d->D_NAME);
            if ($name === '') {
                continue;
            }
            $done = false;
            foreach (self::DOCUMENT_KINDS as $column => [$folders, $kind]) {
                $id = (int) ($d->{$column} ?? 0);
                if ($id === 0) {
                    continue;
                }
                foreach ($folders as $folder) {
                    $source = "$this->data/$folder/$id/$name";
                    if (is_file($source)) {
                        $this->copy($source, $this->documentTarget($kind, $id, (int) $d->E_CODE, $name), $kind);
                        $done = true;
                        break 2;
                    }
                }
            }
            if (! $done) {
                $folder = (int) $d->DF_ID;
                $base = "$this->data/files_section/".(int) $d->S_ID;
                $source = $folder > 0 && is_file("$base/$folder/$name") ? "$base/$folder/$name" : "$base/$name";
                if (is_file($source)) {
                    $this->copy($source, $this->documents->filePath((int) $d->S_ID, $folder, $name), 'library');
                } else {
                    $this->missing[] = "document $d->D_ID: $name";
                }
            }
        }
    }

    private function documentTarget(string $kind, int $id, int $event, string $name): string
    {
        return match ($kind) {
            'note' => Storage::disk('local')->path("notes/$id/$name"),
            // Intervention files have no screen of their own: they join the activity's files.
            'intervention' => storage_path("app/private/attachments/evenement/$event/$name"),
            default => storage_path("app/private/attachments/$kind/$id/$name"),
        };
    }

    private function messages(): void
    {
        foreach (DB::table('message')->whereNotNull('M_FILE')->where('M_FILE', '<>', '')->get(['M_ID', 'M_FILE']) as $m) {
            $name = basename((string) $m->M_FILE);
            $source = "$this->data/files_message/$m->M_ID/$name";
            is_file($source)
                ? $this->copy($source, Storage::disk('local')->path("messages/$m->M_ID/$name"), 'message')
                : $this->missing[] = "message $m->M_ID: $name";
        }
    }

    private function photos(): void
    {
        foreach (DB::table('pompier')->whereNotNull('P_PHOTO')->where('P_PHOTO', '<>', '')->get(['P_ID', 'P_PHOTO']) as $p) {
            $name = basename((string) $p->P_PHOTO);
            $source = "$this->root/images/user-specific/trombi/$name";
            is_file($source)
                ? $this->copy($source, storage_path("app/private/profile_pictures/$name"), 'photo')
                : $this->missing[] = "photo of member $p->P_ID: $name";
        }
    }

    private function charter(): void
    {
        foreach (glob("$this->data/charte/*") ?: [] as $source) {
            if (is_file($source) && basename($source) !== 'index.html') {
                $this->copy($source, storage_path('app/private/charte/'.basename($source)), 'charter');
            }
        }
    }

    private function sections(): void
    {
        $defaults = ['S_PDF_PAGE' => 'pdf_page.pdf', 'S_PDF_BADGE' => 'badge.gif'];
        foreach (DB::table('section')->orderBy('S_ID')->get() as $s) {
            foreach (['S_PDF_PAGE' => 'pdf', 'S_PDF_BADGE' => 'images', 'S_IMAGE_SIGNATURE' => 'images'] as $column => $dir) {
                $name = basename(trim((string) ($s->{$column} ?? '')));
                // The organisation's generic letterhead / badge (eBrigade's fallback for every section).
                if ($name === '' && (int) $s->S_ID === 0 && isset($defaults[$column]) && is_file("$this->root/images/user-specific/$defaults[$column]")) {
                    $name = $defaults[$column];
                    DB::table('section')->where('S_ID', 0)->update([$column => $name]);
                }
                if ($name === '') {
                    continue;
                }
                $source = "$this->root/images/user-specific/$name";
                is_file($source)
                    ? $this->copy($source, Storage::disk('local')->path("sections/$s->S_ID/$dir/$name"), 'section')
                    : $this->missing[] = "section $s->S_ID $column: $name";
            }
        }
    }

    private function diplomas(): void
    {
        $fallback = "$this->data/diplomes/diplome.jpg";
        foreach (DB::table('poste')->where('PS_DIPLOMA', 1)->get(['PS_ID', 'TYPE']) as $p) {
            // eBrigade names the background after the competence code, spaces removed.
            $own = "$this->data/diplomes/".str_replace(' ', '', (string) $p->TYPE).'.jpg';
            $source = is_file($own) ? $own : (is_file($fallback) ? $fallback : null);
            if ($source !== null) {
                $this->copy($source, Storage::disk('local')->path("diplomes/$p->PS_ID.jpg"), 'diploma');
            }
        }
    }

    private function gradeIcons(): void
    {
        foreach (DB::table('grade')->where('G_ICON', 'like', 'images/user-specific/%')->get(['G_GRADE', 'G_ICON']) as $g) {
            $name = basename((string) $g->G_ICON);
            $source = "$this->root/$g->G_ICON";
            if (! is_file($source) || $name === 'DEFAULT.png') {
                continue;
            }
            $this->copy($source, Storage::disk('public')->path("grades/$name"), 'grade icon');
            DB::table('grade')->where('G_GRADE', $g->G_GRADE)->update(['G_ICON' => "grades/$name"]);
        }
    }

    /** Forms, logos and templates the admin put in images/user-specific: into the Documents library. */
    private function leftovers(): void
    {
        $files = [];
        $base = "$this->root/images/user-specific";
        if (is_dir($base)) {
            foreach (File::allFiles($base) as $file) {
                $relative = str_replace('\\', '/', $file->getRelativePathname());
                if ($file->getFilename() === 'index.html' || str_starts_with($relative, 'trombi/') || ! str_contains($relative, '/') && $this->referenced($file->getFilename())) {
                    continue;
                }
                $files[] = [$file->getPathname(), $relative];
            }
        }
        if ($files === []) {
            return;
        }
        $folder = DB::table('document_folder')->where('S_ID', 0)->where('DF_NAME', self::IMPORT_FOLDER)->value('DF_ID')
            ?? DB::table('document_folder')->insertGetId([
                'S_ID' => 0, 'DF_PARENT' => 0, 'DF_NAME' => self::IMPORT_FOLDER, 'TD_CODE' => null,
                'DF_CREATED_BY' => 0, 'DF_CREATED_DATE' => now(),
            ]);
        foreach ($files as [$source, $relative]) {
            $name = str_replace('/', '_', $relative);
            $this->copy($source, $this->documents->filePath(0, (int) $folder, $name), 'library (import)');
            if (! DB::table('document')->where('S_ID', 0)->where('DF_ID', $folder)->where('D_NAME', $name)->exists()) {
                DB::table('document')->insert([
                    'S_ID' => 0, 'E_CODE' => 0, 'P_ID' => 0, 'V_ID' => 0, 'M_ID' => 0, 'NF_ID' => 0, 'VI_ID' => 0, 'EL_ID' => 0,
                    'TD_CODE' => null, 'D_NAME' => $name, 'DS_ID' => 1, 'D_CREATED_BY' => 0, 'D_CREATED_DATE' => now(), 'DF_ID' => $folder,
                ]);
            }
        }
    }

    /** A file of images/user-specific already moved for a section or a grade. */
    private function referenced(string $name): bool
    {
        foreach (['S_PDF_PAGE', 'S_PDF_BADGE', 'S_IMAGE_SIGNATURE'] as $column) {
            if (DB::table('section')->where($column, $name)->exists()) {
                return true;
            }
        }

        return DB::table('grade')->where('G_ICON', 'images/user-specific/'.$name)->orWhere('G_ICON', 'grades/'.$name)->exists() || $name === 'DEFAULT.png';
    }

    private function copy(string $source, string $target, string $kind): void
    {
        File::ensureDirectoryExists(dirname($target));
        File::copy($source, $target);
        $this->counts[$kind] = ($this->counts[$kind] ?? 0) + 1;
    }
}
