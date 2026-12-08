<?php

// project: OpenBrigade

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Editable conventions (#14): document templates (Administration ▸ Modèles de
 * documents) and each activity's own copy of its convention text.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_event_convention')) {
            Schema::create('ob_event_convention', function (Blueprint $t): void {
                $t->unsignedInteger('E_CODE')->primary();
                $t->longText('body_html');
                $t->unsignedInteger('updated_by')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_event_convention');
    }
};
