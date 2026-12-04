<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveArtworkRequest;
use App\Models\Artwork;
use App\Models\ArtworkMedium;
use App\Models\Category;
use App\Models\Page;
use App\Support\HtmlSanitizer;
use App\Support\TranslatedInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

/**
 * Admin CRUD for the artworks of one gallery page (routes: admin/pages/{page}/artworks).
 */
class ArtworkController extends Controller
{
    public function index(Page $page): View
    {
        $this->ensureGalleryPage($page);

        $artworks = $page->artworks()
            ->with(['category', 'artworkMedium', 'media'])
            ->orderByDesc('created_on')
            ->orderByDesc('id')
            ->get();

        return view('pages.artworks.index', [
            'page' => $page,
            'artworks' => $artworks,
        ]);
    }

    public function create(Page $page): View
    {
        $this->ensureGalleryPage($page);

        return view('pages.artworks.create', [
            'page' => $page,
            ...$this->filterOptionLists(),
        ]);
    }

    public function store(SaveArtworkRequest $request, Page $page): RedirectResponse
    {
        $this->ensureGalleryPage($page);

        $artwork = new Artwork;
        $artwork->page()->associate($page);
        $this->fillArtwork($artwork, $request->validated());
        $artwork->syncPublicationTimestamp();
        $artwork->save();

        $this->attachUploadedImage($artwork, $request->file('image'));

        return redirect()
            ->route('pages.artworks.index', $page)
            ->with('status', __('Artwork created.'));
    }

    public function edit(Page $page, Artwork $artwork): View
    {
        $this->ensureGalleryPage($page);

        return view('pages.artworks.edit', [
            'page' => $page,
            'artwork' => $artwork,
            ...$this->filterOptionLists(),
        ]);
    }

    public function update(SaveArtworkRequest $request, Page $page, Artwork $artwork): RedirectResponse
    {
        $this->ensureGalleryPage($page);

        $this->fillArtwork($artwork, $request->validated());
        $artwork->syncPublicationTimestamp();
        $artwork->save();

        $this->attachUploadedImage($artwork, $request->file('image'));

        return redirect()
            ->route('pages.artworks.index', $page)
            ->with('status', __('Artwork updated.'));
    }

    public function destroy(Page $page, Artwork $artwork): RedirectResponse
    {
        $this->ensureGalleryPage($page);

        // Deleting the model also removes the original image and all generated versions.
        $artwork->delete();

        return redirect()
            ->route('pages.artworks.index', $page)
            ->with('status', __('Artwork deleted.'));
    }

    private function ensureGalleryPage(Page $page): void
    {
        abort_unless($page->type === PageType::Gallery, 404);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function fillArtwork(Artwork $artwork, array $validated): void
    {
        $artwork->fill([
            'slug' => $validated['slug'],
            'category_id' => $validated['category_id'] ?? null,
            'artwork_medium_id' => $validated['artwork_medium_id'] ?? null,
            'created_on' => $validated['created_on'] ?? null,
            'status' => PageStatus::from($validated['status']),
        ]);

        $artwork->replaceTranslations('title', TranslatedInput::clean($validated['title']));
        $artwork->replaceTranslations('description', TranslatedInput::clean(
            $validated['description'] ?? [],
            fn (string $descriptionHtml) => HtmlSanitizer::sanitize($descriptionHtml),
        ));
    }

    /**
     * Store the upload in the artwork's single-file collection (replacing any previous
     * image). Thumbnail and large versions plus their responsive variants are generated
     * by medialibrary, on the queue outside of tests.
     */
    private function attachUploadedImage(Artwork $artwork, ?UploadedFile $uploadedImage): void
    {
        if ($uploadedImage === null) {
            return;
        }

        // Original dimensions let the public grid reserve the right space before images load.
        $imageDimensions = getimagesize($uploadedImage->getRealPath()) ?: [0, 0];

        $artwork->addMedia($uploadedImage)
            ->withCustomProperties([
                'width' => $imageDimensions[0],
                'height' => $imageDimensions[1],
            ])
            ->toMediaCollection(Artwork::IMAGE_COLLECTION);
    }

    /**
     * @return array{categoryOptions: array<int, string>, mediumOptions: array<int, string>}
     */
    private function filterOptionLists(): array
    {
        return [
            'categoryOptions' => Category::query()->ordered()->get()
                ->mapWithKeys(fn (Category $category) => [$category->id => $category->name])
                ->all(),
            'mediumOptions' => ArtworkMedium::query()->ordered()->get()
                ->mapWithKeys(fn (ArtworkMedium $artworkMedium) => [$artworkMedium->id => $artworkMedium->name])
                ->all(),
        ];
    }
}
