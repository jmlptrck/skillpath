<figure class="my-4 space-y-3">
    @if ($chart['type'] === 'plotly')
        <iframe class="h-[28rem] w-full rounded-lg bg-white" title="{{ $chart['caption'] }}" sandbox="allow-scripts" src="{{ route('python.chart', ['lesson' => $lesson->slug]) }}"></iframe>
    @else
        <img class="w-full rounded-lg bg-white" alt="{{ $chart['caption'] }}" src="{{ route('python.chart', ['lesson' => $lesson->slug]) }}">
    @endif
    <figcaption>{{ $chart['caption'] }}</figcaption>
    <p class="muted text-sm">Use the data table above to check the plotted values. Run the chart code after the first example in the same notebook kernel.</p>
    <pre><code class="language-python">{{ $chart['code'] }}</code></pre>
    <details>
        <summary>How to draw this chart</summary>
        <ol class="mt-2 list-decimal space-y-2 pl-6">
            @foreach ($chart['lines'] as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ol>
    </details>
</figure>
