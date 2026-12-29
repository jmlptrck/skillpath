<?php

namespace App\Models;

use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** @property-read string|null $completed_at */
#[Fillable(['learning_path_id', 'module_id', 'slug', 'title', 'position', 'minutes', 'body', 'difficulty', 'topic', 'keywords', 'course'])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['course' => 'boolean'];
    }

    /** @return BelongsTo<LearningPath, $this> */
    public function learningPath(): BelongsTo
    {
        return $this->belongsTo(LearningPath::class);
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** @return HasMany<Note, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function prerequisite(User $learner): ?self
    {
        if ($learner->free_study) {
            return null;
        }

        return self::where('learning_path_id', $this->learning_path_id)
            ->where('course', $this->course)
            ->where('position', '<', $this->position)
            ->whereDoesntHave('progress', fn ($query) => $query->where('user_id', $learner->id)->whereNotNull('completed_at'))
            ->oldest('position')->first();
    }

    /** @return HasMany<LessonProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    public function masteredBy(User $learner): bool
    {
        return ! $this->course || $learner->attempts()
            ->whereRelation('assessment', 'lesson_id', $this->id)->whereRelation('assessment', 'scope', 'lesson')
            ->whereNull('retry_of')->where('total', '>', 0)
            ->whereRaw('score * 5 >= total * 4')->exists();
    }

    /** @return HasOne<Assessment, $this> */
    public function assessment(): HasOne
    {
        return $this->hasOne(Assessment::class)->where('scope', 'lesson');
    }

    /** @return HasMany<Assessment, $this> */
    public function exams(): HasMany
    {
        return $this->hasMany(Assessment::class)->where('scope', '!=', 'lesson');
    }
}
