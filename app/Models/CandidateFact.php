<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['fingerprint', 'code', 'value', 'problem_category_id', 'occurrence_count', 'status', 'rejection_reason', 'last_analysis_session_id'])]
class CandidateFact extends Model
{
    protected function casts(): array
    {
        return [
            'occurrence_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProblemCategory::class, 'problem_category_id');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(CandidateFactObservation::class);
    }
}
