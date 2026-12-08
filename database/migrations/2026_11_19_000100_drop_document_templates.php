<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The old convention / letter templates live on as document models (#118): their table goes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('ob_document_template');
    }

    public function down(): void
    {
        // Not restored: the document models hold the texts.
    }
};
