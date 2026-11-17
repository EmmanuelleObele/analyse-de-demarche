

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('experiment_participants', 'consent_at')) {
            Schema::table('experiment_participants', function (Blueprint $table) {
                $table->timestamp('consent_at')->nullable();
            });
        }

        if (! Schema::hasColumn('analysis_sessions', 'analysis_summary')) {
            Schema::table('analysis_sessions', function (Blueprint $table) {
                $table->json('analysis_summary')->nullable();
            });
        }

        if (! Schema::hasTable('candidate_fact_observations')) {
            Schema::create('candidate_fact_observations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('candidate_fact_id')->constrained()->cascadeOnDelete();
                $table->foreignId('experiment_participant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('analysis_session_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
                $table->unique(
                    ['candidate_fact_id', 'experiment_participant_id'],
                    'candidate_fact_participant_unique',
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidate_fact_observations');

        Schema::table('analysis_sessions', function (Blueprint $table) {
            $table->dropColumn('analysis_summary');
        });

        Schema::table('experiment_participants', function (Blueprint $table) {
            $table->dropColumn('consent_at');
        });
    }
};
