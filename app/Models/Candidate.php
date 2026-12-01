<?php

namespace App\Models;

use App\Enums\CandidateStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Candidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'edition_id', 'full_name', 'birth_date', 'city', 'neighborhood', 'phone', 'photo',
        'public_display_consent', 'consent_at', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
    ];

    /** Valeurs par défaut alignées sur la base (évite des attributs nuls juste après create()). */
    protected $attributes = ['status' => 'pending', 'public_display_consent' => false];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date', 'consent_at' => 'datetime', 'reviewed_at' => 'datetime',
            'public_display_consent' => 'boolean', 'status' => CandidateStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Candidate $candidate) {
            $candidate->tracking_code ??= (string) Str::ulid();
        });
    }

    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Seules les candidates validées ET consentantes peuvent être montrées au public. */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', CandidateStatus::Approved->value)->where('public_display_consent', true);
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === CandidateStatus::Approved && $this->public_display_consent;
    }
}
