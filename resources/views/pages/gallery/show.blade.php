@php
    // Medium and year are dropdowns whose options the gallery script narrows down to the
    // values that exist for the current selection. Lists (not keyed objects) keep the order:
    // JavaScript would sort numeric keys like years ascending.
    $dropdownFilters = [
        'medium' => [
            'label' => __('Medium'),
            'allLabel' => __('All media'),
            'options' => collect($mediumOptions)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values()->all(),
        ],
        'year' => [
            'label' => __('Year'),
            'allLabel' => __('All years'),
            'options' => collect($yearOptions)->map(fn (int $year) => ['value' => (string) $year, 'label' => (string) $year])->values()->all(),
        ],
    ];
    // The first rows are visible right away, so they load immediately; the rest load
    // shortly before they scroll into view (resources/js/lazy-images.js).
    $immediatelyLoadedThumbnailCount = 8;
    $thumbnailSizes = '(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw';
    $selectedPillClasses = 'border-zinc-900 bg-zinc-900 text-white dark:border-white dark:bg-white dark:text-zinc-900';
    $unselectedPillClasses = 'border-zinc-300 hover:border-zinc-500 dark:border-zinc-600';
@endphp

<x-layouts::public
    :title="$page->seoTitleOr($page->title)"
    :description="$page->metaDescriptionOr(\App\Support\MetaText::fromHtml($page->body))"
    :image="$page->shareImageUrlOr($artworks->first()?->shareImageUrl() ?: null)"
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

        {{-- Without JavaScript the <noscript> copies are shown instead of the lazy placeholders. --}}
        <noscript><style>.artwork-lazy-image { display: none; }</style></noscript>

        @if ($artworks->isEmpty())
            <p class="text-zinc-500">{{ __('No artworks yet.') }}</p>
        @else
            <div x-data="artworkGallery" class="space-y-6">
                {{--
                    One row on larger screens: category buttons, then medium and year dropdowns, the
                    result count and a reset. On phones (below 640px) the categories are stacked.
                --}}
                <div class="flex flex-col gap-3 text-sm lg:flex-row lg:items-center" role="group" aria-label="{{ __('Filter artworks') }}">
                    @if ($categoryOptions !== [])
                        <div class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap">
                            <button
                                type="button"
                                class="w-full min-w-0 truncate rounded-full border px-3 py-1 transition-colors sm:w-auto sm:shrink-0"
                                x-bind:class="isSelected('category', '') ? @js($selectedPillClasses) : @js($unselectedPillClasses)"
                                x-bind:aria-pressed="isSelected('category', '')"
                                x-on:click="selectFilter('category', '')"
                            >
                                {{ __('All') }}
                            </button>

                            @foreach ($categoryOptions as $categorySlug => $categoryName)
                                <button
                                    type="button"
                                    class="w-full min-w-0 truncate rounded-full border px-3 py-1 transition-colors sm:w-auto sm:shrink-0"
                                    title="{{ $categoryName }}"
                                    x-bind:class="isSelected('category', @js((string) $categorySlug)) ? @js($selectedPillClasses) : @js($unselectedPillClasses)"
                                    x-bind:aria-pressed="isSelected('category', @js((string) $categorySlug))"
                                    x-on:click="selectFilter('category', @js((string) $categorySlug))"
                                >
                                    {{ $categoryName }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-2 lg:ms-auto">
                        @foreach ($dropdownFilters as $filterName => $dropdownFilter)
                            @continue($dropdownFilter['options'] === [])

                            <label class="sr-only" for="artwork-filter-{{ $filterName }}">{{ $dropdownFilter['label'] }}</label>
                            <select
                                id="artwork-filter-{{ $filterName }}"
                                class="select-with-chevron rounded-full border border-zinc-300 bg-white py-1 ps-3 text-sm dark:border-zinc-600 dark:bg-zinc-900"
                                x-bind:class="! isSelected(@js($filterName), '') && @js('border-zinc-900 dark:border-white')"
                                x-on:change="selectFilter(@js($filterName), $event.target.value)"
                            >
                                <option value="" x-bind:selected="isSelected(@js($filterName), '')">{{ $dropdownFilter['allLabel'] }}</option>
                                {{-- Without JavaScript this list stays empty and the grid simply shows everything. --}}
                                <template x-for="option in availableOptions(@js($filterName), @js($dropdownFilter['options']))" x-bind:key="option.value">
                                    <option x-bind:value="option.value" x-bind:selected="isSelected(@js($filterName), option.value)" x-text="option.label"></option>
                                </template>
                            </select>
                        @endforeach

                        <span class="ms-1 text-zinc-500" aria-live="polite" x-text="visibleItemCount === 1 ? @js(__(':count artwork')).replace(':count', 1) : @js(__(':count artworks')).replace(':count', visibleItemCount)"></span>

                        <button
                            type="button"
                            class="text-zinc-500 underline-offset-4 hover:text-zinc-900 hover:underline dark:hover:text-zinc-100"
                            x-show="hasActiveFilter"
                            x-cloak
                            x-on:click="selectFilter('category', '')"
                        >
                            {{ __('Reset') }}
                        </button>
                    </div>
                </div>

                {{-- Phones: the script builds the slides from the grid items below. --}}
                <div x-show="isSliderActive" x-cloak>
                    {{-- Above the slides: the arrows on the left, the progress bar filling the rest of the line. --}}
                    <div class="mb-3 flex items-center gap-4">
                        {{-- Negative margin lines the first arrow icon up with the content edge; the buttons keep a large tap area. --}}
                        <div class="-ms-2.5 flex items-center">
                            <button type="button" x-ref="sliderPreviousButton" class="artwork-slider-arrow" aria-label="{{ __('Previous artwork') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-5"><path d="M15 6l-6 6 6 6" /></svg>
                            </button>
                            <button type="button" x-ref="sliderNextButton" class="artwork-slider-arrow" aria-label="{{ __('Next artwork') }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="size-5"><path d="M9 6l6 6-6 6" /></svg>
                            </button>
                        </div>

                        {{-- Swiper's A11y module already announces the slide position, so the bar is decorative. --}}
                        <div class="artwork-slider-progress" aria-hidden="true">
                            <div class="artwork-slider-progress-fill" x-bind:style="{ transform: `scaleX(${sliderProgress})` }"></div>
                        </div>
                    </div>

                    <div x-ref="slider" class="swiper artwork-slider">
                        <div class="swiper-wrapper"></div>
                    </div>
                </div>

                {{-- Larger screens (and without JavaScript): Masonry positions the items; the sizer element defines the column width. --}}
                <div x-ref="grid" x-show="! isSliderActive" class="-mx-2">
                    <div data-artwork-grid-sizer class="w-1/2 sm:w-1/3 lg:w-1/4"></div>

                    @foreach ($artworks as $artwork)
                        @php
                            $thumbnailSrc = $artwork->imageUrl(\App\Models\Artwork::THUMBNAIL_CONVERSION);
                            $thumbnailSrcset = $artwork->imageSrcset(\App\Models\Artwork::THUMBNAIL_CONVERSION);
                            $aspectRatio = $artwork->imageAspectRatio();
                            $loadsImmediately = $loop->index < $immediatelyLoadedThumbnailCount;
                            // The slider shows images at almost full phone width, so it uses the large version.
                            $slideSrcset = $artwork->imageSrcset(\App\Models\Artwork::LARGE_CONVERSION) ?: $thumbnailSrcset;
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
                            {{-- The wrapper reserves the image's space (aspect ratio) and shows a grey placeholder while it loads. --}}
                            <span
                                class="block overflow-hidden rounded-md bg-zinc-100 transition-opacity group-hover:opacity-85 dark:bg-zinc-800"
                                @if ($aspectRatio) style="aspect-ratio: {{ $aspectRatio }}" @endif
                            >
                                @if ($loadsImmediately)
                                    <img
                                        src="{{ $thumbnailSrc }}"
                                        @if ($thumbnailSrcset) srcset="{{ $thumbnailSrcset }}" sizes="{{ $thumbnailSizes }}" @endif
                                        alt="{{ $artwork->title }}"
                                        @if ($loop->first) fetchpriority="high" @endif
                                        class="h-full w-full object-cover"
                                    />
                                @else
                                    <img
                                        data-lazy-src="{{ $thumbnailSrc }}"
                                        @if ($thumbnailSrcset) data-lazy-srcset="{{ $thumbnailSrcset }}" sizes="{{ $thumbnailSizes }}" @endif
                                        alt="{{ $artwork->title }}"
                                        class="artwork-lazy-image h-full w-full object-cover"
                                    />
                                    {{-- Without JavaScript (and for crawlers that do not run it) the real image is used. --}}
                                    <noscript>
                                        <img
                                            src="{{ $thumbnailSrc }}"
                                            @if ($thumbnailSrcset) srcset="{{ $thumbnailSrcset }}" sizes="{{ $thumbnailSizes }}" @endif
                                            alt="{{ $artwork->title }}"
                                            loading="lazy"
                                            class="h-full w-full object-cover"
                                        />
                                    </noscript>
                                @endif
                            </span>
                            <span class="mt-1 block truncate text-sm text-zinc-600 dark:text-zinc-400">{{ $artwork->title }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </article>
</x-layouts::public>
