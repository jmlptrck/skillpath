<x-layouts::app title="My portfolio">
    <div class="portfolio space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="heading">{{ auth()->user()->name }} · My portfolio</h2>
            <button class="action print:hidden" onclick="window.print()">Print or save PDF</button>
        </header>
        <details class="card print:hidden" @if($errors->any()) open @endif>
            <summary class="cursor-pointer font-bold">Add completed project</summary>
            <form class="mt-4 grid gap-4 text-sm md:grid-cols-2" enctype="multipart/form-data" method="post" action="{{route('portfolio.store')}}">
                @csrf
                <label>Project title<input class="field block w-full" name="title" value="{{old('title')}}" required></label>
                <label>Category<select class="field block w-full" name="category">@foreach($categories as $category)<option @selected(old('category')===$category)>{{ $category }}</option>@endforeach</select></label>
                <label>Completed<input type="date" name="completed" class="field block w-full" value="{{old('completed',now('Asia/Manila')->toDateString())}}" required></label>
                <label>GitHub repository (optional)<input name="github" type="url" class="field block w-full" value="{{old('github')}}"></label>
                @foreach($fields as $key=>$label)
                    <label>{{ $label }}<textarea name="{{ $key }}" @required($loop->iteration<=3) class="field block w-full">{{old($key)}}</textarea></label>
                @endforeach
                <label>Screenshot · PNG or JPEG up to 2 MB<input name="screenshot" type="file" class="block w-full" accept=".png,.jpg,.jpeg"></label>
                <label>Deliverable · up to 4 MB<input name="deliverable" type="file" class="block w-full" accept=".py,.txt,.csv,.ipynb,.pdf"></label>
                <button class="primary">Save project</button>
            </form>
        </details>
        @forelse($entries->groupBy('category') as $category=>$group)
            <h3 class="text-lg font-bold">{{ $category }}</h3>
            @foreach($group as $entry)
                <article class="card space-y-2 wrap-anywhere">
                    <p class="eyebrow">{{ $entry->completed }}</p>
                    <h4 class="text-xl font-bold">{{ $entry->title }}</h4>
                    @if(isset($entry->files['screenshot']))<img class="max-h-72 max-w-full" alt="Screenshot of {{ $entry->title }}" src="{{ route('portfolio.file', ['entry'=>$entry,'kind'=>'screenshot']) }}">@endif
                    @foreach($fields as $field=>$label)
                        @if(filled($entry->details[$field]??null))<p><strong>{{ $label }}</strong> · {{ $entry->details[$field] }}</p>@endif
                    @endforeach
                    @if($entry->details['github']??null)<a class="text-link block" rel="noreferrer" href="{{ $entry->details['github'] }}">{{ $entry->details['github'] }}</a>@endif
                    @if(isset($entry->files['deliverable']))<a class="text-link block print:hidden" href="{{route('portfolio.file',['entry'=>$entry,'kind'=>'deliverable'])}}">Download deliverable</a>@endif
                </article>
            @endforeach
        @empty
            <p class="muted print:hidden">Save a finished project to start your portfolio. Only you can access its files.</p>
        @endforelse
        <section class="space-y-3">
            <h3 class="text-lg font-bold">Skills mastery</h3>
            <a class="text-link print:hidden" href="{{ route('skills') }}">View skill evidence and next requirements</a>
            <p class="text-sm">Final examination accuracy by module. Each distinct question counts once using the latest submitted answer. This measures knowledge checks only. At least five questions are needed for a percentage.</p>
            <div class="grid gap-2 sm:grid-cols-2">
            @foreach($skills as $label=>[$correct,$count])
                <div class="flex flex-wrap justify-between gap-1 border-b border-slate-400/30 py-2 text-sm">
                    <strong>{{ $label }}</strong>
                    <span>{{ $count>=5?round(100*$correct/$count,1).'%':'Limited evidence' }} · {{ $correct }}/{{ $count }}</span>
                </div>
            @endforeach
            </div>
        </section>
        @forelse($certificates as $track=>$certificate)
            <section class="card space-y-4 border-2 text-center break-before-page">
                <h3 class="heading">SkillPath learning completion certificate</h3>
                <p class="text-xl font-bold">{{ auth()->user()->name }}</p>
                <p>Completed {{ $certificate['lessons'] }} numbered lessons in {{ $track==='python'?'Python for Business Analytics':'Laravel Web Development' }} on {{ $certificate['date'] }}.</p>
                <p>{{ $certificate['id'] }}</p>
                @if($certificate['achievements'])<p>Earned achievements · {{ $certificate['achievements'] }}</p>@endif
                <p class="text-xs">Personal learning record issued by SkillPath. No professional accreditation or university qualification is conferred.</p>
            </section>
        @empty
            <p class="muted print:hidden">Finish all numbered lessons in a path to unlock its SkillPath learning completion certificate.</p>
        @endforelse
    </div>
</x-layouts::app>
