import { Editor } from '@tiptap/core';
import Image from '@tiptap/extension-image';
import StarterKit from '@tiptap/starter-kit';
import { registerArtworkGallery } from './artwork-gallery';
import { registerNavigationEditor } from './navigation-editor';
import { registerSlugFromTitle } from './slug-from-title';

/**
 * Images in page content come with responsive attributes (srcset, sizes, …) generated on
 * the server. The editor must keep them, otherwise saving a page would strip them.
 */
const ResponsiveImage = Image.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            srcset: { default: null },
            sizes: { default: null },
            loading: { default: 'lazy' },
            width: { default: null },
            height: { default: null },
            class: { default: null },
        };
    },
});

document.addEventListener('alpine:init', () => {
    registerArtworkGallery(window.Alpine);
    registerNavigationEditor(window.Alpine);
    registerSlugFromTitle(window.Alpine);

    window.Alpine.data('tiptapEditor', (initialContent = '') => ({
        editor: null,
        content: initialContent || '',

        init() {
            this.editor = new Editor({
                element: this.$refs.editor,
                extensions: [StarterKit, ResponsiveImage],
                content: initialContent || '<p></p>',
                editorProps: {
                    attributes: {
                        class: 'min-h-48 px-3 py-2 focus:outline-none prose prose-zinc dark:prose-invert max-w-none',
                    },
                },
                onUpdate: ({ editor }) => {
                    this.content = editor.getHTML();
                },
            });
        },

        destroy() {
            this.editor?.destroy();
            this.editor = null;
        },

        command(name, attributes = null) {
            if (!this.editor) {
                return;
            }

            const chain = this.editor.chain().focus();

            if (attributes === null) {
                chain[name]().run();

                return;
            }

            chain[name](attributes).run();
        },

        isActive(name, attributes = {}) {
            return this.editor?.isActive(name, attributes) ?? false;
        },
    }));
});
