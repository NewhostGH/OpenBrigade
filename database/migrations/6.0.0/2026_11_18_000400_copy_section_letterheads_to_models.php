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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Personnalisation's letterhead (S_PDF_PAGE and its margins) becomes the section's « Papier à
 * en-tête » model of the unified editor (#118): the uploaded PDF page is its background, the
 * text margins its page margins. Sections without their own letterhead keep inheriting.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('section') || ! Schema::hasColumn('section', 'S_PDF_PAGE')) {
            return;
        }
        $sections = DB::table('section')->get(['S_ID', 'S_PDF_PAGE', 'S_PDF_MARGE_LEFT', 'S_PDF_TEXTE_TOP', 'S_PDF_TEXTE_BOTTOM']);
        foreach ($sections as $s) {
            $file = basename(trim((string) $s->S_PDF_PAGE));
            $source = $file !== '' ? "sections/{$s->S_ID}/pdf/{$file}" : null;
            $hasFile = $source !== null && Storage::disk('local')->exists($source);
            $custom = $hasFile || (float) $s->S_PDF_MARGE_LEFT > 0 || (float) $s->S_PDF_TEXTE_TOP > 0 || (float) $s->S_PDF_TEXTE_BOTTOM > 0;
            if (! $custom || DB::table('ob_document_model')->where('type', 'letterhead')->where('section_id', $s->S_ID)->exists()) {
                continue;
            }
            $left = (float) $s->S_PDF_MARGE_LEFT ?: 15;
            $id = DB::table('ob_document_model')->insertGetId([
                'type' => 'letterhead', 'section_id' => $s->S_ID, 'name' => 'Papier à en-tête',
                'page' => json_encode(['format' => 'A4', 'orientation' => 'P', 'margins' => [
                    'top' => min(100, (float) $s->S_PDF_TEXTE_TOP ?: 40), 'right' => min(100, $left),
                    'bottom' => min(100, (float) $s->S_PDF_TEXTE_BOTTOM ?: 25), 'left' => min(100, $left),
                ]]),
                'items' => '[]', 'letterhead' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($hasFile) {
                Storage::disk('local')->copy($source, "document-models/{$id}/background.pdf");
                DB::table('ob_document_model')->where('id', $id)->update(['background' => 'background.pdf']);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('ob_document_model')->where('type', 'letterhead')->where('section_id', '>', 0)->pluck('id') as $id) {
            Storage::disk('local')->deleteDirectory("document-models/{$id}");
        }
        DB::table('ob_document_model')->where('type', 'letterhead')->where('section_id', '>', 0)->delete();
    }
};
