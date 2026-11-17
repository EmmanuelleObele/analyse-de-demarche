<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'domain', 'priority', 'conditions', 'conclusions', 'pedagogical_justification', 'is_active'])]
class InferenceRule extends Model
{
    protected function casts(): array
    {
        return [
            'conditions' => 'array',
            'conclusions' => 'array',
            'is_active' => 'boolean',
            'priority' => 'integer',
        ];
    }
}
