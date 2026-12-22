<?php

namespace App\Models;

use Database\Factories\LearningPathFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['slug', 'title', 'summary'])]
class LearningPath extends Model
{
    /** @use HasFactory<LearningPathFactory> */
    use HasFactory;

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->chaperone()->orderByDesc('course')->orderBy('position');
    }

    public function completedCount(): int
    {
        return $this->lessons->filter(fn (Lesson $lesson) => $lesson->isComplete())->count();
    }

    /** @return HasMany<Module, $this> */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class);
    }

    public function percent(): int
    {
        return (int) round(100 * $this->completedCount() / max(1, $this->lessons->count()));
    }

    public function nextLesson(): ?Lesson
    {
        return $this->lessons->first(fn (Lesson $lesson) => ! $lesson->isComplete());
    }
}
