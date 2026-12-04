/**
 * How far outside the viewport an image starts loading (CSS margin syntax: vertical horizontal).
 * About one screen ahead, so images are usually ready by the time they scroll into view.
 */
const LOAD_DISTANCE = '600px 0px';

/**
 * Loads images marked with data-lazy-src (and optionally data-lazy-srcset) once they come
 * within LOAD_DISTANCE of the viewport. Images that are hidden (display: none, e.g. filtered
 * out) never intersect, so they only load after they are shown again.
 *
 * Returns a function that stops observing.
 *
 * @param {HTMLImageElement[]} images
 * @param {(image: HTMLImageElement) => void} [onImageLoaded]
 * @returns {() => void}
 */
export function observeLazyImages(images, onImageLoaded) {
    if (!('IntersectionObserver' in window)) {
        images.forEach((image) => loadImage(image, onImageLoaded));

        return () => {};
    }

    const visibilityObserver = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (!entry.isIntersecting) {
                    continue;
                }

                visibilityObserver.unobserve(entry.target);
                loadImage(entry.target, onImageLoaded);
            }
        },
        { rootMargin: LOAD_DISTANCE },
    );

    images.forEach((image) => visibilityObserver.observe(image));

    return () => visibilityObserver.disconnect();
}

/**
 * Swaps the data attributes in as real sources. srcset is set before src, so the browser
 * picks the right size from the start instead of downloading src first.
 */
function loadImage(image, onImageLoaded) {
    image.addEventListener(
        'load',
        () => {
            image.classList.add('is-loaded');
            onImageLoaded?.(image);
        },
        { once: true },
    );

    if (image.dataset.lazySrcset) {
        image.srcset = image.dataset.lazySrcset;
    }

    image.src = image.dataset.lazySrc;

    delete image.dataset.lazySrc;
    delete image.dataset.lazySrcset;
}
