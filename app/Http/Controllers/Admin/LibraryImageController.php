<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLibraryImageRequest;
use App\Models\LibraryImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

/**
 * The shared media library: an admin overview, plus JSON endpoints the rich-text editor
 * uses to list and upload images.
 */
class LibraryImageController extends Controller
{
    /**
     * Images offered in the editor's picker; newest first.
     */
    private const PICKER_IMAGE_LIMIT = 500;

    public function index(): View
    {
        return view('pages.library-images.index', [
            'libraryImages' => LibraryImage::query()->with('media')->latest()->get(),
            'usagesByImageId' => LibraryImage::findUsages(),
        ]);
    }

    public function picker(): JsonResponse
    {
        $libraryImages = LibraryImage::query()
            ->with('media')
            ->latest()
            ->limit(self::PICKER_IMAGE_LIMIT)
            ->get();

        return response()->json([
            'images' => $libraryImages->map(fn (LibraryImage $libraryImage): array => $libraryImage->editorAttributes())->values(),
        ]);
    }

    /**
     * Upload from the library page (redirect) or from the editor (JSON with the
     * attributes to insert).
     */
    public function store(StoreLibraryImageRequest $request): JsonResponse|RedirectResponse
    {
        /** @var UploadedFile $uploadedImage */
        $uploadedImage = $request->file('image');

        $libraryImage = LibraryImage::query()->create([
            'name' => $request->string('name')->trim()->value() ?: pathinfo($uploadedImage->getClientOriginalName(), PATHINFO_FILENAME),
        ]);

        // Original dimensions give the inserted <img> its width/height, so pages do not jump while loading.
        $imageDimensions = getimagesize($uploadedImage->getRealPath()) ?: [0, 0];

        $libraryImage->addMedia($uploadedImage)
            ->withCustomProperties(['width' => $imageDimensions[0], 'height' => $imageDimensions[1]])
            ->toMediaCollection(LibraryImage::IMAGE_COLLECTION);

        if ($request->expectsJson()) {
            return response()->json(['image' => $libraryImage->refresh()->editorAttributes()], 201);
        }

        return redirect()
            ->route('library-images.index')
            ->with('status', __('Image uploaded.'));
    }

    /**
     * Images still inserted somewhere are kept: deleting them would leave broken images.
     */
    public function destroy(LibraryImage $libraryImage): RedirectResponse
    {
        $usages = $libraryImage->usages();

        if ($usages !== []) {
            return redirect()
                ->route('library-images.index')
                ->withErrors(['library_image' => __('“:name” is still used in: :places. Remove it there first.', [
                    'name' => $libraryImage->name,
                    'places' => implode(', ', array_column($usages, 'title')),
                ])]);
        }

        // Deleting the model also removes the file and all generated versions.
        $libraryImage->delete();

        return redirect()
            ->route('library-images.index')
            ->with('status', __('Image deleted.'));
    }
}
