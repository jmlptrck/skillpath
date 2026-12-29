@php
    $flow = match ($lesson->slug) {
        'local-server' => ['Browser · client', 'GET /index.html', 'PHP server on port 8081', 'HTML returned to browser'],
        'http-messages' => ['GET /index.html?desk=B', 'Server finds index.html', '200 OK + headers', 'Body: page markup'],
        'http-status' => ['Request /closed.html', 'Server checks folder', 'File absent', '404 Not Found'],
        'file-paths' => ['Practice root', 'pages folder', 'fees.html', '../index.html back at root'],
        'document-tree' => ['Document', 'body', 'div', 'p', 'span'],
        'query-form' => ['Type red pen', 'Submit GET', '?item=red+pen', 'Server response'],
        'page-assets' => ['Fetch HTML', 'Discover img src', 'Request logo.png', 'Display image or fallback'],
        'js-events' => ['Register handler', 'Activate button', 'Update count', 'Render ticket'],
        'js-functions' => ['Call subtotal(25, 3)', 'Bind price and count', 'Multiply', 'Return 75'],
        'php-first-script' => ['PowerShell command', 'PHP interpreter', 'Execute echo', 'Terminal output'],
        'php-query' => ['Form field day', 'GET ?day=Mon', 'PHP reads $_GET', 'Open Monday'],
        'php-validation' => ['Read quantity', 'Check type', 'Validate integer', 'Check range', 'Calculate total'],
        'php-output' => ['Receive text', 'Check type', 'Encode text', 'Send HTML', 'Browser displays it'],
        default => $guide['flow'] ?? [],
    };
@endphp
@if ($flow)
    <figure class="mt-5">
        <figcaption class="eyebrow mb-3">{{ $lesson->topic }} · trace the steps</figcaption>
        <ol class="flex flex-col items-center gap-2 sm:flex-row">
            @foreach ($flow as $stage)
                <li class="grid w-full min-w-0 flex-1 place-items-center rounded-xl bg-indigo-50 p-3 text-center text-xs leading-5 font-semibold wrap-anywhere dark:bg-indigo-400/15">{{ $stage }}</li>
                @unless ($loop->last) <li aria-hidden="true" class="rotate-90 text-accent-content sm:rotate-0">→</li> @endunless
            @endforeach
        </ol>
    </figure>
@endif
