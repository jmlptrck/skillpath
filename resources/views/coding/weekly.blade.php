<x-layouts::app title="Weekly mixed assessment">
    <a class="text-link" href="{{ route('coding.next',compact('track')) }}" wire:navigate>Back to {{ ucfirst($track) }} recommendations</a>
    <p class="my-4">Week {{ $week }} · A practice check from your priority topics and available lessons. This carries no XP and leaves your quiz history unchanged.</p>
    @if($answers)<h2 class="heading">Matched {{ $score }} of {{ count($items) }}</h2>@endif
    <form method="post" class="space-y-4" action="{{ route('coding.weekly',compact('track')) }}">
        @csrf
        <input type="hidden" name="set" value="{{ $key }}">
        @forelse($items as $i=>$entry)
            @php($q=$entry['question'])
            <fieldset class="card min-w-0 space-y-2">
                <legend class="text-sm font-bold">{{ $i+1 }} · {{ $entry['title'] }}</legend>
                <p class="whitespace-pre-wrap wrap-anywhere">{{ $q['prompt'] }}</p>
                @if($answers)
                    <p>Your response · {{ $answers[$i] }}</p>
                    <p>Expected · {{ $q['answer'] }}</p><p>{{ $q['explanation'] }}</p>
                @elseif(isset($q['choices']))
                    @foreach($q['choices'] as $option)
                        <label class="block"><input type="radio" required name="answers[{{ $i }}]" value="{{ $option }}"> {{ $option }}</label>
                    @endforeach
                @else
                    <label class="block">Your answer<input required class="field w-full" name="answers[{{ $i }}]" maxlength="2000"></label>
                @endif
            </fieldset>
        @empty<p>There are no unlocked lesson quizzes for this track yet.</p>@endforelse
        @if(!$answers && $items)<button class="primary">Check answers</button>@endif
    </form>
</x-layouts::app>
