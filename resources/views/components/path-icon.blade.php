@props(['slug'])
<span @class(['grid size-12 shrink-0 place-items-center rounded-2xl', $slug === 'laravel' ? 'bg-red-50 dark:bg-red-400/10' : 'bg-blue-50 dark:bg-blue-400/10']) aria-hidden="true">
    <span class="brand-icon {{ $slug }} size-7"></span>
</span>
