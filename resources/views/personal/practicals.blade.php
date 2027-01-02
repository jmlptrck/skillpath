<x-layouts::app title="Skill practicals">
    <div class="mx-auto max-w-3xl space-y-5 wrap-anywhere">
        <a class="text-link" href="{{ route('skills') }}">← Skills mastery</a>
        <h2 class="heading">Observed practicals</h2>
        <p>Agree on a session with a separate reviewer in your team. Work in a local practice folder. Use fictional data and keep credentials and personal information out of your evidence. SkillPath stores text only and never runs it.</p>
        @if(session('status'))<p role="status">{{session('status')}}</p>@endif
        @if($errors->any())<div role="alert" class="card">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        @if($invite)
            <form class="card space-y-3" method="post" action="{{ $invite }}">@csrf
                <label class="block">Request a new task for
                    <select required name="skill" class="field block w-full">
                        @foreach($skills as $skill)<option @selected(request('skill')===$skill)>{{ $skill }}</option>@endforeach
                    </select>
                </label>
                <label class="block"><input type="checkbox" name="consent" required> Share my name and requested skill with {{ $reviewer->name }} in this team.</label>
                <button class="primary">Request practical</button>
            </form>
        @elseif(!$pending)
            <p class="card">No separate reviewer is configured in this team. You can continue practising. To arrange an observed practical, follow the reviewer setup in README.md.</p>
        @endif
        @if($pending)
            <h3 class="font-bold">Reviewer inbox</h3>
            @forelse($pending as $task)
                <section class="card space-y-3">
                    <h4 class="font-bold">{{ $task->user->name }} · {{ $task->skill }} · #{{ $task->id }}</h4>
                    @if(!$task->brief)
                        <form method="post" action="{{ route('practicals.update',['challenge'=>$task]) }}" class="space-y-3">@csrf
                            <label>Write a new task. Give a specific situation, inputs, constraints, required output and acceptance tests. Reserve a surprise change for the live demonstration.
                                <textarea name="brief" class="field block w-full" required rows="6" minlength="100" maxlength="4000"></textarea>
                            </label>
                            <label class="block"><input type="checkbox" name="original" required> This learner has never attempted or seen this problem.</label>
                            <button class="action" name="action" value="issue">Issue once</button>
                        </form>
                    @else
                        <p class="whitespace-pre-wrap">{{ $task->brief }}</p>
                        @if($task->submitted_at)
                            <p>{{ $task->assisted?'Assistance disclosed':'Learner reports no assistance' }} · {{ $task->started_at->timezone('Asia/Manila') }} to {{ $task->submitted_at->timezone('Asia/Manila') }}</p>
                            <pre class="overflow-auto whitespace-pre-wrap">{{ $task->evidence }}</pre>
                            <form method="post" action="{{ route('practicals.update',['challenge'=>$task]) }}" class="space-y-3">@csrf
                                <p>Judge observable results. Require a new live change for independent verification. Mark anything you could not observe as unmet.</p>
                                @foreach($criteria as $key=>$label)
                                    <label class="block">{{ $label }}
                                        <select class="field" name="decisions[{{ $key }}]" required>
                                            <option value="">Select</option><option value="no">Unmet</option>
                                            @unless($key==='independent' && $task->assisted)<option value="yes">Demonstrated</option>@endunless
                                        </select>
                                    </label>
                                @endforeach
                                <label>Record what you observed, the live change, tests and next steps
                                    <textarea class="field block w-full" rows="4" name="feedback" required minlength="40" maxlength="3000"></textarea>
                                </label>
                                <button class="primary" name="action" value="review">Finalize review</button>
                            </form>
                        @else
                            <p>{{ $task->started_at?'Demonstration started':'Awaiting first opening' }}</p>
                        @endif
                    @endif
                </section>
            @empty<p>No reviews pending.</p>@endforelse
            {{ $pending->links() }}
        @endif
        @if($own->total() || !$pending)
            <h3 class="font-bold">Your practicals in this team</h3>
            @forelse($own as $task)
                <section class="card space-y-3">
                    <h4 class="font-bold">{{ $task->skill }} · #{{ $task->id }} · {{ $task->created_at->timezone('Asia/Manila')->toDateString() }}</h4>
                    @if($task->started_at)
                        <p class="whitespace-pre-wrap">{{ $task->brief }}</p>
                        @if($task->submitted_at)
                            <details><summary class="cursor-pointer">Your submitted evidence</summary><pre class="overflow-auto whitespace-pre-wrap">{{ $task->evidence }}</pre></details>
                            @if($task->decisions)
                                @foreach($criteria as $key=>$label)
                                    <p><strong>{{ $task->decisions[$key]==='yes'?'Demonstrated':'Unmet' }}</strong> · {{ $label }}</p>
                                @endforeach
                                <p class="whitespace-pre-wrap">{{ $task->feedback }}</p>
                            @elseif(!$task->closed_at)<p>Awaiting your reviewer.</p>@endif
                        @elseif(!$task->closed_at)
                            <form method="post" action="{{ route('practicals.update',['challenge'=>$task]) }}" class="space-y-3">@csrf
                                <label>Show your implementation, test results, method, trade-offs and consequences. Keep a local copy before submitting once.
                                    <textarea class="field block w-full" name="evidence" required minlength="100" maxlength="20000" rows="8"></textarea>
                                </label>
                                <label>Did you use help, hints or a known solution?
                                    <select class="field" name="assisted" required><option value="">Select</option><option value="1">Yes</option><option value="0">No</option></select>
                                </label>
                                <label class="block"><input type="checkbox" name="consent" required> Share this evidence and assistance declaration with the assigned reviewer.</label>
                                <button class="primary" name="action" value="submit">Submit evidence</button>
                            </form>
                        @endif
                    @elseif(!$task->closed_at && $task->brief)
                        <p>Start with your reviewer present. The first opening is recorded.</p>
                        <form action="{{ route('practicals.update',['challenge'=>$task]) }}" method="post">@csrf<button class="primary" name="action" value="start">Reveal and start</button></form>
                    @elseif(!$task->closed_at)<p>Waiting for a new brief.</p>@endif
                    @if(!$task->closed_at)
                        <form method="post" action="{{ route('practicals.update',['challenge'=>$task]) }}">@csrf<button class="text-link" name="action" value="withdraw">Withdraw and end reviewer access</button></form>
                    @elseif(!$task->decisions)<p>Withdrawn</p>@endif
                </section>
            @empty<p>No requests yet.</p>@endforelse
            {{ $own->links() }}
        @endif
    </div>
</x-layouts::app>
