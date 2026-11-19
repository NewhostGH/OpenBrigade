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

use App\Support\Documents\DocumentTypes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Personnalisation's « Image de fond du badge » (S_PDF_BADGE) becomes the background of the
 * section's member card model of the unified editor (#118), with the card's usual layout.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('section') || ! Schema::hasColumn('section', 'S_PDF_BADGE')) {
            return;
        }
        $page = json_encode(DocumentTypes::PAGE_CARD);
        foreach (DB::table('section')->where('S_PDF_BADGE', '<>', '')->whereNotNull('S_PDF_BADGE')->get(['S_ID', 'S_PDF_BADGE']) as $s) {
            $file = basename(trim((string) $s->S_PDF_BADGE));
            $source = "sections/{$s->S_ID}/images/{$file}";
            if ($file === '' || ! Storage::disk('local')->exists($source)
                || DB::table('ob_document_model')->where('type', DocumentTypes::BADGE)->where('section_id', $s->S_ID)->exists()) {
                continue;
            }
            $id = DB::table('ob_document_model')->insertGetId([
                'type' => DocumentTypes::BADGE, 'section_id' => $s->S_ID, 'name' => 'Carte de membre', 'page' => $page,
                'items' => json_encode(DocumentTypes::BADGE_ITEMS), 'letterhead' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION)) ?: 'png';
            Storage::disk('local')->copy($source, "document-models/{$id}/background.{$ext}");
            DB::table('ob_document_model')->where('id', $id)->update(['background' => "background.{$ext}"]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('ob_document_model')->where('type', DocumentTypes::BADGE)->pluck('id') as $id) {
            Storage::disk('local')->deleteDirectory("document-models/{$id}");
        }
        DB::table('ob_document_model')->where('type', DocumentTypes::BADGE)->delete();
    }
};
