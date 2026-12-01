<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramDay extends Model
{
    protected $fillable = ['edition_id', 'title', 'description', 'event_date', 'position'];

    protected function casts(): array
    {
        return ['event_date' => 'date', 'position' => 'integer'];
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ProgramEvent::class)->orderBy('position')->orderBy('starts_at');
    }
}
