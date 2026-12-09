import { registerArtworkGallery } from './artwork-gallery';
import { registerEditorLanguageStore } from './editor-language';
import { registerNavigationEditor } from './navigation-editor';
import { registerRichTextEditor } from './rich-text-editor';
import { registerSlugFromTitle } from './slug-from-title';
import { registerUnsavedChangesGuard } from './unsaved-changes-guard';

registerUnsavedChangesGuard();

document.addEventListener('alpine:init', () => {
    registerArtworkGallery(window.Alpine);
    registerEditorLanguageStore(window.Alpine);
    registerNavigationEditor(window.Alpine);
    registerRichTextEditor(window.Alpine);
    registerSlugFromTitle(window.Alpine);
});
