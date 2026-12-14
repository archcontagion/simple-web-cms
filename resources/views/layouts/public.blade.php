@props([
    'title' => null,
    // Plain-text summary for search results and link previews.
    'description' => null,
    // Absolute image URL for link previews (Open Graph / Twitter cards).
    'image' => null,
    // Open Graph type: "website" for overviews, "article" for single entries.
    'openGraphType' => 'website',
    // Keep search engines away from this page (a page's or post's "Hide from search engines").
    'noindex' => false,
])

@php
    use App\Enums\NavigationLocation;
    use App\Support\LocalizedUrl;
    use App\Support\NavigationMenu;
    use App\Support\TranslatedInput;

    // Gallery filters (?category=…) show the same content as the clean URL, so canonical
    // and language alternates keep only the blog pagination parameter.
    $indexedQueryKeys = ['page'];
    $canonicalUrl = LocalizedUrl::currentPage(app()->getLocale(), $indexedQueryKeys);
    $openGraphLocales = ['en' => 'en_US', 'de' => 'de_DE'];

    // Previews of unpublished changes: content (shared by Admin\PreviewController) or the navigation.
    $contentPreview ??= null;
    $isNavigationPreview = NavigationMenu::isPreviewingDrafts();
    $isPreview = $contentPreview !== null || $isNavigationPreview;

    // Last fallback for link previews: the site-wide image from config/cms.php.
    // Open Graph needs absolute URLs; media URLs are site-relative ("/storage/…").
    $image = filled($image) ? $image : config('cms.default_share_image');
    $image = filled($image) ? url($image) : null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => $title, 'followsAppearanceSetting' => true])

        @if ($isPreview)
            <meta name="robots" content="noindex, nofollow" />
        @elseif ($noindex)
            <meta name="robots" content="noindex" />
        @endif

        <link rel="canonical" href="{{ $canonicalUrl }}" />
        @foreach (TranslatedInput::supportedLocales() as $locale)
            <link rel="alternate" hreflang="{{ $locale }}" href="{{ LocalizedUrl::currentPage($locale, $indexedQueryKeys) }}" />
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ LocalizedUrl::currentPage(TranslatedInput::primaryLocale(), $indexedQueryKeys) }}" />

        @if (filled($description))
            <meta name="description" content="{{ $description }}" />
            <meta property="og:description" content="{{ $description }}" />
        @endif
        <meta property="og:title" content="{{ $title ?? config('app.name') }}" />
        <meta property="og:type" content="{{ $openGraphType }}" />
        <meta property="og:url" content="{{ $canonicalUrl }}" />
        <meta property="og:site_name" content="{{ config('app.name') }}" />
        <meta property="og:locale" content="{{ $openGraphLocales[app()->getLocale()] ?? app()->getLocale() }}" />
        @if (filled($image))
            <meta property="og:image" content="{{ $image }}" />
            <meta name="twitter:card" content="summary_large_image" />
        @endif
    </head>
    <body class="min-h-screen bg-white text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
        {{-- One container for every public page; its maximum width is the "site" size in resources/css/app.css. --}}
        @if ($isPreview)
            {{-- Only logged-in users get here; reminds them this is not what visitors see yet. --}}
            <div class="sticky top-0 z-40 bg-amber-300 text-sm text-amber-950">
                <div class="mx-auto flex max-w-site flex-wrap items-center gap-x-4 gap-y-1 px-6 py-2">
                    <strong>{{ $contentPreview !== null ? __('Preview of unpublished changes') : __('Preview of the unpublished navigation') }}</strong>

                    @if ($contentPreview !== null)
                        <span class="flex gap-2">
                            @foreach ($contentPreview['localeUrls'] as $locale => $localeUrl)
                                <a href="{{ $localeUrl }}" @class(['uppercase underline-offset-4 hover:underline', 'font-bold underline' => app()->getLocale() === $locale])>{{ $locale }}</a>
                            @endforeach
                        </span>
                        <a href="{{ $contentPreview['editUrl'] }}" class="ms-auto underline underline-offset-4">{{ __('Back to editing') }}</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="ms-auto underline underline-offset-4">{{ __('Back to the navigation editor') }}</a>
                    @endif
                </div>
            </div>
        @endif

        <div class="mx-auto max-w-site">
            {{--
                Below lg (1024px, i.e. phones and tablets) the navigation folds into a hamburger
                menu that opens below the header; from lg on it is shown in the header bar.
            --}}
            <header
                class="border-b border-zinc-200 dark:border-zinc-700"
                x-data="{ isMobileMenuOpen: false }"
                x-on:keydown.escape.window="isMobileMenuOpen = false"
            >
                <div class="flex items-center justify-between gap-x-6 px-6 py-8">
                    <a href="{{ LocalizedUrl::route('home') }}" class="flex items-center gap-2 font-medium">
                        <x-app-logo-icon class="size-6 shrink-0" />
                        {{ config('app.name', 'Laravel') }}
                    </a>

                    <x-site-navigation :location="NavigationLocation::Header" class="hidden flex-1 lg:block" />

                    <div class="hidden items-center gap-3 text-sm lg:flex">
                        @include('partials.public-header-tools')
                    </div>

                    <button
                        type="button"
                        class="-me-2 inline-flex size-10 cursor-pointer items-center justify-center rounded-md hover:bg-zinc-100 lg:hidden dark:hover:bg-zinc-800"
                        aria-controls="mobile-menu"
                        x-bind:aria-expanded="isMobileMenuOpen.toString()"
                        x-bind:aria-label="isMobileMenuOpen ? @js(__('Close menu')) : @js(__('Open menu'))"
                        aria-label="{{ __('Open menu') }}"
                        x-on:click="isMobileMenuOpen = ! isMobileMenuOpen"
                    >
                        {{-- Hamburger while closed, × while open. --}}
                        <svg x-show="! isMobileMenuOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="size-6"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
                        <svg x-show="isMobileMenuOpen" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="size-6"><path d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>

                <div
                    id="mobile-menu"
                    x-show="isMobileMenuOpen"
                    x-cloak
                    x-transition.opacity
                    class="space-y-6 border-t border-zinc-200 px-6 py-4 lg:hidden dark:border-zinc-700"
                >
                    <x-site-navigation :location="NavigationLocation::Header" variant="stacked" />

                    <div class="flex items-center justify-between gap-3 text-sm">
                        @include('partials.public-header-tools')
                    </div>
                </div>
            </header>

            <main class="px-6 py-10">
                {{ $slot }}
            </main>

            <footer class="border-t border-zinc-200 dark:border-zinc-700">
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-6 py-6 text-sm text-zinc-600 dark:text-zinc-400">
                    <x-site-navigation :location="NavigationLocation::Footer" />

                    <span>&copy; {{ now()->year }} {{ config('app.name') }}</span>
                </div>
            </footer>
        </div>

        @fluxScripts
    </body>
</html>
