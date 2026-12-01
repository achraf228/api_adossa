<?php

namespace App\Models;

use App\Enums\ContentCategory;
use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CulturalContent extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['title', 'slug', 'category', 'excerpt', 'content', 'cover_image', 'status', 'published_at', 'author_id'];

    /** Valeurs par défaut alignées sur la base (évite des attributs nuls juste après create()). */
    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return ['category' => ContentCategory::class, 'status' => PublicationStatus::class, 'published_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PublicationStatus::Published->value);
    }
}
