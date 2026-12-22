<?php

namespace Database\Factories;

use App\Models\Assessment;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Assessment> */
class AssessmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'lesson_id' => Lesson::factory(),
            'slug' => fake()->unique()->slug(),
            'title' => fake()->sentence(3),
            'type' => 'quiz',
            'instructions' => 'Select one answer.',
            'questions' => [[
                'prompt' => 'Which verb reads data?',
                'choices' => ['GET', 'DELETE'],
                'answer' => 'GET',
                'explanation' => 'GET retrieves a resource.',
            ]],
        ];
    }
}
