import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('tiptapEditor', (initialContent = '') => ({
        editor: null,
        content: initialContent || '',

        init() {
            this.editor = new Editor({
                element: this.$refs.editor,
                extensions: [StarterKit],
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
