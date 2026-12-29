@props(['frames'])
@php
    $before = $frames[0];
    $after = $frames[1];
    $fullComparison = $before['label'] === 'Before' && $after['count'] === count($after['rows']);
    $missingIndexes = $fullComparison ? array_diff(array_column($before['rows'], 'index'), array_column($after['rows'], 'index')) : [];
    $missingColumns = $fullComparison ? array_diff($before['columns'], $after['columns']) : [];
@endphp
<div class="min-w-0" x-data="{ view: 'Both' }">
    <div class="my-4 flex flex-wrap gap-2" role="group" aria-label="Visible tables">
        @foreach ([$frames[0]['label'], $frames[1]['label'], 'Both'] as $option)
            <button class="action aria-pressed:ring-2 aria-pressed:ring-indigo-500" type="button" x-bind:aria-pressed="view === '{{ $option }}'" x-on:click="view = '{{ $option }}'">{{ $option }}</button>
        @endforeach
    </div>
    @foreach ($frames as $frame)
        <div x-show="view === 'Both' || view === '{{ $frame['label'] }}'" class="mb-4 max-h-72 overflow-auto rounded-lg border dark:border-white/20" tabindex="0" role="region" aria-label="{{ $frame['label'] }} data">
            <table class="w-full text-left text-sm tabular-nums">
                <caption class="p-2 text-left font-semibold">{{ $frame['label'] }} · {{ $frame['count'] }} {{ Str::plural('row', $frame['count']) }} × {{ count($frame['columns']) }} {{ Str::plural('column', count($frame['columns'])) }} @if ($frame['count'] > 15) · First 15 shown @endif</caption>
                <thead class="sticky top-0 bg-slate-100 dark:bg-slate-800"><tr>
                    <th class="p-2" scope="col">Index</th>
                    @foreach ($frame['columns'] as $i => $column)
                        <th scope="col" class="p-2">
                            {{ $column }}<small class="block font-normal">{{ $frame['types'][$i] }}</small>
                            @if (in_array($column, $missingColumns, true))
                                <small class="block text-rose-700 dark:text-rose-300">Before only</small>
                            @endif
                        </th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @foreach ($frame['rows'] as $row)
                        <tr @class(['border-t dark:border-white/10','bg-amber-100 dark:bg-amber-500/20' => $row['duplicate']])>
                            <th scope="row" class="p-2">
                                {{ $row['index'] }} @if ($row['duplicate']) · Duplicate @endif
                                @if (in_array($row['index'], $missingIndexes, true))
                                    <small class="block text-rose-700 dark:text-rose-300">Before only</small>
                                @endif
                            </th>
                            @foreach ($row['cells'] as $i => $value)
                                <td @class(['p-2', 'bg-teal-100 dark:bg-teal-500/20' => in_array($i, $row['changed'])])>
                                    @if (in_array($i, $row['changed'])) <span aria-label="Added or changed">✦</span> @endif
                                    @if ($value === '') <strong class="text-rose-700 dark:text-rose-300">Missing</strong> @else {{ $value }} @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
    <p class="muted text-sm">✦ marks a new or changed value.</p>
    @if ($missingIndexes || $missingColumns)
        <p class="muted text-sm">“Before only” marks labels absent from the result. Check whether records were filtered or labels changed before drawing conclusions.</p>
    @endif
</div>
