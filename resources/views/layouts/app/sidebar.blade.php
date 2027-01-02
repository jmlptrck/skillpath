<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#f6f7fc] text-slate-900 antialiased dark:bg-[#10111c] dark:text-slate-100">
        <flux:sidebar sticky collapsible="mobile" class="w-62 gap-0! border-r border-slate-200/80 bg-white px-4! py-0! dark:border-white/10 dark:bg-[#181a29]">
            <div class="flex h-19 shrink-0 items-center justify-between px-3">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-[22px] font-extrabold tracking-tight" wire:navigate>
                    <x-app-logo-icon class="size-9" />SkillPath
                </a>
                <flux:sidebar.collapse class="lg:hidden" />
            </div>

            <nav aria-label="Learning">
                <h2 class="nav-label">Learn</h2>
                <x-nav-link icon="squares-2x2" :href="route('dashboard')" :active="request()->routeIs('dashboard')">Dashboard</x-nav-link>
                <x-nav-link icon="clock" :href="route('daily.show')" :active="request()->routeIs('daily.*')">Today’s session</x-nav-link>
                <x-nav-link icon="map" :href="route('roadmap')" :active="request()->routeIs('roadmap')">Curriculum roadmap</x-nav-link>
                <x-nav-link icon="calendar-days" :href="route('plan.show')" :active="request()->routeIs('plan.*')">Study plan</x-nav-link>
                <x-nav-link icon="light-bulb" :href="route('coding.next',['track'=>'python'])" :active="request()->routeIs('coding.next','coding.weekly')">Study next</x-nav-link>
                <x-nav-link icon="magnifying-glass" :href="route('search')" :active="request()->routeIs('search')">Search</x-nav-link>
                @foreach (['laravel' => 'Laravel', 'python' => 'Python'] as $slug => $label)
                    <x-nav-link :href="route('paths.show', ['path' => $slug])" :active="request()->route('path')?->slug === $slug || request()->route('lesson')?->learningPath?->slug === $slug">
                        <span class="brand-icon {{ $slug }} size-5" aria-hidden="true"></span>{{ $label }}
                    </x-nav-link>
                @endforeach
                <h2 class="nav-label">Practice</h2>
                <x-nav-link icon="code-bracket" :href="route('coding.show',['kind'=>'drill','ref'=>'digos','task'=>'guided'])" :active="request()->routeIs('coding.show','coding.history','coding.evidence','coding.read','coding.inbox')">Coding playground</x-nav-link>
                <x-nav-link icon="beaker" :href="route('practice.dashboard')" :active="request()->routeIs('practice.dashboard')">Practice dashboard</x-nav-link>
                <x-nav-link icon="clipboard-document-list" :href="route('practice.browse')" :active="request()->routeIs('practice.browse','practice.show')">Browse activities</x-nav-link>
                <x-nav-link icon="adjustments-horizontal" :href="route('practice.generator')" :active="request()->routeIs('practice.generator')">Dataset generator</x-nav-link>
                <x-nav-link icon="chart-bar" :href="route('practice.clusters')" :active="request()->routeIs('practice.clusters')">Clustering lab</x-nav-link>
                <x-nav-link icon="table-cells" :href="route('activities.show', ['assessment' => 'store-sales'])" :active="request()->route('assessment')?->slug === 'store-sales'">Store sales practice</x-nav-link>
                <x-nav-link icon="briefcase" :href="route('simulations.index')" :active="request()->routeIs('simulations.*')">Business simulator</x-nav-link>
                <x-nav-link icon="user-group" :href="route('clients.index')" :active="request()->routeIs('clients.*')">Client projects</x-nav-link>
                <x-nav-link icon="rectangle-stack" :href="route('projects.index')" :active="request()->routeIs('projects.*')">Capstone projects</x-nav-link>
                <h2 class="nav-label">Assess</h2>
                <x-nav-link icon="clipboard-document-check" :href="route('diagnostics.index')" :active="request()->routeIs('diagnostics.*')">Diagnostic assessments</x-nav-link>
                <x-nav-link icon="clipboard-document-check" :href="route('activities.show', ['assessment' => 'laravel-basics'])" :active="request()->route('assessment')?->type === 'quiz'">Knowledge quiz</x-nav-link>
                <x-nav-link icon="academic-cap" :href="route('finals.index')" :active="request()->routeIs('finals.*')">Final examinations</x-nav-link>
                <x-nav-link icon="chart-bar" :href="route('skills')" :active="request()->routeIs('skills')">Skill mastery</x-nav-link>
                <x-nav-link icon="chart-bar" :href="route('coding.independence')" :active="request()->routeIs('coding.independence')">Independence progress</x-nav-link>
                <x-nav-link icon="arrow-path" :href="route('review')" :active="request()->routeIs('review','review.*')">Review mistakes</x-nav-link>
                <h2 class="nav-label">Career</h2>
                <x-nav-link icon="chat-bubble-left-right" :href="route('interviews.index')" :active="request()->routeIs('interviews.*')">Interview preparation</x-nav-link>
                <x-nav-link icon="briefcase" :href="route('portfolio.index')" :active="request()->routeIs('portfolio.*')">My portfolio</x-nav-link>
                <h2 class="nav-label">Personal</h2>
                <x-nav-link icon="clock" :href="route('practice.history')" :active="request()->routeIs('practice.history')">Practice history</x-nav-link>
                @foreach ([
                    'notes' => ['document-text', 'My Notes'],
                    'bookmarks' => ['bookmark', 'Bookmarks'],
                    'analytics' => ['chart-bar', 'Analytics'],
                    'calendar' => ['calendar-days', 'Study calendar'],
                    'achievements' => ['trophy', 'Achievements'],
                ] as $route => [$icon, $label])
                    <x-nav-link :icon="$icon" :href="route($route)" :active="request()->routeIs($route, $route.'.*')">{{ $label }}</x-nav-link>
                @endforeach
            </nav>
            <flux:spacer />
            <div class="mt-8 mb-5 border-t border-slate-200 pt-4 dark:border-white/10">
                <x-nav-link icon="server" :href="route('space')" :active="request()->routeIs('space')">Local storage</x-nav-link>
                <x-nav-link icon="cog-6-tooth" :href="route('profile.edit')" :active="request()->is('settings/*')">Settings</x-nav-link>
                <livewire:team-switcher />
            </div>
        </flux:sidebar>

        <flux:header class="h-18 gap-3 border-b border-slate-200/80 bg-white px-4! sm:px-8! dark:border-white/10 dark:bg-[#181a29]">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-3" inset="left" aria-label="Open navigation" />
            <button class="action hidden lg:inline-flex" type="button" data-collapse-nav aria-label="Toggle navigation" aria-expanded="true" title="Toggle navigation"><flux:icon.bars-3 class="size-4"/></button>
            <h1 class="min-w-0 truncate text-lg font-bold tracking-tight sm:text-xl">{{ $title ?? 'SkillPath' }}</h1>
            <flux:spacer />
            <div class="muted hidden items-center gap-2 text-sm font-medium sm:flex" x-data>
                <flux:icon.calendar-days class="size-4.5" />
                <span x-text="new Date().toLocaleDateString('en-US', {timeZone:'Asia/Manila',weekday:'short', month:'short', day:'numeric', year:'numeric'})"></span>
            </div>
            <x-theme-switch />
            <div class="border-l border-slate-200 pl-3 dark:border-white/10">
                <flux:dropdown position="bottom" align="end">
                    <button type="button" class="flex cursor-pointer items-center gap-2.5" aria-label="Account menu" data-test="sidebar-menu-button">
                        <span class="grid size-9 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700 dark:bg-indigo-400/20 dark:text-indigo-200">{{ auth()->user()->initials() }}</span>
                        <span class="hidden max-w-40 truncate text-sm font-semibold md:block">{{ auth()->user()->name }}</span>
                        <flux:icon.chevron-down class="hidden size-4 md:block" />
                    </button>
                    <flux:menu>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>Settings</flux:menu.item>
                        <flux:menu.item :href="route('teams.index')" icon="users" wire:navigate>Teams</flux:menu.item>
                        <flux:menu.separator />
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" data-test="logout-button">Log out</flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            </div>
        </flux:header>

        {{ $slot }}

        <livewire:create-team-modal />
        @persist('toast')
            <flux:toast.group><flux:toast /></flux:toast.group>
        @endpersist
        @fluxScripts
    </body>
</html>
