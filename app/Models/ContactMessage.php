<?php

namespace App\Models;

use App\Enums\MessageStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactMessage extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'email', 'subject', 'message', 'status', 'read_at'];

    /** Valeurs par défaut alignées sur la base (évite des attributs nuls juste après create()). */
    protected $attributes = ['status' => 'unread'];

    protected function casts(): array
    {
        return ['status' => MessageStatus::class, 'read_at' => 'datetime'];
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ContactMessageReply::class)->latest();
    }
}
