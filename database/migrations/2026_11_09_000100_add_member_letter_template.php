<?php

use App\Services\MemberLetterService;
use App\Support\Documents\DefaultDocumentTemplates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Template « Courrier au nouvel adhérent » (#127, legacy
 * pdf_courrier_nouvel_adherent.php) in Administration ▸ Modèles de documents.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ob_document_template')) {
            DefaultDocumentTemplates::install();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ob_document_template')) {
            DB::table('ob_document_template')->where('key', MemberLetterService::TEMPLATE)->delete();
        }
    }
};
