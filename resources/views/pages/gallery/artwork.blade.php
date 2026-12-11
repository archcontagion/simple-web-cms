@php
    use App\Models\Artwork;

    $largeSrcset = $artwork->imageSrcset(Artwork::LARGE_CONVERSION);
    $originalImageUrl = $artwork->image()?->getUrl();
@endphp

<x-layouts::public
    :title="$artwork->title.' – '.$page->title"
    :description="filled($artwork->description) ? \App\Support\MetaText::fromHtml($artwork->description) : $artwork->title"
    :image="$artwork->shareImageUrl() ?: null"
    open-graph-type="article"
>
    <article class="space-y-6">
        <nav class="flex flex-wrap items-center justify-between gap-4 text-sm">
            <a href="{{ $page->publicUrlWithQuery($filterQuery) }}" class="underline-offset-4 hover:underline">
                ← {{ __('Back to overview') }}
            </a>

            <div class="flex items-center gap-4">
                @if ($previousArtwork)
                    <a href="{{ $previousArtwork->publicUrl($filterQuery) }}" rel="prev" class="underline-offset-4 hover:underline">
                        ‹ {{ __('Previous') }}
                    </a>
                @endif
                @if ($nextArtwork)
                    <a href="{{ $nextArtwork->publicUrl($filterQuery) }}" rel="next" class="underline-offset-4 hover:underline">
                        {{ __('Next') }} ›
                    </a>
                @endif
            </div>
        </nav>

        <figure class="space-y-4">
            <a href="{{ $originalImageUrl }}" target="_blank" title="{{ __('View full size') }}" class="block">
                <img
                    src="{{ $artwork->imageUrl(Artwork::LARGE_CONVERSION) }}"
                    @if ($largeSrcset)
                        srcset="{{ $largeSrcset }}"
                        sizes="(min-width: 1280px) 1216px, 100vw"
                    @endif
                    @if ($aspectRatio = $artwork->imageAspectRatio())
                        style="aspect-ratio: {{ $aspectRatio }}"
                    @endif
                    alt="{{ $artwork->title }}"
                    class="mx-auto max-h-[80vh] w-auto max-w-full cursor-zoom-in rounded-md object-contain"
                />
            </a>

            <figcaption class="mx-auto max-w-3xl space-y-3">
                <h1 class="text-fluid-2xl font-semibold tracking-tight">{{ $artwork->title }}</h1>

                <div class="flex flex-wrap items-baseline gap-x-6 gap-y-1 text-sm text-zinc-500">
                    <dl class="contents">
                        @if ($artwork->category)
                            <div class="flex gap-1"><dt>{{ __('Category') }}:</dt><dd>{{ $artwork->category->name }}</dd></div>
                        @endif
                        @if ($artwork->artworkMedium)
                            <div class="flex gap-1"><dt>{{ __('Medium') }}:</dt><dd>{{ $artwork->artworkMedium->name }}</dd></div>
                        @endif
                        @if ($artwork->year())
                            <div class="flex gap-1"><dt>{{ __('Year') }}:</dt><dd>{{ $artwork->year() }}</dd></div>
                        @endif
                    </dl>

                    @if ($originalImageUrl)
                        <a href="{{ $originalImageUrl }}" target="_blank" class="underline underline-offset-4 hover:text-zinc-700 dark:hover:text-zinc-300">
                            {{ __('View full size') }}
                        </a>
                    @endif
                </div>

                @if (filled($artwork->description))
                    {{-- Sanitized on save (HtmlSanitizer), like page and post bodies. --}}
                    <div class="prose prose-zinc dark:prose-invert max-w-none">
                        {!! $artwork->description !!}
                    </div>
                @endif
            </figcaption>
        </figure>
    </article>
</x-layouts::public>
