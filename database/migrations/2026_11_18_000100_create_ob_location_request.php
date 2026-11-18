<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Locate a member on request through OwnTracks (#122): one row per request, from the manager's
 * ask to the member's consent, withdrawal and the stop order sent back to the app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ob_location_request', function (Blueprint $t): void {
            $t->id();
            $t->integer('person_id')->index();
            $t->integer('asked_by');
            $t->string('reason', 200)->nullable();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->string('channel', 10);             // sms | email
            $t->string('token_hash', 64)->unique(); // sha256 of the consent link token
            $t->text('device_secret')->nullable();  // OwnTracks password, encrypted (shown on the consent page)
            $t->string('state', 12)->default('asked'); // asked | accepted | refused | withdrawn | expired
            $t->dateTime('answered_at')->nullable();
            $t->dateTime('withdrawn_at')->nullable();
            $t->dateTime('stop_sent_at')->nullable();
            $t->dateTime('last_position_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_location_request');
    }
};
