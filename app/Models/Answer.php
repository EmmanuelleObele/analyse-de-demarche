<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['analysis_session_id', 'guided_question_id', 'payload'])]
class Answer extends Model
{
    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AnalysisSession::class, 'analysis_session_id');
    }

    public function guidedQuestion(): BelongsTo
    {
        return $this->belongsTo(GuidedQuestion::class, 'guided_question_id');
    }
}
