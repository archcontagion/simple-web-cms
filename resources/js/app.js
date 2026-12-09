import { registerArtworkGallery } from './artwork-gallery';
import { registerNavigationEditor } from './navigation-editor';
import { registerRichTextEditor } from './rich-text-editor';
import { registerSlugFromTitle } from './slug-from-title';

document.addEventListener('alpine:init', () => {
    registerArtworkGallery(window.Alpine);
    registerNavigationEditor(window.Alpine);
    registerRichTextEditor(window.Alpine);
    registerSlugFromTitle(window.Alpine);
});
