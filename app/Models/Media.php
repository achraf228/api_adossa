<?php

namespace App\Models;

use App\Enums\MediaCategory;
use App\Enums\MediaType;
use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'edition_id', 'title', 'description', 'file_path', 'thumbnail_path', 'media_type', 'category', 'year',
        'is_featured', 'status', 'source', 'mime_type', 'size_bytes', 'original_name', 'uploaded_by',
    ];

    /** Valeurs par défaut alignées sur la base (évite des attributs nuls juste après create()). */
    protected $attributes = ['status' => 'draft', 'category' => 'other', 'source' => 'admin', 'is_featured' => false];

    protected function casts(): array
    {
        return ['media_type' => MediaType::class, 'category' => MediaCategory::class, 'status' => PublicationStatus::class, 'is_featured' => 'boolean', 'year' => 'integer'];
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Médias de l'archive publique : publiés et déposés par l'équipe (pas les photos de souvenirs). */
    public function scopeInPublicArchive(Builder $query): Builder
    {
        return $query->where('status', PublicationStatus::Published->value)->where('source', 'admin');
    }

    /** Filtres communs : year, category, type, edition_id, featured, search. */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        return $query
            ->when($f['year'] ?? null, fn ($q, $v) => $q->where('year', $v))
            ->when($f['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->when($f['type'] ?? null, fn ($q, $v) => $q->where('media_type', $v))
            ->when($f['edition_id'] ?? null, fn ($q, $v) => $q->where('edition_id', $v))
            ->when(isset($f['featured']) && $f['featured'] !== '', fn ($q) => $q->where('is_featured', filter_var($f['featured'], FILTER_VALIDATE_BOOLEAN)))
            ->when($f['search'] ?? null, fn ($q, $v) => $q->where('title', 'like', '%'.addcslashes($v, '%_\\').'%'));
    }
}
