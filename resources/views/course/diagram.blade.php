<figure class="mt-5">
    <figcaption class="eyebrow mb-3">{{ $lesson->topic }} · trace the steps</figcaption>
    <ol class="flex flex-col items-center gap-2 sm:flex-row">
        @foreach ($guide['flow'] as $stage)
            <li class="grid w-full min-w-0 flex-1 place-items-center rounded-xl bg-indigo-50 p-3 text-center text-xs leading-5 font-semibold wrap-anywhere dark:bg-indigo-400/15">{{ $stage }}</li>
            @unless ($loop->last) <li aria-hidden="true" class="rotate-90 text-accent-content sm:rotate-0">→</li> @endunless
        @endforeach
    </ol>
</figure>
