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

use App\Services\DiplomaService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Diploma layouts (diplome_param: 12 fields per competence and level) become document models of
 * the unified editor (#118), type diploma:<PS_ID>: each active field is a placed item holding its
 * ##tag## (or its custom text) at its size and style; y was the baseline, items are placed by
 * their top. The competence's background image becomes the national model's background.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('diplome_param') || ! Schema::hasTable('poste')) {
            return;
        }
        $page = json_encode(['format' => 'A4', 'orientation' => 'L', 'margins' => ['top' => 0, 'right' => 0, 'bottom' => 0, 'left' => 0]]);
        $levels = DB::table('diplome_param as d')->join('poste as p', 'p.PS_ID', '=', 'd.PS_ID')->where('p.PS_DIPLOMA', 1)
            ->select('d.PS_ID', 'd.S_ID', 'p.TYPE')->distinct()->get();
        foreach ($levels as $level) {
            $type = 'diploma:'.$level->PS_ID;
            if (DB::table('ob_document_model')->where('type', $type)->where('section_id', $level->S_ID)->exists()) {
                continue;
            }
            $items = [];
            foreach (DB::table('diplome_param')->where('PS_ID', $level->PS_ID)->where('S_ID', $level->S_ID)->where('ACTIF', 1)->orderBy('FIELD')->get() as $f) {
                $content = (int) $f->AFFICHAGE;
                $size = DiplomaService::SIZES[(int) $f->TAILLE] ?? 11;
                $style = DiplomaService::STYLES[(int) $f->STYLE] ?? '';
                $text = $content === DiplomaService::CUSTOM ? e((string) $f->ANNEXE) : '##'.(DiplomaService::TAGS[$content] ?? '').'##';
                if ($text === '####') {
                    continue;
                }
                $css = 'font-size:'.$size.'pt;'.(str_contains($style, 'B') ? 'font-weight:bold;' : '').(str_contains($style, 'I') ? 'font-style:italic;' : '');
                $items[] = [
                    'kind' => 'text',
                    'x' => round((float) $f->POS_X, 1),
                    'y' => round(max(0, (float) $f->POS_Y - $size * 0.3528 * 0.85), 1),
                    'w' => round(max(20, 287 - (float) $f->POS_X), 1),
                    'html' => '<p><span style="'.$css.'">'.$text.'</span></p>',
                ];
            }
            $id = DB::table('ob_document_model')->insertGetId([
                'type' => $type, 'section_id' => $level->S_ID, 'name' => 'Diplôme '.$level->TYPE, 'page' => $page,
                'items' => json_encode($items), 'letterhead' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ((int) $level->S_ID === 0) {
                foreach (['jpg', 'jpeg', 'png'] as $ext) {
                    $source = "diplomes/{$level->PS_ID}.{$ext}";
                    if (Storage::disk('local')->exists($source)) {
                        Storage::disk('local')->copy($source, "document-models/{$id}/background.{$ext}");
                        DB::table('ob_document_model')->where('id', $id)->update(['background' => "background.{$ext}"]);
                        break;
                    }
                }
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('ob_document_model')->where('type', 'like', 'diploma:%')->pluck('id') as $id) {
            Storage::disk('local')->deleteDirectory("document-models/{$id}");
        }
        DB::table('ob_document_model')->where('type', 'like', 'diploma:%')->delete();
    }
};
