<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chat rooms: the legacy `chat` table gets a room (`all`, `s<section>`, `d<low>-<high>` for two
 * people), and the read marker becomes one row per member and room.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chat') && ! Schema::hasColumn('chat', 'C_ROOM')) {
            Schema::table('chat', function (Blueprint $t): void {
                $t->string('C_ROOM', 32)->default('all')->index();
            });
        }
        if (! Schema::hasTable('ob_chat_room_read')) {
            Schema::create('ob_chat_room_read', function (Blueprint $t): void {
                $t->integer('person_id');
                $t->string('room', 32);
                $t->integer('last_id')->default(0);
                $t->timestamp('updated_at')->nullable();
                $t->primary(['person_id', 'room']);
            });
        }
        if (Schema::hasTable('ob_chat_read')) {
            foreach (DB::table('ob_chat_read')->get() as $row) {
                DB::table('ob_chat_room_read')->insertOrIgnore([
                    'person_id' => $row->person_id, 'room' => 'all', 'last_id' => $row->last_id, 'updated_at' => $row->updated_at,
                ]);
            }
            Schema::drop('ob_chat_read');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_chat_room_read');
        if (Schema::hasColumn('chat', 'C_ROOM')) {
            Schema::table('chat', fn (Blueprint $t) => $t->dropColumn('C_ROOM'));
        }
    }
};
