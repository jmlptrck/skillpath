@php
    $terminal = $lesson->slug === 'local-server';
    $tailwind = str_starts_with($lesson->slug, 'tw-');
    $missingFileLab = in_array($lesson->slug, ['page-assets', 'http-status'], true);
    $file = $missingFileLab ? 'lab.html' : 'index.html';
    $language = $guide['language'] ?? ($terminal ? 'powershell' : 'html');
    $javascript = $language === 'javascript';
    $phpLesson = $language === 'php';
    if ($phpLesson) {
        $file = 'lesson.php';
    }
    $python = $language === 'python';
    $exampleFile = $language === 'powershell' ? 'PowerShell' : ($python ? 'Python 3.12' : ($javascript ? 'app.js' : $file));
    $activities = ['guided' => 'Guided activity', 'first' => 'Independent exercise 1', 'second' => 'Independent exercise 2'];
    if ($python) {
        $download = fn ($file) => route('python.material', ['lesson' => $lesson->slug, 'file' => $file]);
        $activities['third'] = 'Independent exercise 3';
        $activities['business'] = 'Business decision';
    }
    $activities += ['debug' => 'Debugging lab', 'challenge' => 'Extra challenge'];
    $sections = ['start' => 'Setup', 'concept' => 'How it works', 'examples' => 'Examples', 'practice' => 'Exercises', 'recap' => 'Cheat sheet', 'complete' => 'Quiz'];
@endphp
<div class="lesson-body">
    <div class="mt-6 rounded-xl bg-indigo-50 p-5 dark:bg-indigo-500/10">
        <p class="eyebrow mb-2">Your goal</p>
        <p class="font-semibold">{{ $guide['goal'] }}</p>
        <p class="muted mt-3 text-sm">Prerequisite:
            @if ($previous)
                <a class="text-link" href="{{ route('lessons.show', ['lesson' => $previous->slug]) }}" wire:navigate>{{ $previous->title }}</a>
            @elseif ($python)
                None. Start by reading the examples as simple calculations.
            @else
                None. You only need a browser and a plain text editor.
            @endif
        </p>
    </div>
    <nav aria-label="Lesson contents" class="flex flex-wrap gap-x-4 gap-y-2">
        @foreach ($sections as $anchor => $label)
            <a class="text-link" href="#{{ $anchor }}" x-on:click="const section = document.getElementById('{{ $anchor }}'); if (section.matches('details')) section.open = true">{{ $label }}</a>
        @endforeach
    </nav>
    <p>{{ $guide['intro'] }}</p>
    @unless ($python)
        <a class="text-link" href="{{ route('laravel.toolkit', ['section' => 'reference', 'q' => $lesson->slug]) }}" wire:navigate>Find this lesson in the Laravel reference library</a>
    @endunless
    @if ($python)
        @include('course.python-setup')
        <a class="text-link" href="{{ route('python.toolkit') }}" wire:navigate>Python reference and debugging lab</a>
    @elseif ($lesson->module->number === 8)
        @include('course.git-setup')
    @elseif ($lesson->module->number >= 9 && $phpLesson)
        @include('course.framework-setup')
    @else
    <details id="start" @if ($lesson->position % 1000 === 1 || $terminal || $tailwind || $missingFileLab || $javascript || $phpLesson) open @endif>
        <summary>Where to work</summary>
        <p>Create a folder called <strong>SkillPathPractice</strong> outside the Laravel project. Inside it, make a separate folder named <strong>{{ $lesson->slug }}</strong> for this lesson. In Notepad choose File → Save As, select All files, choose UTF-8 and save as <strong>{{ $file }}</strong> inside that folder.</p>
        @if ($missingFileLab)
            <p>Use a fresh folder without index.html or index.php. The PHP server may send an index page instead of a missing-file error. Stop the previous server with Ctrl+C, then start it in this lesson’s folder.</p>
        @endif
        @if ($phpLesson)
            @if ($lesson->module->number === 7)
                <p>Check <code>php -m</code> for pdo_sqlite. This driver runs SQL inside PHP. Each example uses its own temporary database in memory. Keep the connection string exactly as shown. Start each exercise with the supplied setup.</p>
            @endif
            <p>Save as UTF-8 without a byte order mark. Put only one complete example or solution in lesson.php at a time, including the opening tag. Type <code>powershell</code> into the folder address bar in File Explorer and press Enter. Run these commands in that window.</p>
            @if ($guide['web'] ?? false)
                <p>Save the following form as <strong>form.html</strong> beside lesson.php. Each name supplies a query key. The form uses GET and sends its values to lesson.php. Use fictional data only. Stop any earlier practice listener on port 8081.</p>
                <pre><code class="language-html">{{ file_get_contents(resource_path('courses/laravel/setups/form.html')) }}</code></pre>
                <pre><code class="language-powershell">php -l lesson.php
php -S 127.0.0.1:8081</code></pre>
                <p>Lowercase L checks syntax. Uppercase S starts a server for this folder only. Visit <code>http://127.0.0.1:8081/form.html</code>, submit the form and inspect the URL. Then visit each example’s test address. Compare View page source with the expected PHP output. Stop the listener with Ctrl+C.</p>
            @else
                <pre><code class="language-powershell">php -v
php -l lesson.php
php lesson.php</code></pre>
                <p>The first command confirms PHP is installed. The second uses lowercase L to check syntax. The third runs the program. Save after editing and run the last command again. A message without a final line break can appear beside the next PowerShell prompt. No browser or web server is needed.</p>
            @endif
        @elseif ($javascript)
            <p>Save this page as <strong>index.html</strong>. Beside it, create a second plain text file called <strong>app.js</strong>.</p>
            <pre><code class="language-html">{{ file_get_contents(resource_path('courses/laravel/setups/javascript.html')) }}</code></pre>
            <p>The script tag connects the page to app.js through src. The defer attribute delays execution until the browser has read the markup. The heading, notice and button give later examples something to update.</p>
            <p>Put only one example or exercise at a time in <strong>app.js</strong>. Save both files. Open index.html in Chrome or Edge, press F12, select Console and refresh after each edit. Early examples print only in Console. Later examples also update the page. Use the local files on your computer. No terminal command or package is needed.</p>
            @if ($lesson->slug === 'js-events')
                <p>For the first example activate Next visitor once. For the second, activate it twice. Check that the console stays quiet until the first activation.</p>
            @endif
        @elseif ($terminal)
            <p>Copy the contents of your previous page into this file. Run the commands in PowerShell in the new folder. If php is not recognized, open the terminal you use to run SkillPath and check the first example again.</p>
        @elseif ($guide['slug'] === 'first-page' || $guide['slug'] === 'page-parts')
            <p>Type one example into the file. Save with Ctrl+S, then double-click the file to open it in a browser. Replace its contents with the next example, save and press Ctrl+R in the browser.</p>
        @else
            <p>Use one example at a time. For short fragments, replace the contents inside the body of the document from lesson 2. Put style blocks inside head and the visible markup inside body. If an example begins with a doctype, replace the entire file.</p>
            <p>Stop any previous practice server with Ctrl+C. Open PowerShell in this lesson’s folder and start the local server.</p>
            <pre><code class="language-powershell">php -S 127.0.0.1:8081</code></pre>
            <p>Visit <code>http://127.0.0.1:8081/{{ $file }}</code> and refresh after each save. For responsive layouts, add <code>&lt;meta name="viewport" content="width=device-width, initial-scale=1"&gt;</code> to head so the layout width follows the device width.</p>
        @endif
        @if ($tailwind)
            <p>In a second PowerShell window in this practice folder, use the installed Node.js and npm to download Tailwind 4 and its command-line compiler once. Save <code>@import "tailwindcss";</code> as <strong>input.css</strong>. Add <code>&lt;link rel="stylesheet" href="output.css"&gt;</code> inside head to load the result. Run:</p>
            <pre><code class="language-powershell">npm.cmd install tailwindcss@4 @tailwindcss/cli@4
npx.cmd @tailwindcss/cli -i ./input.css -o ./output.css --watch</code></pre>
            <p>The first command installs the packages in this folder. The second runs the compiler: -i selects the input, -o names the generated output and --watch keeps it rebuilding on save. Leave it running during practice. Never edit output.css directly.</p>
        @endif
    </details>

    @endif
    <details id="concept" open>
        <summary>How it works</summary>
        <p>{{ $guide['discussion'] }}</p>
        <p class="my-4 border-l-4 border-indigo-400 pl-4 font-medium">{{ $guide['analogy'] }}</p>
        <p><strong>Vocabulary.</strong> {{ $guide['terms'] }}</p>
        <p class="mt-3"><strong>Reading the symbols.</strong> {{ $guide['syntax'] }}</p>
        @isset($guide['manual'])
            <section class="my-4 rounded-xl bg-indigo-50 p-4 dark:bg-indigo-500/10">
                <h3 class="font-bold">Work it out by hand</h3>
                <p class="mt-2">{{ $guide['manual'] }}</p>
            </section>
        @endisset
        @if ($python)
            <p class="mt-4 font-semibold">{{ $guide['decision'] }}</p>
            @include('course.functions')
        @else
            @include('course.diagram')
        @endif
    </details>
    <details id="examples" open>
        <summary>Worked examples</summary>
        @foreach ($guide['examples'] as $example)
            <section class="mt-5 space-y-3">
                <h3 class="eyebrow">Example {{ $loop->iteration }} · {{ $terminal ? 'PowerShell' : ($lesson->slug === 'file-paths' && $loop->last ? 'pages/fees.html' : $exampleFile) }}</h3>
                @if ($loop->first && isset($guide['frames']))
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="min-w-0">
                            <pre><code class="language-python">{{ $example['code'] }}</code></pre>
                            <a class="text-link" href="{{ $download($lesson->slug.'.csv') }}" download>Download input CSV</a>
                            <p class="muted text-sm">The CSV includes row_index to preserve labels. Blank numeric fields indicate missing readings. The code recreates the small input directly.</p>
                        </div>
                        <x-frame-comparison :frames="$guide['frames']" />
                    </div>
                @else
                    <pre><code class="language-{{ $language }}">{{ $example['code'] }}</code></pre>
                @endif
                @isset($example['query'])
                    <p>Test address <code>http://127.0.0.1:8081/lesson.php{{ $example['query'] }}</code></p>
                @endisset
                @if ($loop->first && isset($guide['chart']))
                    @include('course.chart', ['chart' => $guide['chart']])
                @endif
                <details>
                    <summary>Explain each line</summary>
                    <ol class="list-decimal space-y-2 pl-6">
                        @foreach ($example['lines'] as $line) <li>{{ $line }}</li> @endforeach
                    </ol>
                </details>
                <div class="rounded-xl bg-teal-50 p-4 text-sm leading-6 dark:bg-teal-500/10">
                    <strong>Expected result</strong>
                    <p class="whitespace-pre-wrap">{{ $example['output'] }}</p>
                </div>
                @if ($language === 'html' && !$tailwind && in_array($lesson->module->number, [2, 3], true) && !str_contains($example['code'], '<img'))
                    <iframe sandbox class="h-44 w-full rounded-xl border bg-white" title="Rendered example {{ $loop->iteration }}" srcdoc="&lt;meta http-equiv=&quot;Content-Security-Policy&quot; content=&quot;default-src 'none'; style-src 'unsafe-inline'; form-action 'none'; base-uri 'none'&quot;&gt;{{ $example['code'] }}"></iframe>
                @endif
            </section>
        @endforeach
    </details>
    @if ($python)
        @if ($lesson->module->number === 9)
            @include('course.feature-comparison')
        @endif
        @include('course.datasets', ['cases' => (new App\Learning\CourseCatalog('python'))->cases($lesson->module->number)])
    @endif
    <h2 id="practice">Practice on your computer</h2>
    <p>Predict the result, then try your own solution. Use the setup above, compare your result and save the code or command with your observations. SkillPath stores your work as text. It does not run or automatically grade it.</p>
    @foreach ($activities as $key => $label)
        @include('course.exercise', ['task' => $guide['tasks'][$key], 'work' => $submissions->get($key)])
    @endforeach
    <details open id="recap">
        <summary>Summary and cheat sheet</summary>
        <p>{{ $guide['summary'] }}</p>
        <p class="mt-3"><strong>Common pitfall:</strong> {{ $python ? $guide['tasks']['debug']['why'] : $guide['tasks']['debug']['problem'] }}</p>
        @unless ($python)
            <p class="my-3"><strong>Good habit:</strong> {{ $guide['tip'] }}</p>
        @endunless
        <p>{{ $guide['syntax'] }}</p>
        @if ($next)
            <p class="mt-4 text-sm font-semibold">Next lesson: {{ $next->title }}</p>
        @else
            <a class="text-link mt-4" href="{{ route('paths.show', ['path' => $path->slug]) }}" wire:navigate>Review your progress and explore the original track</a>
        @endif
    </details>
</div>
