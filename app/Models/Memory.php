<?php

namespace App\Models;

use App\Enums\MemoryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Memory extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'title', 'content', 'media_id', 'status', 'moderated_by', 'moderated_at', 'rejection_reason'];

    /** Valeurs par défaut alignées sur la base (évite des attributs nuls juste après create()). */
    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['status' => MemoryStatus::class, 'moderated_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', MemoryStatus::Published->value);
    }
}
