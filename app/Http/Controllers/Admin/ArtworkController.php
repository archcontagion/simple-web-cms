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

        $artwork = new Artwork(['status' => PageStatus::Draft]);
        $artwork->page()->associate($page);
        $artwork->saveEdits($this->editedValues($request->validated()));

        if ($request->boolean('publish')) {
            $artwork->publishPendingChanges();
        }

        $artwork->save();

        // A new artwork has no live image yet, so its first image is used right away.
        $this->attachUploadedImage($artwork, $request->file('image'), Artwork::IMAGE_COLLECTION);

        return redirect()
            ->route('pages.artworks.index', $page)
            ->with('status', $artwork->isPublished() ? __('Artwork created and published.') : __('Artwork created as draft.'));
    }

    public function edit(Page $page, Artwork $artwork): View
    {
        $this->ensureGalleryPage($page);

        return view('pages.artworks.edit', [
            'page' => $page,
            'artwork' => $artwork->withPendingChangesApplied(),
            'liveArtwork' => $artwork,
            ...$this->filterOptionLists(),
        ]);
    }

    public function update(SaveArtworkRequest $request, Page $page, Artwork $artwork): RedirectResponse
    {
        $this->ensureGalleryPage($page);

        $artwork->saveEdits($this->editedValues($request->validated()));

        // A published artwork keeps showing its current image until the change is published.
        $this->attachUploadedImage(
            $artwork,
            $request->file('image'),
            $artwork->isPublished() ? Artwork::PENDING_IMAGE_COLLECTION : Artwork::IMAGE_COLLECTION,
        );

        if ($request->boolean('publish')) {
            $artwork->publishPendingChanges();
        }

        $artwork->save();

        return redirect()
            ->route('pages.artworks.index', $page)
            ->with('status', match (true) {
                $request->boolean('publish') => __('Artwork saved and published.'),
                $artwork->hasPendingChanges() => __('Changes saved. They go live when you publish them.'),
                default => __('Artwork saved.'),
            });
    }

    public function publish(Page $page, Artwork $artwork): RedirectResponse
    {
        $this->ensureGalleryPage($page);

        if ($artwork->pendingSlugIsTaken()) {
            return back()->withErrors(['publication' => __('Another artwork uses the slug “:slug” by now. Change the slug, then publish.', ['slug' => $artwork->pending_changes['slug'] ?? ''])]);
        }

        $artwork->publishPendingChanges();
        $artwork->save();

        return back()->with('status', __('“:title” is published.', ['title' => $artwork->title]));
    }

    public function unpublish(Page $page, Artwork $artwork): RedirectResponse
    {
        $this->ensureGalleryPage($page);

        $artwork->unpublish();
        $artwork->save();

        return back()->with('status', __('“:title” is offline now (draft).', ['title' => $artwork->title]));
    }

    /**
     * Drops pending field changes and a waiting new image.
     */
    public function discardChanges(Page $page, Artwork $artwork): RedirectResponse
    {
        $this->ensureGalleryPage($page);

        $artwork->discardPendingChanges();
        $artwork->save();

        return back()->with('status', __('Unpublished changes of “:title” were discarded.', ['title' => $artwork->title]));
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
     * The form values that go through the publishing workflow (see Artwork::publishableAttributes()).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function editedValues(array $validated): array
    {
        return [
            'title' => TranslatedInput::clean($validated['title']),
            'slug' => $validated['slug'],
            'description' => TranslatedInput::clean(
                $validated['description'] ?? [],
                fn (string $descriptionHtml) => HtmlSanitizer::sanitize($descriptionHtml),
            ),
            'category_id' => filled($validated['category_id'] ?? null) ? (int) $validated['category_id'] : null,
            'artwork_medium_id' => filled($validated['artwork_medium_id'] ?? null) ? (int) $validated['artwork_medium_id'] : null,
            'created_on' => $validated['created_on'] ?? null,
        ];
    }

    /**
     * Store the upload in the given single-file collection (replacing any previous image
     * there): the live image, or the waiting image of a published artwork. Thumbnail and
     * large versions plus their responsive variants are generated by medialibrary.
     */
    private function attachUploadedImage(Artwork $artwork, ?UploadedFile $uploadedImage, string $collectionName): void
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
            ->toMediaCollection($collectionName);

        $artwork->load('media');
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
