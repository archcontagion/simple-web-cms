/**
 * Requests to the shared media library (App\Http\Controllers\Admin\LibraryImageController),
 * used by the image pickers of the rich-text editor and the share image field.
 */

/**
 * Loads the images offered in the picker, newest first.
 */
export async function fetchLibraryImages(pickerUrl) {
    const response = await fetch(pickerUrl, { headers: { Accept: 'application/json' } });

    if (!response.ok) {
        throw new Error(response.statusText);
    }

    return (await response.json()).images;
}

/**
 * Uploads a file to the library and returns the new image's attributes.
 * Throws an Error carrying the server's validation message if the upload is rejected.
 */
export async function uploadLibraryImage(uploadUrl, imageFile) {
    const formData = new FormData();
    formData.append('image', imageFile);

    const response = await fetch(uploadUrl, {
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

    return responseData.image;
}
