<?php

use App\Support\Notifications\DefaultNotifications;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * #119: factory notifications of the training results.
 * install() only adds missing events; nothing to undo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ob_notification')) {
            DefaultNotifications::install();
        }
    }

    public function down(): void {}
};
