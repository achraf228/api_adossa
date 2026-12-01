<?php

namespace Database\Factories;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NewsletterSubscriber> */
class NewsletterSubscriberFactory extends Factory
{
    public function definition(): array
    {
        return ['email' => fake()->unique()->safeEmail(), 'status' => 'subscribed', 'consent_at' => now(), 'subscribed_at' => now(), 'unsubscribe_token' => fake()->sha1()];
    }
}
