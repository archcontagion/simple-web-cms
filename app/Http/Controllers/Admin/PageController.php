<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePageRequest;
use App\Http\Requests\UpdatePageRequest;
use App\Models\Page;
use App\Support\HtmlSanitizer;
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
        $page = new Page($this->pageAttributes($request->validated()));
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
        $page->fill($this->pageAttributes($request->validated()));
        $page->syncPublicationTimestamp();
        $page->syncRootAndParentConstraints();
        $page->makeExclusiveRoot();
        $page->save();

        return redirect()
            ->route('pages.index')
            ->with('status', __('Page updated.'));
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()
            ->route('pages.index')
            ->with('status', __('Page deleted.'));
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function pageAttributes(array $validated): array
    {
        $validated['body'] = HtmlSanitizer::sanitize($validated['body']);
        $validated['status'] = PageStatus::from($validated['status']);
        $validated['is_root'] = (bool) ($validated['is_root'] ?? false);
        $validated['parent_id'] = filled($validated['parent_id'] ?? null)
            ? (int) $validated['parent_id']
            : null;

        return $validated;
    }
}
