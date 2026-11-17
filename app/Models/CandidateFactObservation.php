<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['candidate_fact_id', 'experiment_participant_id', 'analysis_session_id'])]
class CandidateFactObservation extends Model
{
    protected $table = 'candidate_fact_observations';

    public function candidateFact(): BelongsTo
    {
        return $this->belongsTo(CandidateFact::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(ExperimentParticipant::class, 'experiment_participant_id');
    }

    public function analysisSession(): BelongsTo
    {
        return $this->belongsTo(AnalysisSession::class);
    }
}
