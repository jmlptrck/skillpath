<x-layouts::app title="Dataset generator">
    @include('practice.nav')
    <div class="grid items-start gap-5 lg:grid-cols-3">
        <form class="card space-y-5 lg:col-span-2" method="post" action="{{ route('practice.generate') }}" x-data="{busy:false,custom:@js((bool)old('custom')),level:@js(old('difficulty','Intermediate'))}" @submit="busy=true">
            @csrf
            <h2 class="heading">Build a practice ledger</h2>
            <p class="muted text-sm">Each case includes a fictional Philippine operation, a transaction ledger and an account lookup. The generator saves your configuration to practice history. Files are recreated on demand.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <label>Industry<select name="industry" class="field mt-1 block w-full">
                    @foreach(array_keys($spec['profiles']) as $name)<option @selected(old('industry')===$name)>{{ $name }}</option>@endforeach
                </select></label>
                <label>Difficulty<select class="field mt-1 block w-full" name="difficulty" x-model="level">
                    @foreach([...array_keys($spec['levels']),'Random'] as $name)<option>{{ $name }}</option>@endforeach
                </select></label>
                <label>Records · 50 to 50,000<input type="number" list="sizes" class="field mt-1 block w-full" min="50" max="50000" name="size" required value="{{ old('size',500) }}"></label>
                <datalist id="sizes">@foreach([50,100,250,500,1000,2500,5000,10000,25000,50000] as $n)<option value="{{ $n }}"></option>@endforeach</datalist>
                <label>Seed · optional<input type="number" min="0" max="2147483647" name="seed" class="field mt-1 block w-full" placeholder="Choose for me" value="{{ old('seed') }}"></label>
            </div>
            <div x-show="level!=='Clean'" class="space-y-3">
                <label class="font-semibold"><input type="checkbox" value="1" name="custom" x-model="custom"> Customize issue percentages</label>
                <div x-show="!custom" class="muted text-sm">
                    @foreach($spec['levels'] as $name=>$kinds)
                        @if($kinds)<p x-show="level==='{{ $name }}'">2% each · {{ implode(', ',array_map(fn($k)=>$spec['issues'][$k],$kinds)) }}</p>@endif
                    @endforeach
                    <p x-show="level==='Random'">The seed selects a reproducible difficulty, including the possibility of a clean dataset.</p>
                </div>
                <fieldset x-show="custom" :disabled="!custom || level==='Clean'" class="grid gap-3 sm:grid-cols-2">
                    <legend class="muted mb-3 text-sm">Use whole percentages per issue. Zero turns an issue off. Counts round to the nearest row. Two verified rows are reserved. Each remaining row can have one injected problem. Clean always disables problems.</legend>
                    @foreach($spec['issues'] as $key=>$label)
                        <label class="flex items-center justify-between gap-2 text-sm">{{ $label }} (%)
                            <input type="number" min="0" max="95" class="field w-20" name="rates[{{ $key }}]" value="{{ old('rates.'.$key,0) }}">
                        </label>
                    @endforeach
                </fieldset>
            </div>
            <button class="primary" :disabled="busy" x-text="busy?'Generating…':'Generate dataset'">Generate dataset</button>
        </form>
        <aside class="card space-y-4">
            <h2 class="heading">Recent datasets</h2>
            @forelse($recent as $item)
                <a class="text-link block" href="{{ route('practice.show',['run'=>$item]) }}" wire:navigate>{{ $item->title }} · Seed {{ $item->seed }}</a>
            @empty
                <p class="muted text-sm">Your last five generated cases will appear here.</p>
            @endforelse
            <p class="muted text-sm">Use the same settings and seed to recreate a table. Choose a new seed to keep the brief and change the records.</p>
        </aside>
    </div>
</x-layouts::app>
