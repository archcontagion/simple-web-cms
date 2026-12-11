{{--
    Shown by Laravel for every 404 (unknown URL, unpublished page, missing artwork or post).
    Uses the public layout so visitors keep the site's header, navigation and footer.
--}}
<x-layouts::public :title="__('Page not found')" :noindex="true">
    <section class="space-y-6 py-10 text-center">
        <p class="text-sm font-semibold tracking-widest text-zinc-500 dark:text-zinc-400">404</p>

        <h1 class="text-fluid-3xl font-semibold tracking-tight">{{ __('Page not found') }}</h1>

        <p class="mx-auto max-w-prose text-zinc-600 dark:text-zinc-400">
            {{ __('The page you are looking for does not exist or has been moved.') }}
        </p>

        <p>
            <a
                href="{{ \App\Support\LocalizedUrl::route('home') }}"
                class="inline-block rounded-md bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-300"
            >
                {{ __('Go to the home page') }}
            </a>
        </p>
    </section>
</x-layouts::public>
