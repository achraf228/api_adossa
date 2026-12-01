<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Media> */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => '[TEST] '.fake()->words(2, true), 'file_path' => 'media/test/'.fake()->uuid().'.png', 'media_type' => 'image',
            'category' => 'other', 'year' => 2026, 'status' => 'draft', 'source' => 'admin', 'mime_type' => 'image/png',
            'size_bytes' => 100, 'uploaded_by' => User::factory()->admin(),
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => 'published']);
    }
}
