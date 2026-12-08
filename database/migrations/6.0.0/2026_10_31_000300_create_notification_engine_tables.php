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

use App\Support\Notifications\DefaultNotifications;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HTML notification engine (#116): notifications per event, their targets,
 * admin-editable templates, the shared layout and the mail queue. Seeds the
 * factory notifications (DefaultNotifications::install, idempotent).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ob_notification_template')) {
            Schema::create('ob_notification_template', function (Blueprint $t): void {
                $t->id();
                $t->string('name', 120);
                $t->string('subject', 255);
                $t->longText('body_html');
                $t->longText('body_text')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('ob_notification')) {
            Schema::create('ob_notification', function (Blueprint $t): void {
                $t->id();
                $t->string('event_key', 60)->index();
                $t->string('name', 120);
                $t->boolean('is_active')->default(true);
                $t->foreignId('template_id')->nullable()->constrained('ob_notification_template')->nullOnDelete();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('ob_notification_target')) {
            Schema::create('ob_notification_target', function (Blueprint $t): void {
                $t->id();
                $t->foreignId('notification_id')->constrained('ob_notification')->cascadeOnDelete();
                $t->string('type', 20);
                $t->string('value', 190);
                $t->unique(['notification_id', 'type', 'value']);
            });
        }

        if (! Schema::hasTable('ob_notification_layout')) {
            Schema::create('ob_notification_layout', function (Blueprint $t): void {
                $t->id();
                $t->text('header_html')->nullable();
                $t->text('footer_html')->nullable();
                $t->text('signature_html')->nullable();
                $t->string('accent_color', 9)->default('#2B2350');
                $t->boolean('show_logo')->default(true);
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('ob_mail_queue')) {
            Schema::create('ob_mail_queue', function (Blueprint $t): void {
                $t->id();
                $t->foreignId('notification_id')->nullable()->constrained('ob_notification')->nullOnDelete();
                $t->string('event_key', 60)->nullable()->index();
                $t->string('item_type', 30)->nullable();
                $t->unsignedBigInteger('item_id')->nullable();
                $t->unsignedInteger('person_id')->nullable();
                $t->string('recipient', 190);
                $t->string('recipient_name', 120)->nullable();
                $t->string('from_name', 120)->nullable();
                $t->string('from_email', 190)->nullable();
                $t->string('subject', 255);
                $t->longText('body_html');
                $t->longText('body_text');
                $t->string('status', 10)->default('pending')->index();
                $t->unsignedSmallInteger('attempts')->default(0);
                $t->text('last_error')->nullable();
                $t->timestamp('sent_at')->nullable();
                $t->timestamps();
                $t->index(['item_type', 'item_id']);
            });
        }

        DefaultNotifications::install();
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_mail_queue');
        Schema::dropIfExists('ob_notification_layout');
        Schema::dropIfExists('ob_notification_target');
        Schema::dropIfExists('ob_notification');
        Schema::dropIfExists('ob_notification_template');
    }
};
