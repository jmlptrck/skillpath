<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="p-4! sm:p-7! xl:p-8!">
        <div class="mx-auto max-w-6xl">
            @if (session('status') && is_string(session('status')) && ! request()->is('settings/*'))
                <p role="status" class="mb-4 rounded-xl bg-emerald-100 p-4 text-sm font-semibold text-emerald-900">{{ session('status') }}</p>
            @endif
            @if ($errors->any() && ! request()->is('settings/*'))
                <p role="alert" class="mb-4 rounded-xl bg-red-100 p-4 text-sm text-red-900">{{ $errors->first() }}</p>
            @endif
            @if(request()->routeIs('lessons.show','coding.show','finals.show','projects.show','daily.show','diagnostics.show','interviews.show','clients.show','simulations.show','activities.show'))
            <div class="mb-2 flex justify-end print:hidden"><button class="text-link text-sm" type="button" aria-pressed="false" onclick="const active=document.body.classList.toggle('focus-reading');this.setAttribute('aria-pressed',active);this.textContent=active?'Exit study mode':'Study mode'">Study mode</button></div>
        @endif
        {{ $slot }}
        </div>
    </flux:main>
</x-layouts::app.sidebar>
