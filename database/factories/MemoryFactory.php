<?php

namespace Database\Factories;

use App\Models\Memory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Memory> */
class MemoryFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'title' => '[TEST] Souvenir', 'content' => 'Témoignage de test.', 'status' => 'pending'];
    }

    public function published(): static
    {
        return $this->state(['status' => 'published']);
    }
}
