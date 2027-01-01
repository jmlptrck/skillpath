@props(['exam','action','diagnostic'=>false])
<form data-final data-revision="{{ $exam->revision }}" data-seconds="{{ $exam->deadline?max(0,$exam->deadline->timestamp-now()->timestamp):'' }}" action="{{$action}}" method="post" class="space-y-4">
    @csrf
    <div class="flex flex-wrap items-center gap-4 text-sm"><strong data-clock>Untimed</strong><span data-left></span><span role="status" data-save></span></div>
    <div class="flex flex-wrap gap-1" aria-label="Question navigation">
        @foreach($exam->paper as $i=>$q)<button class="size-9 rounded-md border text-xs" type="button" data-jump="{{ $i }}">{{ $i+1 }}</button>@endforeach
    </div>
    <p class="muted text-xs">✓ Answered · ⚑ Flagged</p>
    @foreach($exam->paper as $i=>$q)
        <fieldset class="card min-w-0 space-y-3" data-question @if($i) hidden @endif>
            <legend class="text-sm font-bold">Question {{ $i+1 }} · {{ $q['kind'] ?? $q['difficulty'] }}</legend>
            <pre class="whitespace-pre-wrap wrap-anywhere">{{ $q['prompt'] }}</pre>
            @if(isset($q['choices']))
                @foreach($q['choices'] as $choice)
                    <label class="block cursor-pointer wrap-anywhere"><input name="a{{ $i }}" type="radio" value="{{ $choice }}" @checked(($exam->answers[$i]??null)===$choice)> {{ $choice }}</label>
                @endforeach
            @else
                <label>Answer<textarea class="field block w-full" maxlength="250" name="a{{ $i }}">{{ $exam->answers[$i]??'' }}</textarea></label>
            @endif
            <label class="block text-sm"><input type="checkbox" @checked(in_array($i,$exam->flags,true))> Flag for review</label>
        </fieldset>
    @endforeach
    <div class="flex flex-wrap gap-2"><button class="action" type="button" data-prev>Previous</button><button class="action" type="button" data-next>Next</button><button class="primary ml-auto">{{ $diagnostic?'Submit assessment':'Submit exam' }}</button></div>
</form>
