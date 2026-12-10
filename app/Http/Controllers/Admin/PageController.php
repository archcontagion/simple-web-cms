<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePageRequest;
use App\Http\Requests\UpdatePageRequest;
use App\Models\Artwork;
use App\Models\Page;
use App\Models\Video;
use App\Support\HtmlSanitizer;
use App\Support\SearchAndSharingInput;
use App\Support\TranslatedInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(): View
    {
        $pageRows = Page::treeRows();

        $pagesForDeletion = Page::query()
            ->with(['children' => fn ($query) => $query->orderBy('title')])
            ->withCount('children')
            ->get()
            ->keyBy('id')
            ->map(fn (Page $page) => [
                'id' => $page->id,
                'title' => $page->title,
                'children_count' => $page->children_count,
                'children' => $page->children->map(fn (Page $child) => [
                    'id' => $child->id,
                    'title' => $child->title,
                ])->values()->all(),
            ]);

        return view('pages.cms.index', [
            'pageRows' => $pageRows,
            'pagesForDeletion' => $pagesForDeletion,
        ]);
    }

    public function create(Request $request): View
    {
        $parentId = null;
        $requestedParentId = $request->integer('parent');

        if ($requestedParentId > 0 && Page::query()->whereKey($requestedParentId)->exists()) {
            $parentId = $requestedParentId;
        }

        return view('pages.cms.create', [
            'parentOptions' => Page::parentOptions(),
            'parentId' => $parentId,
        ]);
    }

    /**
     * New pages start as drafts; "Save & publish" puts them online right away.
     */
    public function store(StorePageRequest $request): RedirectResponse
    {
        $page = new Page(['status' => PageStatus::Draft]);
        $page->saveEdits($this->editedValues($request->validated()));
        $page->is_root = $request->boolean('is_root');

        if ($request->boolean('publish')) {
            $page->publishPendingChanges();
        }

        $this->saveWithRootConstraints($page);

        return redirect()
            ->route('pages.index')
            ->with('status', $page->isPublished() ? __('Page created and published.') : __('Page created as draft.'));
    }

    /**
     * The form shows the unpublished changes if there are any; links to the public
     * page use the live version.
     */
    public function edit(Page $page): View
    {
        return view('pages.cms.edit', [
            'page' => $page->withPendingChangesApplied(),
            'livePage' => $page,
            'parentOptions' => Page::parentOptions($page->id),
        ]);
    }

    /**
     * Saving a published page keeps the edits as pending changes; visitors see them only
     * after publishing. The start page setting applies immediately.
     */
    public function update(UpdatePageRequest $request, Page $page): RedirectResponse
    {
        $page->saveEdits($this->editedValues($request->validated()));
        $page->is_root = $request->boolean('is_root');

        if ($request->boolean('publish')) {
            $page->publishPendingChanges();
        }

        $this->saveWithRootConstraints($page);

        return redirect()
            ->route('pages.index')
            ->with('status', $this->savedMessage($page, $request->boolean('publish')));
    }

    public function publish(Page $page): RedirectResponse
    {
        if ($page->pendingSlugIsTaken()) {
            return back()->withErrors(['publication' => __('Another page uses the slug “:slug” by now. Change the slug, then publish.', ['slug' => $page->pending_changes['slug'] ?? ''])]);
        }

        $page->publishPendingChanges();
        $this->saveWithRootConstraints($page);

        return back()->with('status', __('“:title” is published.', ['title' => $page->title]));
    }

    /**
     * Take the page offline; it keeps its latest edits as a draft.
     */
    public function unpublish(Page $page): RedirectResponse
    {
        $page->unpublish();
        $this->saveWithRootConstraints($page);

        return back()->with('status', __('“:title” is offline now (draft).', ['title' => $page->title]));
    }

    public function discardChanges(Page $page): RedirectResponse
    {
        $page->discardPendingChanges();
        $page->save();

        return back()->with('status', __('Unpublished changes of “:title” were discarded.', ['title' => $page->title]));
    }

    /**
     * Serve this page at "/" (the site root), replacing the current start page.
     */
    public function makeStartPage(Page $page): RedirectResponse
    {
        if (! $page->isPublished() || $page->parent_id !== null) {
            return redirect()
                ->route('pages.index')
                ->withErrors(['start_page' => __('Only published top-level pages can be the start page.')]);
        }

        $page->is_root = true;
        $page->makeExclusiveRoot();
        $page->save();

        return redirect()
            ->route('pages.index')
            ->with('status', __('“:title” is now the start page.', ['title' => $page->title]));
    }

    public function destroy(Page $page): RedirectResponse
    {
        // The database cascade would remove artwork rows and subpages without telling
        // medialibrary, leaving their image files behind. Removing them through the models
        // deletes the files too; the page itself does this on delete().
        $descendantPageIds = $page->descendantIds();

        Artwork::query()
            ->whereIn('page_id', [$page->id, ...$descendantPageIds])
            ->get()
            ->each(fn (Artwork $artwork) => $artwork->delete());

        Video::query()
            ->whereIn('page_id', [$page->id, ...$descendantPageIds])
            ->get()
            ->each(fn (Video $video) => $video->delete());

        Page::query()
            ->whereIn('id', $descendantPageIds)
            ->get()
            ->each(fn (Page $descendantPage) => $descendantPage->clearMediaCollection(Page::CONTENT_IMAGES_COLLECTION));

        $page->delete();

        return redirect()
            ->route('pages.index')
            ->with('status', __('Page deleted.'));
    }

    /**
     * The form values that go through the publishing workflow (see Page::publishableAttributes()).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function editedValues(array $validated): array
    {
        return [
            'title' => TranslatedInput::clean($validated['title']),
            'slug' => $validated['slug'],
            'type' => PageType::from($validated['type'])->value,
            'body' => TranslatedInput::clean(
                $validated['body'] ?? [],
                fn (string $bodyHtml) => HtmlSanitizer::sanitize($bodyHtml),
            ),
            'parent_id' => filled($validated['parent_id'] ?? null) ? (int) $validated['parent_id'] : null,
            ...SearchAndSharingInput::values($validated),
        ];
    }

    /**
     * Drafts cannot be the start page, the start page has no parent, and there is only one.
     */
    private function saveWithRootConstraints(Page $page): void
    {
        $page->syncRootAndParentConstraints();
        $page->makeExclusiveRoot();
        $page->save();
    }

    private function savedMessage(Page $page, bool $wasPublished): string
    {
        return match (true) {
            $wasPublished => __('Page saved and published.'),
            $page->hasPendingChanges() => __('Changes saved. They go live when you publish them.'),
            default => __('Page saved.'),
        };
    }
}
