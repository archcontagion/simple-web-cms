<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePageRequest;
use App\Http\Requests\UpdatePageRequest;
use App\Models\Artwork;
use App\Models\Page;
use App\Support\HtmlSanitizer;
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

    public function store(StorePageRequest $request): RedirectResponse
    {
        $page = new Page;
        $this->fillPage($page, $request->validated());
        $page->syncPublicationTimestamp();
        $page->syncRootAndParentConstraints();
        $page->makeExclusiveRoot();
        $page->save();

        return redirect()
            ->route('pages.index')
            ->with('status', __('Page created.'));
    }

    public function edit(Page $page): View
    {
        return view('pages.cms.edit', [
            'page' => $page,
            'parentOptions' => Page::parentOptions($page->id),
        ]);
    }

    public function update(UpdatePageRequest $request, Page $page): RedirectResponse
    {
        $this->fillPage($page, $request->validated());
        $page->syncPublicationTimestamp();
        $page->syncRootAndParentConstraints();
        $page->makeExclusiveRoot();
        $page->save();

        return redirect()
            ->route('pages.index')
            ->with('status', __('Page updated.'));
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
     * @param  array<string, mixed>  $validated
     */
    protected function fillPage(Page $page, array $validated): void
    {
        $page->fill([
            'slug' => $validated['slug'],
            'type' => PageType::from($validated['type']),
            'status' => PageStatus::from($validated['status']),
            'is_root' => (bool) ($validated['is_root'] ?? false),
            'parent_id' => filled($validated['parent_id'] ?? null) ? (int) $validated['parent_id'] : null,
        ]);

        // replaceTranslations also removes a language whose field was emptied.
        $page->replaceTranslations('title', TranslatedInput::clean($validated['title']));
        $page->replaceTranslations('body', TranslatedInput::clean(
            $validated['body'] ?? [],
            fn (string $bodyHtml) => HtmlSanitizer::sanitize($bodyHtml),
        ));
    }
}
