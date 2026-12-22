<button type="button" x-data x-on:click="$flux.dark = ! $flux.dark" aria-label="Toggle dark mode"
    x-bind:aria-pressed="$flux.dark" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full text-slate-600 transition hover:bg-slate-100 dark:text-indigo-200 dark:hover:bg-white/10">
    <flux:icon.moon class="size-5 dark:hidden" />
    <flux:icon.sun class="hidden size-5 dark:block" />
</button>
