@php
    $filterGroups = [
        'category' => ['label' => __('Category'), 'options' => $categoryOptions],
        'medium' => ['label' => __('Medium'), 'options' => $mediumOptions],
        'year' => ['label' => __('Year'), 'options' => collect($yearOptions)->mapWithKeys(fn (int $year) => [(string) $year => (string) $year])->all()],
    ];
@endphp

<x-layouts::public
    :title="$page->title"
    :description="\App\Support\MetaText::fromHtml($page->body)"
    :image="$artworks->first()?->imageUrl(\App\Models\Artwork::LARGE_CONVERSION)"
    wide
>
    <article class="space-y-8">
        <header class="space-y-4">
            <h1 class="text-3xl font-semibold tracking-tight">{{ $page->title }}</h1>

            @if (filled($page->body))
                <div class="prose prose-zinc dark:prose-invert max-w-3xl">
                    {!! $page->body !!}
                </div>
            @endif
        </header>

        @if ($artworks->isEmpty())
            <p class="text-zinc-500">{{ __('No artworks yet.') }}</p>
        @else
            <div x-data="artworkGallery" class="space-y-6">
                <div class="space-y-3" role="group" aria-label="{{ __('Filter artworks') }}">
                    @foreach ($filterGroups as $filterName => $filterGroup)
                        @continue($filterGroup['options'] === [])

                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="w-24 shrink-0 font-medium text-zinc-500">{{ $filterGroup['label'] }}</span>

                            <button
                                type="button"
                                class="rounded-full border px-3 py-1 transition-colors"
                                x-bind:class="isSelected(@js($filterName), '') ? 'border-zinc-900 bg-zinc-900 text-white dark:border-white dark:bg-white dark:text-zinc-900' : 'border-zinc-300 hover:border-zinc-500 dark:border-zinc-600'"
                                x-bind:aria-pressed="isSelected(@js($filterName), '')"
                                x-on:click="selectFilter(@js($filterName), '')"
                            >
                                {{ __('All') }}
                            </button>

                            @foreach ($filterGroup['options'] as $optionValue => $optionLabel)
                                <button
                                    type="button"
                                    class="rounded-full border px-3 py-1 transition-colors"
                                    x-show="isOptionAvailable(@js($filterName), @js((string) $optionValue))"
                                    x-bind:class="isSelected(@js($filterName), @js((string) $optionValue)) ? 'border-zinc-900 bg-zinc-900 text-white dark:border-white dark:bg-white dark:text-zinc-900' : 'border-zinc-300 hover:border-zinc-500 dark:border-zinc-600'"
                                    x-bind:aria-pressed="isSelected(@js($filterName), @js((string) $optionValue))"
                                    x-on:click="selectFilter(@js($filterName), @js((string) $optionValue))"
                                >
                                    {{ $optionLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <p class="sr-only" aria-live="polite" x-text="@js(__(':count artworks shown')).replace(':count', visibleItemCount)"></p>

                {{-- Phones: the script builds the slides from the grid items below. --}}
                <div x-ref="slider" x-show="isSliderActive" x-cloak class="swiper artwork-slider">
                    <div class="swiper-wrapper"></div>
                    <div class="swiper-pagination"></div>
                </div>

                {{-- Larger screens (and without JavaScript): Masonry positions the items; the sizer element defines the column width. --}}
                <div x-ref="grid" x-show="! isSliderActive" class="-mx-2">
                    <div data-artwork-grid-sizer class="w-1/2 sm:w-1/3 lg:w-1/4"></div>

                    @foreach ($artworks as $artwork)
                        @php
                            // The slider shows images at almost full phone width, so it uses the large version.
                            $slideSrcset = $artwork->imageSrcset(\App\Models\Artwork::LARGE_CONVERSION) ?: $artwork->imageSrcset(\App\Models\Artwork::THUMBNAIL_CONVERSION);
                        @endphp
                        <a
                            data-artwork-item
                            data-slide-src="{{ $artwork->imageUrl(\App\Models\Artwork::LARGE_CONVERSION) }}"
                            data-slide-srcset="{{ $slideSrcset }}"
                            data-category="{{ $artwork->category?->slug }}"
                            data-medium="{{ $artwork->artworkMedium?->slug }}"
                            data-year="{{ $artwork->year() }}"
                            data-base-href="{{ $artwork->publicUrl() }}"
                            href="{{ $artwork->publicUrl() }}"
                            class="group block w-1/2 p-2 sm:w-1/3 lg:w-1/4"
                        >
                            <img
                                src="{{ $artwork->imageUrl(\App\Models\Artwork::THUMBNAIL_CONVERSION) }}"
                                @if ($thumbnailSrcset = $artwork->imageSrcset(\App\Models\Artwork::THUMBNAIL_CONVERSION))
                                    srcset="{{ $thumbnailSrcset }}"
                                    sizes="(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw"
                                @endif
                                @if ($aspectRatio = $artwork->imageAspectRatio())
                                    style="aspect-ratio: {{ $aspectRatio }}"
                                @endif
                                alt="{{ $artwork->title }}"
                                loading="lazy"
                                class="w-full rounded-md bg-zinc-100 object-cover transition-opacity group-hover:opacity-85 dark:bg-zinc-800"
                            />
                            <span class="mt-1 block truncate text-sm text-zinc-600 dark:text-zinc-400">{{ $artwork->title }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </article>
</x-layouts::public>
