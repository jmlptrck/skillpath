<x-layouts::app title="Python toolkit">
    <div class="mx-auto max-w-3xl space-y-6 wrap-anywhere">
        <a class="text-link" href="{{ route('paths.show', ['path' => 'python']) }}" wire:navigate>Python for Business Analytics</a>
        <details class="card space-y-3">
            <summary class="cursor-pointer font-semibold">Check all 36 cases in Colab or Jupyter</summary>
            <p>Open this single notebook in a fresh runtime and choose Run all. It includes the synthetic data and reference calculations. Use the separate practice notebooks for independent attempts.</p>
            <a class="text-link" download href="{{ route('python.runtime-check') }}">Download the Colab test notebook</a>
            <p class="muted text-sm">Look for 36/36 passed. Save the results JSON from the Files panel before disconnecting. No account details or learner records are included.</p>
        </details>
        <section class="card space-y-4" id="decision">
            <h2 class="heading">Which Method Should I Use?</h2>
            <form action="{{ route('python.toolkit') }}" class="flex flex-wrap items-end gap-3">
                <label class="min-w-0 flex-1 text-sm font-semibold">Business situation
                    <select name="case" class="field w-full">
                        @foreach ($methods as $id => $entry)
                            <option value="{{ $id }}" @selected($id === $index)>{{ $id + 1 }} · {{ Str::limit($entry['scenario'], 65) }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="action">Open</button>
            </form>
            <form class="space-y-4" action="{{ route('python.compare', ['case' => $index]) }}" method="post">
                @csrf
                <fieldset class="space-y-3">
                    <legend class="mb-3 font-bold">{{ $method['scenario'] }}</legend>
                    @foreach ($method['choices'] as $option)
                        <label class="flex gap-2"><input type="radio" name="method" required value="{{ $option }}" @checked(old('method', $response['method'] ?? '') === $option)> {{ $option }}</label>
                    @endforeach
                </fieldset>
                <label class="block font-semibold">Why does this fit the decision?
                    <textarea class="field w-full" name="reason" required minlength="12" maxlength="1000">{{ old('reason', $response['reason'] ?? '') }}</textarea>
                </label>
                @foreach ($errors->all() as $error) <p role="alert">{{ $error }}</p> @endforeach
                <button class="primary">Compare reasoning</button>
            </form>
            @if ($response)
                <div role="status" class="space-y-2 rounded-xl bg-indigo-50 p-4 dark:bg-indigo-500/10">
                    <strong>{{ $response['method'] === $method['answer'] ? 'Good choice' : 'Reconsider your choice' }} · {{ $method['answer'] }}</strong>
                    <p>{{ $method['feedback'] }}</p>
                    <p class="text-sm">Compare the assumption in your explanation with the feedback. Only the selected method is checked. This practice is ungraded.</p>
                    <a class="text-link" href="{{ route('python.toolkit', ['case' => ($index + 1) % count($methods)]) }}" wire:navigate>Next situation</a>
                </div>
            @endif
        </section>
        <section class="card lesson-body" x-data="{ query: '', debug: false }">
            <h2>Reference library and Python debugging lab</h2>
            <label class="block">Search topics, functions and errors
                <input type="search" class="field w-full" x-model="query" placeholder="Try KeyError, refund or print">
            </label>
            <label><input type="checkbox" x-model="debug"> Show debugging challenges only</label>
            <details x-show="$el.textContent.toLowerCase().includes(query.trim().toLowerCase())">
                <summary>Python environments · ModuleNotFoundError</summary>
                <p>Compute the average of two order amounts. Explain why this fails before trying a package installation.</p>
                <pre><code class="language-python">import statistiks
print(statistiks.mean([10, 20]))</code></pre>
                <p>Observed ModuleNotFoundError: No module named 'statistiks'. Expected 15.</p>
                <details>
                    <summary>Hint 1 · Check the module name against the standard library</summary>
                    <details>
                        <summary>Hint 2 · Use the mean function from statistics</summary>
                        <details>
                            <summary>Hint 3 · Try import statistics</summary>
                            <details>
                                <summary>Show the repair</summary>
                                <pre><code class="language-python">import statistics
print(statistics.mean([10, 20]))</code></pre>
                                <p>The misspelled name requests a different module. Correct both references and check the active kernel before installing anything. The statistics module ships with Python.</p>
                            </details>
                        </details>
                    </details>
                </details>
                <a class="text-link" href="{{ route('lessons.show', ['lesson' => 'py-environment']) }}#start">Review environment setup</a>
            </details>
            @foreach ($lessons as $guide)
                @php($task = $guide['tasks']['debug'])
                <details x-show="$el.textContent.toLowerCase().includes(query.trim().toLowerCase())">
                    <summary>{{ $guide['title'] }} · {{ Str::before(Str::after($task['expected'], 'Observed '), '. Expected') }}</summary>
                    <div x-show="!debug">
                        <p>{{ $guide['terms'] }}</p>
                        <p>{{ $guide['syntax'] }}</p>
                        @isset($guide['manual']) <p class="my-2">{{ $guide['manual'] }}</p> @endisset
                        @include('course.functions')
                        <pre><code class="language-python">{{ $guide['examples'][0]['code'] }}</code></pre>
                        <p>Expected output · {{ $guide['examples'][0]['output'] }}</p>
                        <p class="mt-2"><strong>Common mistake</strong> · {{ $guide['tip'] }}</p>
                    </div>
                    <h3 class="mt-4 font-semibold">Debugging challenge</h3>
                    <p>{{ $task['problem'] }}</p>
                    <pre><code class="language-python">{{ $task['starter'] }}</code></pre>
                    <p>{{ $task['expected'] }}</p>
                    <a class="text-link" href="{{ route('lessons.show', ['lesson' => $guide['slug']]) }}#exercise-debug">Try the repair and unlock hints in the lesson</a>
                </details>
            @endforeach
        </section>
    </div>
</x-layouts::app>
