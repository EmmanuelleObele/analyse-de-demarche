<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('problem_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('problems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_category_id')->constrained()->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('statement');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('guided_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('position')->unique();
            $table->string('code')->unique();
            $table->string('prompt');
            $table->string('objective');
            $table->string('answer_type');
            $table->timestamps();
        });

        Schema::create('knowledge_facts', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->text('value');
            $table->foreignId('problem_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('origin');
            $table->string('status')->default('active');
            $table->string('fingerprint')->unique();
            $table->text('justification')->nullable();
            $table->timestamps();
            $table->index(['code', 'status']);
        });

        Schema::create('inference_rules', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('domain');
            $table->unsignedSmallInteger('priority')->default(100);
            $table->json('conditions');
            $table->json('conclusions');
            $table->text('pedagogical_justification');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('experiment_participants', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('level');
            $table->timestamps();
        });

        Schema::create('analysis_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('problem_id')->constrained()->restrictOnDelete();
            $table->foreignId('experiment_participant_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('declared_confidence');
            $table->boolean('has_hypothesis')->default(false);
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guided_question_id')->constrained()->restrictOnDelete();
            $table->json('payload');
            $table->timestamps();
            $table->unique(['analysis_session_id', 'guided_question_id']);
        });

        Schema::create('extracted_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_session_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->text('value');
            $table->timestamps();
            $table->index(['analysis_session_id', 'code']);
        });

        Schema::create('inference_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('problem_category_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('match_score');
            $table->boolean('is_selected')->default(false);
            $table->json('evidence');
            $table->json('fired_rule_codes');
            $table->timestamps();
            $table->index(['analysis_session_id', 'match_score']);
        });

        Schema::create('candidate_facts', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint')->unique();
            $table->string('code');
            $table->text('value');
            $table->foreignId('problem_category_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('occurrence_count')->default(1);
            $table->string('status')->default('pending');
            $table->string('rejection_reason')->nullable();
            $table->foreignId('last_analysis_session_id')->nullable()->constrained('analysis_sessions')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('knowledge_change_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action');
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('payload');
            $table->foreignId('analysis_session_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['entity_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_change_logs');
        Schema::dropIfExists('candidate_facts');
        Schema::dropIfExists('inference_results');
        Schema::dropIfExists('extracted_features');
        Schema::dropIfExists('answers');
        Schema::dropIfExists('analysis_sessions');
        Schema::dropIfExists('experiment_participants');
        Schema::dropIfExists('inference_rules');
        Schema::dropIfExists('knowledge_facts');
        Schema::dropIfExists('guided_questions');
        Schema::dropIfExists('problems');
        Schema::dropIfExists('problem_categories');
    }
};
