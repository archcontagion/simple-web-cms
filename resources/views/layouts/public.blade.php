@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="min-h-screen bg-white text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
        <header class="border-b border-zinc-200 dark:border-zinc-700">
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-6 py-4">
                <a href="{{ route('home') }}" class="font-medium">
                    {{ config('app.name', 'Laravel') }}
                </a>

                <nav class="flex items-center gap-3 text-sm">
                    @auth
                        <a href="{{ route('dashboard') }}" class="underline-offset-4 hover:underline">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="underline-offset-4 hover:underline">
                            {{ __('Log in') }}
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-3xl px-6 py-10">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>
