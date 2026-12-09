/**
 * Video gallery page (resources/views/pages/videos/show.blade.php): clicking a card opens
 * a lightbox and only then creates the player iframe, in the platform's privacy mode.
 * Until that click the page contacts neither YouTube nor Vimeo (thumbnails are stored on
 * this site). Closing the lightbox removes the iframe, which also stops playback.
 */
export function registerVideoGallery(Alpine) {
    Alpine.data('videoGallery', (videos = []) => {
        // The element that had focus before the lightbox opened; focus returns there on close.
        let previouslyFocusedElement = null;

        return {
            // { title, descriptionHtml, embedUrl } of the playing video, or null.
            activeVideo: null,

            openVideo(videoIndex) {
                previouslyFocusedElement = document.activeElement;
                this.activeVideo = videos[videoIndex] ?? null;
                document.documentElement.style.overflow = 'hidden';
                this.$nextTick(() => this.$refs.closeButton?.focus());
            },

            closeVideo() {
                if (this.activeVideo === null) {
                    return;
                }

                this.activeVideo = null;
                document.documentElement.style.overflow = '';
                previouslyFocusedElement?.focus();
            },
        };
    });
}
