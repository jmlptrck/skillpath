@php
    $visits = collect($rows)->pluck('cells');
    $timely = $visits->where(3, 'On time')->count();
    $known = $visits->where(3, '!=', 'Unknown')->count();
    $total = $visits->count();
@endphp
<section aria-labelledby="permit-title" class="my-5 space-y-4 rounded-2xl bg-indigo-50 p-4 dark:bg-indigo-500/10"
    x-data="{ scenario: 'observed', target: 75,
        get successes() { return this.scenario === 'early' ? {{ $timely + 1 }} : {{ $timely }} },
        get base() { return this.scenario === 'observed' ? {{ $known }} : {{ $total }} },
        get rate() { return 100 * this.successes / this.base }
    }">
    <h3 id="permit-title" class="font-bold">Could one missing wait change the decision?</h3>
    <p>The export log confirms that P05 was sent twice. Count it once. The six tickets below show the evidence after that correction. Service within ten minutes counts as on time.</p>
    <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3">
        @foreach ($visits as [$ticket, $shift, $minutes, $result])
            <li class="rounded-lg border border-indigo-200 p-3 text-sm dark:border-white/20">
                <strong>{{ $ticket }} · {{ $shift }}</strong>
                <div>{{ $minutes === '' ? 'Missing wait' : $minutes.' min' }}</div>
                <div>{{ $result }}</div>
            </li>
        @endforeach
    </ul>
    <p>Predict whether the office can reach 75% even if P04 was on time. Then try both possibilities. The ticket stays unknown in the file.</p>
    <fieldset class="space-y-2">
        <legend class="font-semibold">How should this calculation treat P04?</legend>
        @foreach (['observed' => 'Use measured visits only', 'early' => 'Suppose P04 was on time', 'late' => 'Suppose P04 was late'] as $value => $label)
            <label class="flex items-center gap-2">
                <input class="size-4 accent-indigo-600" type="radio" name="permit-scenario" value="{{ $value }}" x-model="scenario">
                {{ $label }}
            </label>
        @endforeach
    </fieldset>
    <label class="flex flex-wrap items-center gap-3 font-semibold">Target for this experiment
        <select class="field" x-model.number="target">
            @foreach ([75, 60, 50] as $target)
                <option value="{{ $target }}">{{ $target }}%</option>
            @endforeach
        </select>
    </label>
    <div class="rounded-xl bg-white p-4 dark:bg-slate-900">
        <div aria-hidden="true" class="relative my-2 h-4 rounded-full bg-slate-200 dark:bg-slate-700">
            <div class="h-full rounded-full bg-teal-600 dark:bg-teal-400" x-bind:style="{ width: rate + '%' }"></div>
            <div class="absolute -top-1 h-6 border-l-2 border-slate-950 dark:border-white" x-bind:style="{ left: target + '%' }"></div>
        </div>
        <p class="text-sm">The bar shows the on-time rate. The line marks the target.</p>
        <p role="status" class="font-bold" x-text="successes + ' ÷ ' + base + ' × 100 = ' + rate.toFixed(1) + '% · ' + (rate >= target ? 'Meets ' : 'Below ') + target + '%'"></p>
        <p>Measured coverage stays at {{ $known }} of {{ $total }} visits. Changing an assumption adds no evidence.</p>
    </div>
    <details>
        <summary>Compare your recommendation</summary>
        <p>At 75%, even four successes in six visits fall short. At 60%, three of six fail the target while four of six pass. The missing outcome can change the second decision. Ask the desk to recover P04 before making that claim. A staffing trial still needs evidence on cost, demand and whether extra staff reduce waits.</p>
    </details>
</section>
