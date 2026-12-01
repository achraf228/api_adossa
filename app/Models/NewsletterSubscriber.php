<?php

namespace App\Models;

use App\Enums\SubscriberStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriber extends Model
{
    use HasFactory;

    protected $fillable = ['email', 'status', 'consent_at', 'confirmation_token', 'confirmed_at', 'unsubscribe_token', 'subscribed_at', 'unsubscribed_at'];

    protected $hidden = ['confirmation_token', 'unsubscribe_token'];

    /** Valeurs par défaut alignées sur la base (évite des attributs nuls juste après create()). */
    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['status' => SubscriberStatus::class, 'consent_at' => 'datetime', 'confirmed_at' => 'datetime', 'subscribed_at' => 'datetime', 'unsubscribed_at' => 'datetime'];
    }
}
