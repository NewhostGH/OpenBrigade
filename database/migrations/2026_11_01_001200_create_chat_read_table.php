<?php

use App\Support\Notifications\DefaultNotifications;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * #121 native chat: last message read by each member (navbar counter), and
 * the factory notification "chat.message".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_chat_read')) {
            Schema::create('ob_chat_read', function (Blueprint $t): void {
                $t->integer('person_id')->primary();
                $t->integer('last_id')->default(0);
                $t->timestamp('updated_at')->nullable();
            });
        }
        if (Schema::hasTable('ob_notification')) {
            DefaultNotifications::install();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_chat_read');
    }
};
