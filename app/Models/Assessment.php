<?php

namespace App\Models;

use Closure;
use Database\Factories\AssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property list<array{prompt: string, choices?: list<string>, answer: string, explanation: string, topic?: string, lesson?: string, format?: string}> $questions */
#[Fillable(['lesson_id', 'slug', 'title', 'type', 'instructions', 'questions', 'scope'])]
#[Hidden(['questions'])]
class Assessment extends Model
{
    /** @use HasFactory<AssessmentFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['questions' => 'array'];
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /** @return HasMany<Attempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function requiredLesson(User $user): ?Lesson
    {
        $lesson = $this->lesson;
        if (! $lesson->course || $user->free_study) {
            return null;
        }
        if ($prior = $lesson->prerequisite($user)) {
            return $prior;
        }

        return $this->scope !== 'lesson' && ! $user->progress()->whereBelongsTo($lesson)->whereNotNull('completed_at')->exists()
            ? $lesson : null;
    }

    /**
     * @param  array<string, mixed>  $question
     * @param  string|array<int,string>  $answer
     */
    public static function canonical(array $question, string|array $answer): string
    {
        return is_array($answer) ? implode(' · ', array_intersect($question['choices'], $answer)) : $answer;
    }

    /** @param array<string, mixed> $question */
    public static function correct(array $question, string $answer): bool
    {
        if (($question['format'] ?? null) === 'text') {
            return trim($answer) === $question['answer'];
        }

        if (($question['format'] ?? null) === 'code') {
            $normalize = fn (string $source) => preg_replace('/\s+/', '', str_replace('"', "'", $source));

            return $normalize($answer) === $normalize($question['answer']);
        }

        return isset($question['choices'])
            ? $answer === $question['answer']
            : is_numeric($answer) && (float) $answer === (float) $question['answer'];
    }

    /**
     * @param  array<string, mixed>  $question
     * @return list<string|Closure>
     */
    public static function answerRules(array $question): array
    {
        // Compare literal code tokens directly. CSV validation rules can absorb a trailing backslash.
        $allowed = static function (string $attribute, mixed $value, Closure $fail) use ($question): void {
            $seen = [];
            foreach (is_array($value) ? $value : [$value] as $choice) {
                if (! is_string($choice) || ! in_array($choice, $question['choices'], true) || isset($seen[$choice])) {
                    $fail('Choose each answer from the available options at most once.');

                    return;
                }
                $seen[$choice] = true;
            }
        };

        return match (true) {
            ($question['format'] ?? null) === 'multi' => ['required', 'array', 'list', 'min:1', 'max:'.count($question['choices']), $allowed],
            ($question['format'] ?? null) === 'text' => ['required', 'string', 'max:250'],
            isset($question['choices']) => ['required', 'string', $allowed],
            ($question['format'] ?? null) === 'code' => ['required', 'string', 'max:250'],
            default => ['required', 'string', 'max:12', 'regex:/^\d+(\.\d{1,2})?$/'],
        };
    }
}
