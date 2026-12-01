<?php

namespace Database\Factories;

use App\Models\Candidate;
use App\Models\Edition;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Candidate> */
class CandidateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'edition_id' => Edition::factory(), 'full_name' => fake()->name('female'), 'birth_date' => fake()->dateTimeBetween('-30 years', '-16 years')->format('Y-m-d'),
            'city' => 'Ville de test', 'neighborhood' => 'Quartier de test', 'phone' => '+22890'.fake()->numerify('######'),
            'photo' => 'candidates/photos/'.fake()->uuid().'.jpg', 'public_display_consent' => false, 'status' => 'pending',
        ];
    }

    public function approved(bool $consent = true): static
    {
        return $this->state(['status' => 'approved', 'public_display_consent' => $consent, 'consent_at' => $consent ? now() : null]);
    }
}
