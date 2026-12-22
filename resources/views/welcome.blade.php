<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-[#f6f7fc] text-slate-900 antialiased dark:bg-[#10111c] dark:text-slate-100">
        <div class="mx-auto max-w-6xl px-5 sm:px-10">
            <header class="flex h-22 items-center gap-3">
                <div class="mr-auto flex items-center gap-2.5 text-xl font-extrabold tracking-tight"><x-app-logo-icon class="size-9" />SkillPath</div>
                <x-theme-switch />
                @guest
                    <a class="text-link" href="{{ route('login') }}" wire:navigate>Log in</a>
                @endguest
            </header>
            <main>
                <section class="hero mt-5 p-7 sm:p-14">
                    <div class="md:max-w-[56%]">
                        <h1 class="text-4xl leading-tight font-extrabold tracking-tight sm:text-5xl">Build web apps.<br>Understand data.</h1>
                        <p class="mt-5 max-w-md leading-7 font-medium text-indigo-100">Learn Laravel and Python at your own pace with short lessons, a knowledge quiz and a hands-on sales analysis lab.</p>
                        @auth
                            <a class="action mt-7 bg-white text-indigo-700 dark:bg-white" href="{{ route('dashboard') }}" wire:navigate>Open dashboard <flux:icon.arrow-right class="size-4" /></a>
                        @else
                            <a class="action mt-7 bg-white text-indigo-700 dark:bg-white" href="{{ route('register') }}" wire:navigate>Start learning <flux:icon.arrow-right class="size-4" /></a>
                        @endauth
                    </div>
                    <x-study-art class="absolute top-0 right-4 hidden h-full w-[44%] md:block" />
                </section>
                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <section class="card flex gap-4">
                        <x-path-icon slug="laravel" />
                        <div>
                            <h2 class="heading">Laravel Web Development</h2>
                            <p class="muted mt-2 text-sm leading-6">Take a storefront from its first route to a working Blade product page.</p>
                        </div>
                    </section>
                    <section class="card flex gap-4">
                        <x-path-icon slug="python" />
                        <div>
                            <h2 class="heading">Python for Business Analytics</h2>
                            <p class="muted mt-2 text-sm leading-6">Calculate revenue, compare regions and analyze a sales CSV using Python.</p>
                        </div>
                    </section>
                </div>
            </main>
        </div>
        @fluxScripts
    </body>
</html>
