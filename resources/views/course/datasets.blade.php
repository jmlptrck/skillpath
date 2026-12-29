<h2>Dataset workshop</h2>
<p>Compare the raw export with the prepared copy. Match records by the first column because row positions can change. Column labels show the intended field types. CSV readers initially return text.</p>
@foreach ($cases as $case)
    @if ($case['name'] === 'service-desk' && in_array($lesson->slug, ['py-decisions', 'py-kpi', 'py-diagnosis', 'py-briefing'], true))
        @include('course.permit-target', ['rows' => $case['frames'][1]['rows']])
    @endif
    <details>
        <summary>{{ $loop->first ? 'Guided case' : 'Independent practice' }} · {{ $case['title'] }}</summary>
        <p>{{ $case['goal'] }}</p>
        <dl class="my-3 text-sm">
            @foreach ($case['fields'] as $field => $meaning)
                <div><dt class="inline font-bold">{{ $field }}</dt> <dd class="inline">{{ $meaning }}</dd></div>
            @endforeach
        </dl>
        @isset($case['related'])
            <h3 class="font-semibold">Related tables</h3>
            <p>Extract the full module ZIP before running this notebook. Keep the related CSVs beside it.</p>
            <dl class="my-3 space-y-2 text-sm">
                @foreach ($case['related'] as $name => $definition)
                    <div>
                        <dt><a download class="text-link" href="{{ $download($name.'.csv') }}">{{ $name }}.csv</a></dt>
                        <dd>{{ $definition }}</dd>
                    </div>
                @endforeach
            </dl>
        @endisset
        <p>{{ $case['policy'] }}</p>
        <x-frame-comparison :frames="$case['frames']" />
        <div class="my-3 flex flex-wrap gap-3">
            @foreach (['.csv' => 'Raw CSV', '-prepared.csv' => 'Prepared CSV', '.ipynb' => 'Notebook', '-portable.ipynb' => 'Portable notebook with inputs'] as $extension => $label)
                <a class="text-link" download href="{{ $download($case['name'].$extension) }}">{{ $label }}</a>
            @endforeach
        </div>
        <p class="muted text-sm">For a fresh Jupyter or Colab session, open the portable notebook and run from the top. It includes the fictional input files and stops before replacing a different file. Tested locally with the module dependencies.</p>
        <p>{{ $case['question'] }}</p>
        <details>
            <summary>Check the calculation and interpretation</summary>
            <pre><code class="language-python">{{ $case['code'] }}</code></pre>
            <p>{{ $case['explanation'] }}</p>
            <p class="whitespace-pre-wrap font-mono">{{ $case['output'] }}</p>
            <p>{{ $case['decision'] }}</p>
            <p class="font-semibold">{{ $case['challenge'] }}</p>
        </details>
    </details>
@endforeach>
