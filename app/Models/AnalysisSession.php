<?php

namespace App\Models;

use Database\Factories\AnalysisSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['problem_id', 'experiment_participant_id', 'declared_confidence', 'has_hypothesis', 'analysis_summary', 'topological_signature'])]
class AnalysisSession extends Model
{
    /** @use HasFactory<AnalysisSessionFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (AnalysisSession $analysisSession): void {
            if ($analysisSession->uuid === null) {
                $analysisSession->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'has_hypothesis' => 'boolean',
            'declared_confidence' => 'integer',
            'analysis_summary' => 'array',
            'topological_signature' => 'array',
        ];
    }

    public function problem(): BelongsTo
    {
        return $this->belongsTo(Problem::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(ExperimentParticipant::class, 'experiment_participant_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function extractedFeatures(): HasMany
    {
        return $this->hasMany(ExtractedFeature::class);
    }

    public function inferenceResults(): HasMany
    {
        return $this->hasMany(InferenceResult::class);
    }
}
