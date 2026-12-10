import { fetchLibraryImages, uploadLibraryImage } from './library-images';

/**
 * Alpine component for the share image field of the page and post forms
 * (resources/views/components/search-and-sharing-fields.blade.php).
 *
 * The chosen media library image is submitted as share_image_id; the picker dialog
 * (resources/views/components/library-image-picker-dialog.blade.php) lists library
 * images and uploads new ones.
 */
export function registerShareImagePicker(Alpine) {
    Alpine.data('shareImagePicker', (initialImage = null, libraryUrls = {}) => ({
        // { id, name, previewUrl } of the chosen image, or null.
        selectedImage: initialImage,

        // Picker dialog state (the names are shared with the rich-text editor's picker).
        isPickerOpen: false,
        libraryImages: null,
        pickerSearch: '',
        isUploading: false,
        pickerError: '',

        async openImagePicker() {
            this.pickerError = '';
            this.pickerSearch = '';
            this.isPickerOpen = true;

            if (this.libraryImages === null) {
                try {
                    this.libraryImages = await fetchLibraryImages(libraryUrls.picker);
                } catch {
                    this.libraryImages = [];
                    this.pickerError = this.$el.dataset.loadErrorMessage;
                }
            }
        },

        closeImagePicker() {
            this.isPickerOpen = false;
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

            this.isUploading = true;
            this.pickerError = '';

            try {
                const uploadedImage = await uploadLibraryImage(libraryUrls.upload, imageFile);
                this.libraryImages = [uploadedImage, ...(this.libraryImages ?? [])];
                this.chooseLibraryImage(uploadedImage);
            } catch (uploadError) {
                this.pickerError = uploadError.message;
            } finally {
                this.isUploading = false;
                fileInput.value = '';
            }
        },

        chooseLibraryImage(libraryImage) {
            this.selectedImage = { id: libraryImage.id, name: libraryImage.name, previewUrl: libraryImage.previewUrl };
            this.closeImagePicker();
        },

        removeImage() {
            this.selectedImage = null;
        },
    }));
}
