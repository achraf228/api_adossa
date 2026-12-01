<?php

namespace Database\Factories;

use App\Models\Edition;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Edition> */
class EditionFactory extends Factory
{
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2200, 2999);

        return [
            'year' => $year, 'title' => "ADOSSA-GADAO $year", 'theme' => null, 'description' => null,
            'start_date' => "$year-01-08", 'end_date' => "$year-01-10", 'status' => 'draft',
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => 'published', 'published_at' => now()]);
    }

    public function archived(): static
    {
        return $this->state(['status' => 'archived']);
    }
}
