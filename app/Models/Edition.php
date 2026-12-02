<?php

namespace App\Models;

use App\Enums\PublicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Edition extends Model
{
    use HasFactory;

    protected $fillable = [
        'year', 'title', 'theme', 'description', 'start_date', 'end_date',
        'official_poster', 'official_announcement', 'venue', 'access_transport',
        'accommodation', 'organization', 'contact', 'status', 'published_at', 'created_by',
    ];

    /** Valeurs par défaut alignées sur la base (évite des attributs nuls juste après create()). */
    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'published_at' => 'datetime', 'status' => PublicationStatus::class];
    }

    public function days(): HasMany
    {
        return $this->hasMany(ProgramDay::class)->orderBy('position')->orderBy('event_date');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Éditions visibles publiquement : publiées ou archivées (anciennes éditions consultables). */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', [PublicationStatus::Published->value, PublicationStatus::Archived->value]);
    }

    public function isPubliclyVisible(): bool
    {
        return in_array($this->status, [PublicationStatus::Published, PublicationStatus::Archived], true);
    }
}
