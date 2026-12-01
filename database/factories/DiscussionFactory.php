<?php

namespace Database\Factories;

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Discussion> */
class DiscussionFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'title' => '[TEST] '.fake()->sentence(4), 'content' => 'Contenu de discussion de test.', 'status' => 'published'];
    }
}
