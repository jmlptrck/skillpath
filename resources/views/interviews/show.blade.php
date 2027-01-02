<x-layouts::app :title="$role">
    <div class="mx-auto max-w-4xl space-y-5 wrap-anywhere">
        <a href="{{route('interviews.index')}}" class="text-link">← Interview preparation</a>
        <h2 class="heading">{{ $role }} · {{ $interview->mode==='defense'?'Technical project defense':'Mock interview' }}</h2>
        @if(!$interview->submitted_at)
            <p>Use your own words and specific evidence. For coding prompts, write the code and explain how you would test it. Save before leaving. At timeout only saved answers are retained.</p>
        @else
            <p>Review the reasoning and compare it with your own experience. These are examples for self-assessment. No score has been assigned.</p>
        @endif
        <form action="{{route('interviews.save',compact('interview'))}}" method="post" class="space-y-4"
              @unless($interview->submitted_at) data-interview data-seconds="{{ $interview->deadline?max(0,$interview->deadline->timestamp-now()->timestamp):'' }}" @endunless>
            @csrf
            <input type="hidden" name="revision" value="{{$interview->revision}}">
            @unless($interview->submitted_at)
                <div class="card sticky top-0 z-10 flex flex-wrap items-center gap-3">
                    <strong role="timer">{{ $interview->deadline?'Timed':'Untimed' }}</strong>
                    <span role="status" class="text-sm"></span>
                    <button name="action" class="action ml-auto" value="save">Save draft</button>
                </div>
            @endunless
            @foreach($interview->paper as $i=>$q)
                <section class="card space-y-3">
                    <p class="eyebrow">{{ $i+1 }} · {{ $q['type'] }} · {{ $q['difficulty'] }}</p>
                    <h3 class="font-semibold">{{ $q['prompt'] }}</h3>
                    @if($interview->submitted_at)
                        <p class="whitespace-pre-wrap">Your answer · {{ $interview->answers[$i]??'No answer recorded' }}</p>
                        <p><strong>Interviewer’s aim</strong> · {{ $q['purpose'] }}</p>
                        <p><strong>Suggested response</strong> · {{ $q['answer'] }}</p>
                        <p><strong>Watch for</strong> · {{ $q['mistake'] }}</p>
                        <p><strong>Follow-up</strong> · {{ $q['follow'] }}</p>
                        @if(isset($topics[$q['lesson']]))
                            <details><summary class="text-link cursor-pointer">Concepts and explanation</summary>
                                <p>{{ $topics[$q['lesson']]['terms'] }}</p>
                                <p>{{ $topics[$q['lesson']]['discussion'] }}</p>
                                <a class="text-link block" href="{{ route('lessons.show',['lesson'=>$q['lesson']]) }}">Review · {{ $topics[$q['lesson']]['title'] }}</a>
                            </details>
                        @endif
                    @else
                        <label class="block">Answer {{ $i+1 }}<textarea name="answers[{{ $i }}]" rows="4" maxlength="3000" class="field mt-1 block w-full">{{ $interview->answers[$i]??'' }}</textarea></label>
                    @endif
                </section>
            @endforeach
            @if($interview->submitted_at)
                <label class="block">Self-evaluation and improvement areas · What was correct, what evidence was missing and what will you practice?
                    <textarea name="reflection" required minlength="10" maxlength="4000" rows="4" class="field mt-2 block w-full">{{ $interview->reflection }}</textarea>
                </label>
                <button class="primary" name="action" value="review">Save improvement areas</button>
            @else
                <button class="primary" name="action" value="finish">Submit interview</button>
            @endif
        </form>
    </div>
</x-layouts::app>
