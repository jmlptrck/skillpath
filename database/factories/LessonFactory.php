<?php

namespace Database\Factories;

use App\Models\LearningPath;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lesson> */
class LessonFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'learning_path_id' => LearningPath::factory(),
            'slug' => fake()->unique()->slug(),
            'title' => fake()->sentence(4),
            'position' => 1,
            'minutes' => 10,
            'body' => fake()->paragraph(),
        ];
    }
}
