@if (in_array($guide['slug'], ['py-minmax', 'py-standardize', 'py-robust-scale', 'py-log-feature'], true))
    @php
        $payments = [10, 20, 30, 40, 500];
        $spread = sqrt(array_sum(array_map(fn ($x) => ($x - 120) ** 2, $payments)) / 5);
        $options = [
            ['Min-Max', '(x − 10) ÷ 490', fn ($x) => ($x - 10) / 490],
            ['Standard', '(x − 120) ÷ the population spread of '.round($spread, 3), fn ($x) => ($x - 120) / $spread],
            ['Robust', '(x − 30) ÷ 20', fn ($x) => ($x - 30) / 20],
            ['Log', 'ln(1 + x)', fn ($x) => log1p($x)],
        ];
    @endphp
    <section class="my-4 rounded-xl border p-4 dark:border-white/20" x-data="{ selected: 0 }">
        <h3 class="font-semibold">Compare the same five payments</h3>
        <p>Use the buttons to change the calculation. Each bar starts at the center line for zero. Blue extends right for positive values and amber extends left for negative values. Read the numbers for exact comparisons. The longest bar sets the scale separately in each view.</p>
        <div role="group" aria-label="Payment transformation" class="my-3 flex flex-wrap gap-2">
            @foreach ($options as $i => [$label])
                <button type="button" class="action aria-pressed:ring-2 aria-pressed:ring-indigo-500" x-bind:aria-pressed="selected === {{ $i }}" x-on:click="selected = {{ $i }}">{{ $label }}</button>
            @endforeach
        </div>
        @foreach ($options as $i => [$label, $formula, $convert])
            @php
                $scores = array_map($convert, $payments);
                $peak = max(array_map('abs', $scores));
            @endphp
            <figure x-show="selected === {{ $i }}" @if ($i) x-cloak @endif>
                <figcaption class="mb-3">{{ $label }} · {{ $formula }}</figcaption>
                @foreach ($scores as $j => $value)
                    <div class="grid grid-cols-[3rem_1fr_4rem] items-center gap-1 text-sm tabular-nums">
                        <span>₱{{ $payments[$j] }}</span>
                        <span class="relative h-6 before:absolute before:inset-y-0 before:left-1/2 before:border-l before:border-slate-400" aria-hidden="true">
                            <span @class(['absolute top-1 h-4 rounded-sm', 'right-1/2 bg-amber-500' => $value < 0, 'left-1/2 bg-blue-500' => $value >= 0]) style="width: {{ abs($value) / $peak * 50 }}%"></span>
                        </span>
                        <span class="text-right">{{ number_format($value, 3) }}</span>
                    </div>
                @endforeach
            </figure>
        @endforeach
        <p>Find the payment mapped to zero by robust scaling. Switch to the log view and inspect the separation among small payments. Rescaling changes the units. A logarithm also changes relative spacing.</p>
    </section>
@elseif (in_array($guide['slug'], ['py-label-encoding', 'py-nominal-encoding', 'py-ordinal-encoding'], true))
    <section class="my-4">
        <h3 class="font-semibold">How one record changes across encoders</h3>
        <div class="overflow-auto" tabindex="0" role="region" aria-label="Encoder comparison">
            <table class="w-full text-left text-sm">
                <thead><tr><th class="p-2">Field</th><th class="p-2">Before</th><th class="p-2">After</th><th class="p-2">Meaning</th></tr></thead>
                <tbody>
                    <tr><th class="p-2" scope="row">Outcome</th><td>Returned</td><td>1</td><td>Class name, with delivered coded 0</td></tr>
                    <tr><th class="p-2" scope="row">Channel</th><td>Web</td><td>[0, 1]</td><td>Phone off, Web on</td></tr>
                    <tr><th class="p-2" scope="row">Service</th><td>Plus</td><td>1</td><td>Between Basic and Elite</td></tr>
                </tbody>
            </table>
        </div>
        <p>All three representations contain a 1. Only the service code expresses a rank. Keep the outcome apart from predictors when predicting returns.</p>
    </section>
@endif
