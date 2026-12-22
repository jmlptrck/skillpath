@props(['active', 'icon' => null])

<a {{ $attributes->class('nav-link') }} @if($active) aria-current="page" @endif wire:navigate>
    @if ($icon)
        <flux:icon :name="$icon" class="size-5" :variant="$active ? 'solid' : 'outline'" />
    @endif
    {{ $slot }}
</a>
