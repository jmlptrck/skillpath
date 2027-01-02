<?php

namespace App\Models;

use App\Concerns\HasTeams;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property int|null $current_team_id
 * @property CarbonInterface|null $last_pulse_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team|null $currentTeam
 * @property-read Collection<int, Team> $ownedTeams
 * @property-read Collection<int, Membership> $teamMemberships
 * @property-read Collection<int, Team> $teams
 */
#[Fillable(['name', 'email', 'password', 'current_team_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasTeams, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @return HasMany<StudyPlan,$this> */
    public function studyPlans(): HasMany
    {
        return $this->hasMany(StudyPlan::class);
    }

    /** @return HasMany<DailySession,$this> */
    public function dailySessions(): HasMany
    {
        return $this->hasMany(DailySession::class);
    }

    /** @return HasMany<DiagnosticAttempt,$this> */
    public function diagnostics(): HasMany
    {
        return $this->hasMany(DiagnosticAttempt::class);
    }

    /** @return HasMany<SkillChallenge, $this> */
    public function skillChallenges(): HasMany
    {
        return $this->hasMany(SkillChallenge::class);
    }

    /** @return HasMany<MockInterview, $this> */
    public function interviews(): HasMany
    {
        return $this->hasMany(MockInterview::class);
    }

    /** @return HasMany<ProjectStep,$this> */
    public function projectSteps(): HasMany
    {
        return $this->hasMany(ProjectStep::class);
    }

    /** @return HasMany<PortfolioEntry,$this> */
    public function portfolioEntries(): HasMany
    {
        return $this->hasMany(PortfolioEntry::class);
    }

    /** @return HasMany<FinalSitting,$this> */
    public function finalSittings(): HasMany
    {
        return $this->hasMany(FinalSitting::class);
    }

    /** @return HasMany<LessonProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /** @return HasMany<CaseSubmission, $this> */
    public function caseSubmissions(): HasMany
    {
        return $this->hasMany(CaseSubmission::class);
    }

    /** @return HasMany<CodingVisit, $this> */
    public function codingVisits(): HasMany
    {
        return $this->hasMany(CodingVisit::class);
    }

    /** @return HasMany<CodingWorkspace, $this> */
    public function codingWorkspaces(): HasMany
    {
        return $this->hasMany(CodingWorkspace::class);
    }

    /** @return HasMany<PracticeRun, $this> */
    public function practiceRuns(): HasMany
    {
        return $this->hasMany(PracticeRun::class);
    }

    /** @return HasMany<ExerciseSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(ExerciseSubmission::class);
    }

    /** @return HasMany<Attempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    /** @return HasMany<Note, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /** @return HasMany<Bookmark, $this> */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /** @return HasMany<StudyDay, $this> */
    public function studyDays(): HasMany
    {
        return $this->hasMany(StudyDay::class);
    }

    /** @return HasMany<Reward, $this> */
    public function rewards(): HasMany
    {
        return $this->hasMany(Reward::class);
    }

    /** @return HasMany<Achievement, $this> */
    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_pulse_at' => 'datetime',
            'free_study' => 'boolean',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
