{{--
    Language switch and Log in / Dashboard link of the public header; shown in the header
    bar on large screens and in the mobile menu below that (layouts/public.blade.php).
--}}
@php
    use App\Support\LocalizedUrl;
    use App\Support\TranslatedInput;
@endphp

<div class="flex items-center gap-1" aria-label="{{ __('Language') }}">
    @foreach (TranslatedInput::supportedLocales() as $locale)
        {{-- The same page in the other language; data-language-switch lets the gallery script carry its filters over. --}}
        <a
            href="{{ LocalizedUrl::currentPage($locale) }}"
            hreflang="{{ $locale }}"
            lang="{{ $locale }}"
            data-language-switch
            @class([
                'rounded px-1.5 py-0.5 uppercase',
                'bg-zinc-100 font-semibold dark:bg-zinc-800' => app()->getLocale() === $locale,
                'text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100' => app()->getLocale() !== $locale,
            ])
            @if (app()->getLocale() === $locale) aria-current="true" @endif
        >{{ $locale }}</a>
    @endforeach
</div>

@auth
    <a href="{{ route('dashboard') }}" class="underline-offset-4 hover:underline">
        {{ __('Dashboard') }}
    </a>
@else
    <a href="{{ route('login') }}" class="underline-offset-4 hover:underline">
        {{ __('Log in') }}
    </a>
@endauth
