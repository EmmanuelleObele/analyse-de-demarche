<?php

namespace App\Models;

use Database\Factories\ProblemCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'name', 'description'])]
class ProblemCategory extends Model
{
    /** @use HasFactory<ProblemCategoryFactory> */
    use HasFactory;

    public function problems(): HasMany
    {
        return $this->hasMany(Problem::class);
    }

    public function knowledgeFacts(): HasMany
    {
        return $this->hasMany(KnowledgeFact::class);
    }
}
