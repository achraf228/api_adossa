<?php

namespace Database\Factories;

use App\Models\CulturalContent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<CulturalContent> */
class CulturalContentFactory extends Factory
{
    public function definition(): array
    {
        $title = '[TEST] '.fake()->words(3, true);

        return [
            'title' => $title, 'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)), 'category' => 'traditions',
            'excerpt' => 'Contenu de test.', 'content' => 'Texte de test, à remplacer par le comité.',
            'status' => 'draft', 'author_id' => User::factory()->editor(),
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => 'published', 'published_at' => now()]);
    }
}
