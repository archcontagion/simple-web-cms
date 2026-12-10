@php
    /*
     * $sections (App\Support\VideoGallerySections): videos without a group first, then
     * one titled section per group. The lightbox works on one flat list across all
     * sections, so each card knows its position in that list.
     */
    $videos = collect($sections)->flatMap(fn (array $section) => $section['videos'])->values();

    // Everything the lightbox needs; the player URL is only requested once a card is clicked.
    $videoPlayerData = $videos->map(fn (\App\Models\Video $video): array => [
        'title' => $video->title,
        'descriptionHtml' => (string) $video->description,
        'embedUrl' => $video->embedUrl(),
    ])->values();
    $cardImageSizes = '(min-width: 1600px) 520px, (min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw';
@endphp

<x-layouts::public
    :title="$page->seoTitleOr($page->title)"
    :description="$page->metaDescriptionOr(\App\Support\MetaText::fromHtml($page->body))"
    :image="$page->shareImageUrlOr($videos->first()?->shareImageUrl() ?: null)"
    :noindex="$page->noindex"
>
    <article class="space-y-8">
        <header class="space-y-4">
            <h1 class="text-fluid-3xl font-semibold tracking-tight">{{ $page->title }}</h1>

            @if (filled($page->body))
                <div class="prose prose-zinc dark:prose-invert max-w-3xl">
                    {!! $page->body !!}
                </div>
            @endif
        </header>

        @if ($videos->isEmpty())
            <p class="text-zinc-500">{{ __('No videos yet.') }}</p>
        @else
            <div x-data="videoGallery(@js($videoPlayerData))" x-on:keydown.escape.window="closeVideo()">
                <div class="space-y-12">
                    @foreach ($sections as $section)
                        <section @if ($section['group']) id="{{ $section['group']->anchor() }}" aria-labelledby="{{ $section['group']->anchor() }}-title" @endif class="space-y-4">
                            @if ($section['group'])
                                <h2 id="{{ $section['group']->anchor() }}-title" class="text-fluid-2xl font-semibold tracking-tight">{{ $section['group']->title }}</h2>

                                {{-- Sanitized rich text (App\Support\HtmlSanitizer). --}}
                                @if (filled($section['group']->description))
                                    <div class="prose prose-zinc dark:prose-invert max-w-3xl">
                                        {!! $section['group']->description !!}
                                    </div>
                                @endif
                            @endif

                        <ul class="grid gap-x-6 gap-y-8 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($section['videos'] as $video)
                                @php
                                    $positionInGallery = $videos->search($video, strict: true);
                                @endphp
                                <li class="space-y-2">
                                    {{-- A real link, so the video stays reachable without JavaScript; with it, the click opens the lightbox. --}}
                                    <a
                                        href="{{ $video->url }}"
                                        class="group block"
                                        x-on:click.prevent="openVideo({{ $positionInGallery }})"
                                        aria-label="{{ __('Play video: :title', ['title' => $video->title]) }}"
                                    >
                                        <span class="relative block aspect-video overflow-hidden rounded-md bg-zinc-100 dark:bg-zinc-800">
                                            <img
                                                src="{{ $video->thumbnailUrl() }}"
                                                @if ($thumbnailSrcset = $video->thumbnailSrcset()) srcset="{{ $thumbnailSrcset }}" sizes="{{ $cardImageSizes }}" @endif
                                                alt=""
                                                @if ($positionInGallery >= 6) loading="lazy" @endif
                                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                            />
                                            <span class="absolute inset-0 flex items-center justify-center">
                                                <span class="flex size-16 items-center justify-center rounded-full bg-black/65 text-white transition-colors group-hover:bg-red-600 group-focus-visible:bg-red-600">
                                                    {{-- The triangle is drawn right of the viewBox centre on purpose: its centroid sits in the middle, which looks centred. --}}
                                                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="size-8"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11.24-6.86a1 1 0 0 0 0-1.72L9.5 4.28A1 1 0 0 0 8 5.14Z" /></svg>
                                                </span>
                                            </span>
                                        </span>
                                        <span class="mt-2 block font-medium group-hover:underline">{{ $video->title }}</span>
                                    </a>

                                    {{-- Tells visitors before the click what loading the player means (two-click solution). --}}
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                        {{ __('Clicking loads the video from :platform; data is transferred to :operator.', ['platform' => $video->platform->label(), 'operator' => $video->platform->operator()]) }}
                                        <a href="{{ $video->platform->privacyPolicyUrl() }}" target="_blank" rel="noopener" class="underline underline-offset-2">{{ __('Privacy policy') }}</a>
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                        </section>
                    @endforeach
                </div>

                {{-- Lightbox: the iframe exists only while a video is open (x-if), so nothing loads before the click. --}}
                <div
                    x-show="activeVideo !== null"
                    x-cloak
                    x-transition.opacity
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 p-4"
                    x-on:click.self="closeVideo()"
                    role="dialog"
                    aria-modal="true"
                    x-bind:aria-label="activeVideo?.title"
                >
                    <div class="w-full max-w-5xl space-y-3">
                        <div class="flex justify-end">
                            <button
                                type="button"
                                x-ref="closeButton"
                                x-on:click="closeVideo()"
                                class="cursor-pointer rounded-full p-2 text-white hover:bg-white/15"
                                aria-label="{{ __('Close') }}"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="size-6"><path d="M6 6l12 12M18 6L6 18" /></svg>
                            </button>
                        </div>

                        <div class="aspect-video w-full overflow-hidden rounded-lg bg-black">
                            <template x-if="activeVideo !== null">
                                <iframe
                                    x-bind:src="activeVideo.embedUrl"
                                    x-bind:title="activeVideo.title"
                                    class="h-full w-full"
                                    allow="autoplay; fullscreen; picture-in-picture; encrypted-media"
                                    allowfullscreen
                                    referrerpolicy="strict-origin-when-cross-origin"
                                ></iframe>
                            </template>
                        </div>

                        <h2 class="text-lg font-semibold text-white" x-text="activeVideo?.title"></h2>
                        {{-- Description HTML is sanitized when saved (App\Support\HtmlSanitizer). --}}
                        <div class="prose prose-invert max-w-none" x-show="activeVideo?.descriptionHtml" x-html="activeVideo?.descriptionHtml"></div>
                    </div>
                </div>
            </div>
        @endif
    </article>
</x-layouts::public>
