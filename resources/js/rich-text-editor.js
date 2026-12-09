import { Editor } from '@tiptap/core';
import Image from '@tiptap/extension-image';
import { NodeSelection } from '@tiptap/pm/state';
import StarterKit from '@tiptap/starter-kit';

/**
 * Layout options for images in rich text. Each becomes a CSS class on the <img>
 * (image-align-*, image-size-*; styles in resources/css/app.css).
 */
const IMAGE_ALIGNMENTS = ['center', 'left', 'right'];
const IMAGE_SIZES = ['small', 'medium', 'large', 'full'];

/**
 * The "sizes" attribute per image size, so browsers download a fitting file from srcset.
 * Widths follow the CSS classes; the site container is at most 1600px wide, and below
 * 640px every image spans the full width.
 */
const SIZES_ATTRIBUTE_BY_IMAGE_SIZE = {
    small: '(min-width: 1600px) 520px, (min-width: 640px) 33vw, 100vw',
    medium: '(min-width: 1600px) 780px, (min-width: 640px) 50vw, 100vw',
    large: '(min-width: 1600px) 1170px, (min-width: 640px) 75vw, 100vw',
    full: '(min-width: 1600px) 1550px, 100vw',
};

const DEFAULT_IMAGE_LAYOUT = { alignment: 'center', size: 'large' };

/**
 * Images keep the responsive attributes generated on the server (srcset, sizes, …) and
 * the media library marker, otherwise saving would strip them.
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
            libraryImageId: {
                default: null,
                parseHTML: (element) => element.getAttribute('data-library-image'),
                renderHTML: (attributes) => (attributes.libraryImageId ? { 'data-library-image': attributes.libraryImageId } : {}),
            },
        };
    },
});

/**
 * Reads alignment and size from an image's classes. Images without layout classes
 * (e.g. imported ones) report null, so no option shows as active.
 */
function imageLayoutFromClasses(classAttribute) {
    const classNames = (classAttribute ?? '').split(/\s+/);
    const alignment = IMAGE_ALIGNMENTS.find((candidate) => classNames.includes(`image-align-${candidate}`))
        ?? (classNames.includes('image-float-right') ? 'right' : null);
    const size = IMAGE_SIZES.find((candidate) => classNames.includes(`image-size-${candidate}`)) ?? null;

    return { alignment, size };
}

/**
 * The class and sizes attributes for a layout. A full-width image cannot float.
 */
function imageLayoutAttributes({ alignment, size }) {
    const effectiveAlignment = size === 'full' ? 'center' : alignment;

    return {
        class: `image-align-${effectiveAlignment} image-size-${size}`,
        sizes: SIZES_ATTRIBUTE_BY_IMAGE_SIZE[size],
    };
}

/**
 * Alpine component for the TipTap rich-text editor (resources/views/components/tiptap-editor.blade.php).
 *
 * Images come from the shared media library: the picker lists library images and
 * uploads new ones; clicking an image in the text shows its settings (alt text,
 * alignment, size, replace, remove).
 */
export function registerRichTextEditor(Alpine) {
    Alpine.data('tiptapEditor', (initialContent = '', libraryUrls = {}) => {
        // The TipTap instance stays outside Alpine's reactive state, so Alpine does not wrap it in a proxy.
        let editor = null;

        return {
            content: initialContent || '',
            imageAlignments: IMAGE_ALIGNMENTS,
            imageSizes: IMAGE_SIZES,

            // Settings of the image currently selected in the text, or null.
            selectedImage: null,

            // Image picker state.
            isPickerOpen: false,
            pickerPurpose: 'insert',
            libraryImages: null,
            pickerSearch: '',
            isUploading: false,
            pickerError: '',

            // Re-render the toolbar's active states after every editor change.
            editorStateVersion: 0,

            init() {
                editor = new Editor({
                    element: this.$refs.editor,
                    extensions: [StarterKit, ResponsiveImage],
                    content: initialContent || '<p></p>',
                    editorProps: {
                        attributes: {
                            class: 'min-h-48 px-3 py-2 focus:outline-none prose prose-zinc dark:prose-invert max-w-none',
                        },
                    },
                    onUpdate: () => {
                        this.content = editor.getHTML();
                    },
                    onTransaction: () => {
                        this.editorStateVersion++;
                        this.readSelectedImage();
                    },
                });
            },

            destroy() {
                editor?.destroy();
                editor = null;
            },

            command(name, attributes = null) {
                if (!editor) {
                    return;
                }

                const chain = editor.chain().focus();

                if (attributes === null) {
                    chain[name]().run();

                    return;
                }

                chain[name](attributes).run();
            },

            isActive(name, attributes = {}) {
                // Reading the version makes Alpine re-evaluate this after editor changes.
                this.editorStateVersion;

                return editor?.isActive(name, attributes) ?? false;
            },

            readSelectedImage() {
                if (!editor?.isActive('image')) {
                    this.selectedImage = null;

                    return;
                }

                const imageAttributes = editor.getAttributes('image');

                this.selectedImage = {
                    alt: imageAttributes.alt ?? '',
                    ...imageLayoutFromClasses(imageAttributes.class),
                    canMoveUp: this.selectedImageNeighbourIndex('up') !== null,
                    canMoveDown: this.selectedImageNeighbourIndex('down') !== null,
                };
            },

            /**
             * Index of the block above or below the selected image within its parent
             * (e.g. the document), or null when there is none.
             */
            selectedImageNeighbourIndex(direction) {
                const selection = editor?.state.selection;

                if (!(selection instanceof NodeSelection)) {
                    return null;
                }

                const resolvedPosition = editor.state.doc.resolve(selection.from);
                const neighbourIndex = resolvedPosition.index() + (direction === 'up' ? -1 : 1);

                return neighbourIndex >= 0 && neighbourIndex < resolvedPosition.parent.childCount ? neighbourIndex : null;
            },

            /**
             * Moves the selected image one block up or down, e.g. above a list, so a floating
             * image sits beside that list (floats only wrap the content that follows them).
             * The image stays selected, so the button can be pressed repeatedly.
             */
            moveSelectedImage(direction) {
                const neighbourIndex = this.selectedImageNeighbourIndex(direction);

                if (neighbourIndex === null) {
                    return;
                }

                const { state, view } = editor;
                const selection = state.selection;
                const neighbourNode = state.doc.resolve(selection.from).parent.child(neighbourIndex);

                // After the image is cut out, the block below starts where the image started;
                // so moving down means inserting behind that block, moving up in front of the block above.
                const insertPosition = direction === 'up'
                    ? selection.from - neighbourNode.nodeSize
                    : selection.from + neighbourNode.nodeSize;

                const transaction = state.tr.delete(selection.from, selection.to).insert(insertPosition, selection.node);
                transaction.setSelection(NodeSelection.create(transaction.doc, insertPosition));

                view.dispatch(transaction.scrollIntoView());
                view.focus();
            },

            updateSelectedImage(attributes) {
                editor?.chain().focus().updateAttributes('image', attributes).run();
            },

            setSelectedImageAlt(altText) {
                // No focus(): typing in the alt text field must keep the field focused.
                editor?.commands.updateAttributes('image', { alt: altText });
            },

            setSelectedImageLayout(changedLayout) {
                const layout = {
                    alignment: this.selectedImage?.alignment ?? DEFAULT_IMAGE_LAYOUT.alignment,
                    size: this.selectedImage?.size ?? DEFAULT_IMAGE_LAYOUT.size,
                    ...changedLayout,
                };

                this.updateSelectedImage(imageLayoutAttributes(layout));
            },

            removeSelectedImage() {
                editor?.chain().focus().deleteSelection().run();
            },

            async openImagePicker(purpose) {
                this.pickerPurpose = purpose;
                this.pickerError = '';
                this.pickerSearch = '';
                this.isPickerOpen = true;

                if (this.libraryImages === null) {
                    await this.loadLibraryImages();
                }
            },

            closeImagePicker() {
                this.isPickerOpen = false;
            },

            async loadLibraryImages() {
                try {
                    const response = await fetch(libraryUrls.picker, { headers: { Accept: 'application/json' } });

                    if (!response.ok) {
                        throw new Error(response.statusText);
                    }

                    this.libraryImages = (await response.json()).images;
                } catch {
                    this.libraryImages = [];
                    this.pickerError = this.$el.dataset.loadErrorMessage;
                }
            },

            get filteredLibraryImages() {
                const searchText = this.pickerSearch.trim().toLowerCase();

                return (this.libraryImages ?? []).filter((libraryImage) => searchText === '' || libraryImage.name.toLowerCase().includes(searchText));
            },

            async uploadImage(fileInput) {
                const imageFile = fileInput.files[0];

                if (!imageFile) {
                    return;
                }

                const formData = new FormData();
                formData.append('image', imageFile);

                this.isUploading = true;
                this.pickerError = '';

                try {
                    const response = await fetch(libraryUrls.upload, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        },
                    });
                    const responseData = await response.json();

                    if (!response.ok) {
                        // Laravel validation errors: { errors: { image: ["…"] } }
                        throw new Error(responseData.errors?.image?.[0] ?? responseData.message ?? response.statusText);
                    }

                    this.libraryImages = [responseData.image, ...(this.libraryImages ?? [])];
                    this.chooseLibraryImage(responseData.image);
                } catch (uploadError) {
                    this.pickerError = uploadError.message;
                } finally {
                    this.isUploading = false;
                    fileInput.value = '';
                }
            },

            /**
             * Inserts the image at the cursor, or swaps the selected image's file while
             * keeping its alt text and layout.
             */
            chooseLibraryImage(libraryImage) {
                const fileAttributes = {
                    src: libraryImage.src,
                    srcset: libraryImage.srcset || null,
                    width: libraryImage.width || null,
                    height: libraryImage.height || null,
                    libraryImageId: String(libraryImage.id),
                };

                if (this.pickerPurpose === 'replace' && this.selectedImage !== null) {
                    this.updateSelectedImage(fileAttributes);
                } else {
                    editor?.chain().focus().setImage({
                        ...fileAttributes,
                        alt: '',
                        loading: 'lazy',
                        ...imageLayoutAttributes(DEFAULT_IMAGE_LAYOUT),
                    }).run();
                }

                this.closeImagePicker();
            },
        };
    });
}
