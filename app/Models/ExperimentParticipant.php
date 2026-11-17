<?php

namespace App\Models;

use Database\Factories\ExperimentParticipantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'level', 'consent_at'])]
class ExperimentParticipant extends Model
{
    /** @use HasFactory<ExperimentParticipantFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['consent_at' => 'datetime'];
    }

    public function analysisSessions(): HasMany
    {
        return $this->hasMany(AnalysisSession::class);
    }

    public function candidateFactObservations(): HasMany
    {
        return $this->hasMany(CandidateFactObservation::class);
    }
}
