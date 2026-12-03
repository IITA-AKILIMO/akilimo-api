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
 * Fallback for an unreachable compute service (App\Enums\ComputeStatus): a request that could not be computed at once is
 * kept as `queued`, retried by a queue job, and ends `completed` or `failed`. Rows that never needed the fallback keep
 * a null status. `request_id` on messages lets the push tell the app which result is ready.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('api_requests', function (Blueprint $table) {
            $table->string('compute_status', 12)->nullable()->index();
            $table->unsignedTinyInteger('compute_attempts')->default(0);
            $table->string('compute_last_error', 255)->nullable();
            $table->timestamp('completed_at')->nullable();
        });

        Schema::table('messages', function (Blueprint $table) {
            $table->string('request_id', 36)->nullable()->after('target');
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn('request_id');
        });

        Schema::table('api_requests', function (Blueprint $table) {
            $table->dropIndex(['compute_status']);
            $table->dropColumn(['compute_status', 'compute_attempts', 'compute_last_error', 'completed_at']);
        });
    }
};
