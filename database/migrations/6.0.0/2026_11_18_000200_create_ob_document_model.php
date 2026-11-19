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
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One document editor for every printed document (#118): a model per document type and section
 * (section 0 = the organisation), drawn as PDF on the server (App\Services\DocumentModelService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ob_document_model', function (Blueprint $t): void {
            $t->id();
            $t->string('type', 60);              // App\Support\Documents\DocumentTypes key
            $t->integer('section_id')->default(0);
            $t->string('name', 120);
            $t->json('page');                    // format, orientation, margins (mm)
            $t->mediumText('header_html')->nullable();
            $t->mediumText('body_html')->nullable();
            $t->mediumText('footer_html')->nullable();
            $t->json('items')->nullable();       // placed items: kind, x, y, w, h (mm), html | field
            $t->string('background', 120)->nullable(); // image file in storage/app/private/document-models/{id}/
            $t->boolean('letterhead')->default(true); // drawn on the section's letterhead
            $t->integer('updated_by')->nullable();
            $t->timestamps();
            $t->unique(['type', 'section_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_document_model');
    }
};
