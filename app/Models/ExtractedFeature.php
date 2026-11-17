<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['analysis_session_id', 'code', 'value'])]
class ExtractedFeature extends Model
{
    public function session(): BelongsTo
    {
        return $this->belongsTo(AnalysisSession::class, 'analysis_session_id');
    }
}
