<?php

/**
 * (c) 2026 AKILIMO — https://akilimo.org
 *
 * For licence information, see the LICENCE file.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The phone test page (/phone-test): one run per tester, with the answers and notes as they fill them in, and the
 * screenshots they attach to a check. A run is found by its `token`, a random id kept in the tester's browser, so
 * the page needs no sign-in.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('phone_test_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->string('tester_name', 120)->nullable();
            $table->string('phone_model', 120)->nullable();
            $table->string('android_version', 40)->nullable();
            $table->string('app_version', 40)->nullable();
            $table->date('tested_on')->nullable();
            // Result of each check, keyed like N4S: "pass" or "fail"
            $table->json('results')->nullable();
            // What went wrong, per check, keyed like N4
            $table->json('notes')->nullable();
            $table->timestampsTz();
        });

        Schema::create('phone_test_screenshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phone_test_run_id')->constrained('phone_test_runs')->cascadeOnDelete();
            $table->string('check_key', 8);
            $table->string('path', 255);
            $table->string('mime', 40);
            $table->unsignedInteger('size_bytes');
            $table->timestampsTz();

            $table->index(['phone_test_run_id', 'check_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_test_screenshots');
        Schema::dropIfExists('phone_test_runs');
    }
};
