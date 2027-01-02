<?php

namespace App\Http\Controllers;

use App\Coding\Exercises;
use App\Coding\Independence;
use App\Coding\ReviewRubric;
use App\Learning\LearningRewards;
use App\Models\CodingCheck;
use App\Models\CodingReview;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CodingReviewController extends Controller
{
    private function own(User $user, int $id): CodingCheck
    {
        $check = CodingCheck::whereRelation('workspace', 'user_id', $user->id)
            ->where('submitted', true)->whereNotNull('matched')->with(['workspace', 'review'])->findOrFail($id);
        [$kind, $ref] = explode('/', $check->workspace->context);
        abort_unless($kind === 'drill', 404);
        abort_if($user->codingWorkspaces()->where('context', 'like', "drill/$ref/exam/%")
            ->whereNull('submitted_at')->where('deadline', '>', now())->exists(), 423);

        return $check;
    }

    private function designated(Team $team): ?User
    {
        return $team->members()->whereKey(config('adaptive.reviewer'))->whereNotNull('email_verified_at')->first();
    }

    public function evidence(Request $request, string $currentTeam, int $check): View
    {
        $user = $request->user();
        $check = $this->own($user, $check);
        $team = $user->currentTeam()->firstOrFail();
        $reviewer = $this->designated($team);
        $share = $reviewer && ! $reviewer->is($user) && ! $check->review
            ? URL::temporarySignedRoute('coding.share', now()->addMinutes(30), ['check' => $check->id, 'reviewer' => $reviewer->id]) : null;

        return $this->page($check, false, compact('reviewer', 'share', 'team'));
    }

    public function share(Request $request, string $currentTeam, int $check): RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        $user = $request->user();
        $entry = $this->own($user, $check);
        $team = $user->currentTeam()->firstOrFail();
        $reviewer = $this->designated($team);
        abort_unless($reviewer && ! $reviewer->is($user) && (string) $reviewer->id === $request->query('reviewer'), 403);
        $request->validate(['consent' => 'accepted']);
        $review = $entry->review()->firstOrCreate([], ['ticket' => (string) Str::uuid(), 'team_id' => $team->id, 'reviewer_id' => $reviewer->id]);
        abort_unless($review->wasRecentlyCreated, 409);

        return to_route('coding.evidence', compact('check'));
    }

    public function withdraw(Request $request, string $currentTeam, int $check, string $ticket): RedirectResponse
    {
        $entry = $this->own($request->user(), $check);
        abort_unless($entry->review()->where('ticket', $ticket)->whereNull('finalized_at')->delete() === 1, 409);

        return to_route('coding.evidence', compact('check'));
    }

    /** @return Builder<CodingReview> */
    private function pending(User $user): Builder
    {
        abort_unless($user->id === config('adaptive.reviewer'), 403);
        $team = $user->currentTeam()->firstOrFail();
        $query = CodingReview::where('reviewer_id', $user->id)->where('team_id', $team->id)
            ->whereNull('finalized_at')->whereRelation('check.workspace', 'user_id', '!=', $user->id)
            ->whereRelation('check.workspace.user.teams', 'teams.id', $team->id)->with('check.workspace');

        foreach ($user->codingWorkspaces()->whereNull('submitted_at')->where('deadline', '>', now())->get() as $open) {
            $ref = explode('/', $open->context)[1];
            $query->whereRelation('check.workspace', 'context', 'not like', "drill/$ref/%");
        }

        return $query;
    }

    public function inbox(Request $request): View
    {
        return view('coding.inbox', ['requests' => $this->pending($request->user())->oldest('id')->paginate(10)]);
    }

    public function read(Request $request, string $currentTeam, string $ticket): View
    {
        $review = $this->pending($request->user())->where('ticket', $ticket)->firstOrFail();

        return $this->page($review->check, true, ['ticket' => $ticket]);
    }

    /** @param array<string,mixed> $extra */
    private function page(CodingCheck $check, bool $grading, array $extra): View
    {
        [$kind, $ref, $task, $version] = explode('/', $check->workspace->context);
        $exercise = app(Exercises::class)->resolve($check->workspace->user, $kind, $ref, $task);
        abort_unless($exercise['version'] === $version, 409, 'This exercise version has changed.');
        $criteria = ReviewRubric::criteria($ref);

        return view('coding.evidence', $extra + compact('check', 'criteria', 'exercise', 'grading', 'ref', 'task', 'version'));
    }

    public function grade(Request $request, string $currentTeam, string $ticket, LearningRewards $rewards): RedirectResponse
    {
        DB::transaction(function () use ($request, $ticket, $rewards) {
            $review = $this->pending($request->user())->where('ticket', $ticket)->firstOrFail();
            $entry = $review->check;
            $workspace = $entry->workspace;
            [, $ref, $task] = explode('/', $workspace->context);
            $keys = implode(',', array_keys(ReviewRubric::criteria($ref)));
            $data = $request->validate([
                'decisions' => ['required', 'array:'.$keys, 'required_array_keys:'.$keys],
                'decisions.*' => ['required', 'string', Rule::in(array_keys(ReviewRubric::MARKS))],
                'advice' => 'required|string|min:15|max:2000',
            ]);
            $score = $entry->automaticPoints() + ReviewRubric::points($data['decisions']);
            abort_unless($review->newQuery()->whereKey($review->id)->whereNull('finalized_at')->update([
                'decisions' => json_encode($data['decisions'], JSON_THROW_ON_ERROR),
                'advice' => $data['advice'], 'score' => $score, 'finalized_at' => now(),
            ]) === 1, 409);
            if ($score >= 80 && Independence::unaided($task) && ! $entry->hints) {
                $rewards->investigation($workspace->user, $ref, $workspace->title, $entry->created_at);
            }
        });

        return to_route('coding.inbox')->with('reviewed', 'Review saved. The learner can read your feedback in Coding history.');
    }
}
