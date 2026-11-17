<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('analysis_sessions', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique();
        });

        DB::table('analysis_sessions')
            ->whereNull('uuid')
            ->orderBy('id')
            ->chunkById(100, function (Collection $sessions): void {
                foreach ($sessions as $session) {
                    DB::table('analysis_sessions')
                        ->where('id', $session->id)
                        ->update(['uuid' => (string) Str::uuid()]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('analysis_sessions', function (Blueprint $table) {
            $table->dropUnique('analysis_sessions_uuid_unique');
            $table->dropColumn('uuid');
        });
    }
};
