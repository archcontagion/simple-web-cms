import imagesLoaded from 'imagesloaded';
import Masonry from 'masonry-layout';
import Swiper from 'swiper';
// Manipulation provides removeAllSlides()/appendSlide(), used to rebuild the slides when filtering.
import { A11y, Keyboard, Manipulation, Navigation } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/a11y';
import { observeLazyImages } from './lazy-images';

/**
 * Filters are applied in this order. Choosing a filter resets the ones after it
 * (a new category resets medium and year), and each filter only offers values that
 * exist among the artworks matching the filters before it.
 */
const FILTER_ORDER = ['category', 'medium', 'year'];

const VISIBLE_ITEM_SELECTOR = '[data-artwork-item]:not([hidden])';

/**
 * Below Tailwind's "sm" breakpoint (640px) the gallery is a swipeable slider,
 * above it a masonry grid.
 */
const MOBILE_MEDIA_QUERY = '(max-width: 639px)';

/**
 * Artwork gallery with instant category / medium / year filtering, shown as a Masonry
 * grid on larger screens and as a Swiper slider on phones.
 *
 * Markup expected inside the component:
 * - x-ref="grid" containing a [data-artwork-grid-sizer] element (sets the column width)
 * - grid items with data-artwork-item, data-category, data-medium, data-year, data-base-href
 *   and optionally data-slide-src / data-slide-srcset (a larger image for the slider)
 * - x-ref="slider": a Swiper container with an empty .swiper-wrapper, and
 *   x-ref="sliderPreviousButton" / x-ref="sliderNextButton" for the arrows
 * - a progress bar fill bound to sliderProgress (0 to 1, reaching 1 on the last slide)
 *
 * The grid items are the single source: slider slides are built from them, so the
 * artworks are not rendered twice in the HTML.
 */
export function registerArtworkGallery(Alpine) {
    Alpine.data('artworkGallery', () => {
        // DOM nodes and library instances stay outside Alpine's reactive state,
        // so Alpine does not wrap them in proxies.
        let artworkItems = [];
        let masonryLayout = null;
        let artworkSlider = null;
        let mobileMediaQuery = null;
        let onScreenSizeChange = null;
        let stopObservingLazyImages = () => {};
        let isMasonryLayoutScheduled = false;

        return {
            selectedFilters: { category: '', medium: '', year: '' },
            isSliderActive: false,
            sliderProgress: 0,

            init() {
                artworkItems = Array.from(this.$refs.grid.querySelectorAll('[data-artwork-item]'));

                this.readFiltersFromUrl();
                this.updateItemVisibility({ animateEntering: false });

                // Thumbnails beyond the first rows load only when they get near the viewport.
                stopObservingLazyImages = observeLazyImages(
                    Array.from(this.$refs.grid.querySelectorAll('img[data-lazy-src]')),
                    () => this.scheduleMasonryLayout(),
                );

                mobileMediaQuery = window.matchMedia(MOBILE_MEDIA_QUERY);
                onScreenSizeChange = () => this.applyLayoutForScreenSize();
                mobileMediaQuery.addEventListener('change', onScreenSizeChange);

                this.applyLayoutForScreenSize();
            },

            destroy() {
                mobileMediaQuery?.removeEventListener('change', onScreenSizeChange);
                stopObservingLazyImages();
                this.destroyMasonry();
                this.destroySlider();
            },

            /**
             * Shows the slider on phones and the grid otherwise; also runs when the screen
             * size changes (e.g. rotating a tablet). The visible container is shown before its
             * library starts, because both measure their container.
             */
            async applyLayoutForScreenSize() {
                const shouldShowSlider = mobileMediaQuery.matches;
                this.isSliderActive = shouldShowSlider;
                await this.$nextTick();

                if (shouldShowSlider) {
                    this.destroyMasonry();
                    this.createSlider();
                } else {
                    this.destroySlider();
                    this.createMasonry();
                }
            },

            createMasonry() {
                if (masonryLayout !== null) {
                    return;
                }

                masonryLayout = new Masonry(this.$refs.grid, {
                    itemSelector: VISIBLE_ITEM_SELECTOR,
                    columnWidth: '[data-artwork-grid-sizer]',
                    percentPosition: true,
                    transitionDuration: '0.4s',
                });

                // Items reserve space via aspect-ratio, but re-layout as images arrive in case
                // stored dimensions are missing.
                imagesLoaded(this.$refs.grid).on('progress', () => masonryLayout?.layout());
            },

            /**
             * Re-layout once per animation frame when several lazy images finish at once
             * (only needed for images whose dimensions were not stored at upload).
             */
            scheduleMasonryLayout() {
                if (masonryLayout === null || isMasonryLayoutScheduled) {
                    return;
                }

                isMasonryLayoutScheduled = true;
                requestAnimationFrame(() => {
                    isMasonryLayoutScheduled = false;
                    masonryLayout?.layout();
                });
            },

            destroyMasonry() {
                masonryLayout?.destroy();
                masonryLayout = null;
            },

            createSlider() {
                if (artworkSlider !== null) {
                    return;
                }

                artworkSlider = new Swiper(this.$refs.slider, {
                    modules: [A11y, Keyboard, Manipulation, Navigation],
                    // A sliver of the neighbouring slides shows that the gallery can be swiped.
                    slidesPerView: 1.15,
                    centeredSlides: true,
                    spaceBetween: 12,
                    keyboard: { enabled: true },
                    // Swiper marks the arrow at either end with "swiper-button-disabled" (styled in app.css).
                    navigation: { prevEl: this.$refs.sliderPreviousButton, nextEl: this.$refs.sliderNextButton },
                    on: { slideChange: () => this.updateSliderProgress() },
                });

                this.refreshSlides();
            },

            /**
             * The share of slides seen so far, counting the current one: the bar is
             * partly filled on the first slide and full on the last.
             */
            updateSliderProgress() {
                const slideCount = artworkSlider?.slides.length ?? 0;

                this.sliderProgress = slideCount === 0 ? 0 : (artworkSlider.activeIndex + 1) / slideCount;
            },

            destroySlider() {
                artworkSlider?.destroy(true, true);
                artworkSlider = null;
            },

            /**
             * Rebuilds the slides from the grid items that match the current filters.
             */
            refreshSlides() {
                if (artworkSlider === null) {
                    return;
                }

                const visibleItems = artworkItems.filter((item) => !item.hidden);

                artworkSlider.removeAllSlides();
                artworkSlider.appendSlide(visibleItems.map((item) => this.createSlideElement(item)));
                artworkSlider.slideTo(0, 0);
                // slideTo() fires no slideChange when already on the first slide, but the slide count may have changed.
                this.updateSliderProgress();
            },

            createSlideElement(gridItem) {
                const gridImage = gridItem.querySelector('img');

                const slideImage = document.createElement('img');
                slideImage.src = gridItem.dataset.slideSrc || gridImage.src;
                slideImage.srcset = gridItem.dataset.slideSrcset || gridImage.srcset;
                slideImage.sizes = '90vw';
                slideImage.alt = gridImage.alt;
                slideImage.loading = 'lazy';
                slideImage.style.aspectRatio = gridImage.style.aspectRatio;
                slideImage.className = 'artwork-slide-image';

                const slideCaption = document.createElement('span');
                slideCaption.className = 'artwork-slide-caption';
                slideCaption.textContent = gridImage.alt;

                const slideLink = document.createElement('a');
                slideLink.href = gridItem.href;
                slideLink.append(slideImage, slideCaption);

                const slide = document.createElement('div');
                slide.className = 'swiper-slide';
                slide.append(slideLink);

                return slide;
            },

            selectFilter(filterName, value) {
                this.selectedFilters[filterName] = value;

                for (const laterFilterName of FILTER_ORDER.slice(FILTER_ORDER.indexOf(filterName) + 1)) {
                    this.selectedFilters[laterFilterName] = '';
                }

                this.updateItemVisibility({ animateEntering: true });
                this.writeFiltersToUrl();

                // Masonry animates the remaining items from their old to their new positions.
                if (masonryLayout !== null) {
                    masonryLayout.reloadItems();
                    masonryLayout.layout();
                }

                this.refreshSlides();
            },

            isSelected(filterName, value) {
                return this.selectedFilters[filterName] === value;
            },

            isOptionAvailable(filterName, value) {
                const precedingFilterNames = FILTER_ORDER.slice(0, FILTER_ORDER.indexOf(filterName));

                return artworkItems.some(
                    (item) => item.dataset[filterName] === value && this.itemMatches(item, precedingFilterNames),
                );
            },

            /**
             * The dropdown options (value/label pairs from the server) that match at least one
             * artwork under the filters before this one.
             */
            availableOptions(filterName, options) {
                return options.filter((option) => this.isOptionAvailable(filterName, option.value));
            },

            get hasActiveFilter() {
                return FILTER_ORDER.some((filterName) => this.selectedFilters[filterName] !== '');
            },

            get visibleItemCount() {
                return artworkItems.filter((item) => this.itemMatches(item, FILTER_ORDER)).length;
            },

            itemMatches(item, filterNames) {
                return filterNames.every(
                    (filterName) => this.selectedFilters[filterName] === '' || item.dataset[filterName] === this.selectedFilters[filterName],
                );
            },

            updateItemVisibility({ animateEntering }) {
                const filterQueryString = this.filterQueryString();

                for (const item of artworkItems) {
                    const shouldBeVisible = this.itemMatches(item, FILTER_ORDER);

                    if (shouldBeVisible && item.hidden && animateEntering) {
                        item.classList.add('artwork-grid-item-entering');
                        item.addEventListener('animationend', () => item.classList.remove('artwork-grid-item-entering'), { once: true });
                    }

                    item.hidden = !shouldBeVisible;

                    // The detail page uses the filters for its previous/next links.
                    item.href = item.dataset.baseHref + filterQueryString;
                }
            },

            readFiltersFromUrl() {
                const searchParameters = new URL(window.location.href).searchParams;

                for (const filterName of FILTER_ORDER) {
                    const requestedValue = searchParameters.get(filterName) ?? '';

                    // Ignore values that no longer exist (e.g. an old bookmarked link).
                    this.selectedFilters[filterName] = requestedValue !== '' && this.isOptionAvailable(filterName, requestedValue)
                        ? requestedValue
                        : '';
                }
            },

            writeFiltersToUrl() {
                const currentUrl = new URL(window.location.href);

                for (const filterName of FILTER_ORDER) {
                    const selectedValue = this.selectedFilters[filterName];

                    if (selectedValue === '') {
                        currentUrl.searchParams.delete(filterName);
                    } else {
                        currentUrl.searchParams.set(filterName, selectedValue);
                    }
                }

                window.history.replaceState(window.history.state, '', currentUrl);

                // Switching language keeps the visitor's filter selection.
                for (const languageLink of document.querySelectorAll('a[data-language-switch]')) {
                    const languageUrl = new URL(languageLink.href);
                    languageUrl.search = this.filterQueryString();
                    languageLink.href = languageUrl.toString();
                }
            },

            filterQueryString() {
                const searchParameters = new URLSearchParams();

                for (const filterName of FILTER_ORDER) {
                    if (this.selectedFilters[filterName] !== '') {
                        searchParameters.set(filterName, this.selectedFilters[filterName]);
                    }
                }

                const queryString = searchParameters.toString();

                return queryString === '' ? '' : `?${queryString}`;
            },
        };
    });
}
