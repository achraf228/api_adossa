<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramEvent extends Model
{
    protected $fillable = ['program_day_id', 'title', 'description', 'starts_at', 'ends_at', 'location', 'position'];

    public function day(): BelongsTo
    {
        return $this->belongsTo(ProgramDay::class, 'program_day_id');
    }
}
