<x-layouts::app title="Cleaning simulator">
    <div class="space-y-4">
        <a class="text-link" href="{{ route('practice.show',compact('run')) }}">← {{ $attempt->title }}</a>
        <h2 class="heading">Cleaning simulator</h2>
        <p class="muted text-sm">Each operation runs on a copy of your generated ledger. Changes are reversible. History stays in this session. Download it before signing out. ∅ indicates missing data. The summary uses all rows.</p>
        @if(!in_array('features',array_column($state['steps'],'op')) && count($state['steps'])<25)
            <form method="post" class="card space-y-3 text-sm" action="{{route('practice.clean',compact('run'))}}">
                @csrf
                <input type="hidden" name="revision" value="{{ $state['revision'] }}">
                <label class="block font-bold">Operation
                    <select class="field mt-1 block w-full min-w-0" name="op" onchange="document.getElementById('op-help').textContent=this.selectedOptions[0].dataset.description">
                        @foreach($options as $op=>$why)<option value="{{ $op }}" data-description="{{ $why }}">{{ ucfirst($op) }}</option>@endforeach
                    </select>
                </label>
                <p id="op-help" aria-live="polite">{{ reset($options) }}</p>
                <label class="block">What evidence supports this decision?<input name="decision" class="field mt-1 block w-full" required minlength="8" maxlength="500"></label>
                <button class="primary" name="action" value="apply">Apply to working copy</button>
            </form>
        @endif
        <form class="flex flex-wrap gap-3" method="post" action="{{route('practice.clean',compact('run'))}}">
            @csrf
            <input type="hidden" name="revision" value="{{ $state['revision'] }}">
            <button class="action" name="action" value="undo" @disabled(!$state['steps'])>Undo</button>
            <button class="action" name="action" value="redo" @disabled(!$state['redo'])>Redo</button>
            <label class="self-center text-sm"><input type="checkbox" name="confirm"> Clear steps</label>
            <button class="action" name="action" value="reset">Reset</button>
        </form>
        @if($state['steps'])
            <p>{{ $result['affected'] }} affected rows · Showing up to ten, affected first. The highlighted values changed in the last step.</p>
            <pre class="overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-white">{{ $result['fragment'] }}</pre>
        @endif
        @foreach(['before','after'] as $side)
            @php($frame=$result[$side])
            <h3 class="font-bold">{{ ucfirst($side) }} · {{ implode(' × ',$frame['shape']) }}</h3>
            <div class="max-w-full overflow-auto rounded-lg border border-slate-400/40" tabindex="0">
                <table class="w-full text-left text-xs whitespace-nowrap">
                    <thead><tr><th class="p-2">Row</th>@foreach($frame['columns'] as $i=>$name)<th class="p-2">{{ $name }}<br>{{ $frame['types'][$i] }}<br>{{ $frame['missing'][$i] }} missing · {{ $frame['distinct'][$i] }} distinct</th>@endforeach</tr></thead>
                    @foreach($frame['rows'] as $i=>$row)
                        @php($id=$frame['ids'][$i])
                        <tr class="border-t border-slate-400/30"><th class="p-2">{{ $id }} {{ in_array($id,$frame['duplicates'])?'· Duplicate':'' }}</th>
                        @if($side==='after' && in_array($id,$result['removed']))
                            <td colspan="{{count($row)}}">Removed from working copy</td>
                        @else
                            @foreach($row as $j=>$value)<td class="p-2 {{ $side==='after' && $result['changed'][$i][$j]?'bg-amber-400/30':'' }}">{{ $value }}</td>@endforeach
                        @endif
                        </tr>
                    @endforeach
                </table>
            </div>
        @endforeach
        <p class="text-sm">Recorded net (PHP) @foreach($result['summary'] as $label=>$value) · {{ $label }} {{ number_format($value,2) }} @endforeach</p>
        <h3 class="font-bold">Decision history</h3>
        @forelse($state['steps'] as $step)<p class="wrap-anywhere">{{ $loop->iteration }}. {{ $step['op'] }} · {{ $step['decision'] }}</p>@empty<p>Original ledger. No changes yet.</p>@endforelse
        <div class="flex flex-wrap gap-3">
            @foreach(['csv'=>'CSV','xlsx'=>'Excel','json'=>'History','py'=>'Python','ipynb'=>'Notebook'] as $export=>$label)
                <a class="action" href="{{ route('practice.clean',compact('run','export')) }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
</x-layouts::app>
