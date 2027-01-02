<?php

namespace App\Http\Controllers;

use App\Learning\SkillMatrix;
use App\Models\SkillChallenge;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SkillChallengeController extends Controller
{
    private function reviewer(Team $team): ?User
    {
        return $team->members()->whereKey(config('adaptive.reviewer'))->whereNotNull('email_verified_at')->first();
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $team = $user->currentTeam()->firstOrFail();
        $reviewer = $this->reviewer($team);
        $canReview = $reviewer?->is($user);
        $invite = $reviewer && ! $canReview
            ? URL::temporarySignedRoute('practicals.request', now()->addHour(), ['reviewer' => $reviewer->id]) : null;
        $skills = array_keys(SkillMatrix::WEB + SkillMatrix::ANALYTICS);
        $criteria = SkillChallenge::CRITERIA;
        $own = $user->skillChallenges()->where('team_id', $team->id)->orderByRaw('closed_at IS NOT NULL')->latest('id')->paginate(8);
        $pending = $canReview ? SkillChallenge::where('team_id', $team->id)->where('reviewer_id', $user->id)
            ->where('user_id', '!=', $user->id)->whereNull('closed_at')->whereRelation('user.teams', 'teams.id', $team->id)
            ->with('user:id,name')->oldest('id')->paginate(8, ['*'], 'inbox')->withQueryString() : null;

        return view('personal.practicals', compact('own', 'pending', 'invite', 'skills', 'criteria', 'reviewer'));
    }

    public function requestBrief(Request $request): RedirectResponse
    {
        $user = $request->user();
        $team = $user->currentTeam()->firstOrFail();
        $reviewer = $this->reviewer($team);
        abort_unless($request->hasValidSignature() && $reviewer && ! $reviewer->is($user) && (string) $reviewer->id === $request->query('reviewer'), 403);
        $input = $request->validate(['consent' => 'accepted', 'skill' => ['required', 'string', Rule::in(array_keys(SkillMatrix::WEB + SkillMatrix::ANALYTICS))]]);
        $skill = $input['skill'];
        $user->skillChallenges()->firstOrCreate(['active' => "$team->id/$user->id/$skill"], ['team_id' => $team->id, 'reviewer_id' => $reviewer->id, 'skill' => $skill]);

        return to_route('practicals.index')->with('status', 'Request recorded. Your reviewer can now prepare your brief.');
    }

    public function update(Request $request, string $currentTeam, int $challenge): RedirectResponse
    {
        $user = $request->user();
        $team = $user->currentTeam()->firstOrFail();
        $query = SkillChallenge::where('team_id', $team->id)->whereKey($challenge)->whereNull('closed_at');
        $row = (clone $query)->firstOrFail();
        $action = $request->input('action');
        if ($row->user_id === $user->id) {
            if ($action === 'withdraw') {
                $changes = ['closed_at' => now(), 'active' => null];
            } elseif ($action === 'start' && $row->brief && ! $row->started_at) {
                $query->whereNull('started_at');
                $changes = ['started_at' => now()];
            } elseif ($action === 'submit' && $row->started_at && ! $row->submitted_at) {
                $data = $request->validate(['evidence' => 'required|string|min:100|max:20000', 'assisted' => 'required|boolean', 'consent' => 'accepted']);
                $query->whereNull('submitted_at');
                $changes = ['submitted_at' => now(), 'evidence' => $data['evidence'], 'assisted' => $data['assisted'], 'evidence_key' => $this->fingerprint($data['evidence'])];
            } else {
                abort(409);
            }
        } else {
            abort_unless($row->reviewer_id === $user->id && $this->reviewer($team)?->is($user) && $team->members()->whereKey($row->user_id)->exists(), 404);
            if ($action === 'issue' && ! $row->brief) {
                $brief = $request->validate(['brief' => 'required|string|min:100|max:4000', 'original' => 'accepted'])['brief'];
                $query->whereNull('brief');
                $changes = ['brief' => $brief, 'brief_key' => $this->fingerprint($brief)];
            } elseif ($action === 'review' && $row->submitted_at) {
                $keys = implode(',', array_keys(SkillChallenge::CRITERIA));
                $data = $request->validate([
                    'decisions' => ['required', 'array:'.$keys, 'required_array_keys:'.$keys],
                    'decisions.*' => 'required|string|in:yes,no',
                    'feedback' => 'required|string|min:40|max:3000',
                ]);
                if ($row->assisted && $data['decisions']['independent'] === 'yes') {
                    throw ValidationException::withMessages(['decisions' => 'This submission records assistance. Mark the independent criterion as unmet.']);
                }
                $changes = ['decisions' => json_encode($data['decisions'], JSON_THROW_ON_ERROR), 'feedback' => $data['feedback'], 'closed_at' => now(), 'active' => null];
            } else {
                abort(409);
            }
        }
        try {
            abort_unless($query->update($changes) === 1, 409);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['duplicate' => 'This learner has already used that brief or evidence. A new practical requires original work.']);
        }

        return to_route('practicals.index')->with('status', 'Practical updated.');
    }

    private function fingerprint(string $text): string
    {
        return hash('sha256', mb_strtolower((string) preg_replace('/\s+/u', '', $text)));
    }
}
