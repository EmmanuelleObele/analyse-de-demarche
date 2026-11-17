<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['analysis_session_id', 'problem_category_id', 'match_score', 'is_selected', 'evidence', 'fired_rule_codes'])]
class InferenceResult extends Model
{
    protected function casts(): array
    {
        return [
            'match_score' => 'integer',
            'is_selected' => 'boolean',
            'evidence' => 'array',
            'fired_rule_codes' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AnalysisSession::class, 'analysis_session_id');
    }

    public function problemCategory(): BelongsTo
    {
        return $this->belongsTo(ProblemCategory::class);
    }
}
