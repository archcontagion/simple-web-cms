<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SavePostRequest;
use App\Models\Page;
use App\Models\Post;
use App\Support\HtmlSanitizer;
use App\Support\SearchAndSharingInput;
use App\Support\TranslatedInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Admin CRUD for the posts of one blog page (routes: admin/pages/{page}/posts).
 */
class PostController extends Controller
{
    public function index(Page $page): View
    {
        $this->ensureBlogPage($page);

        return view('pages.posts.index', [
            'page' => $page,
            'posts' => $page->posts()
                ->orderByRaw('published_at is null desc')
                ->newestFirst()
                ->get(),
        ]);
    }

    public function create(Page $page): View
    {
        $this->ensureBlogPage($page);

        return view('pages.posts.create', ['page' => $page]);
    }

    public function store(SavePostRequest $request, Page $page): RedirectResponse
    {
        $this->ensureBlogPage($page);

        $post = new Post(['status' => PageStatus::Draft]);
        $post->page()->associate($page);
        $post->saveEdits($this->editedValues($request->validated()));

        if ($request->boolean('publish')) {
            $post->publishPendingChanges();
        }

        $post->save();

        return redirect()
            ->route('pages.posts.index', $page)
            ->with('status', $post->isPublished() ? __('Post created and published.') : __('Post created as draft.'));
    }

    public function edit(Page $page, Post $post): View
    {
        $this->ensureBlogPage($page);

        return view('pages.posts.edit', [
            'page' => $page,
            'post' => $post->withPendingChangesApplied(),
            'livePost' => $post,
        ]);
    }

    public function update(SavePostRequest $request, Page $page, Post $post): RedirectResponse
    {
        $this->ensureBlogPage($page);

        $post->saveEdits($this->editedValues($request->validated()));

        if ($request->boolean('publish')) {
            $post->publishPendingChanges();
        }

        $post->save();

        return redirect()
            ->route('pages.posts.index', $page)
            ->with('status', match (true) {
                $request->boolean('publish') => __('Post saved and published.'),
                $post->hasPendingChanges() => __('Changes saved. They go live when you publish them.'),
                default => __('Post saved.'),
            });
    }

    public function publish(Page $page, Post $post): RedirectResponse
    {
        $this->ensureBlogPage($page);

        if ($post->pendingSlugIsTaken()) {
            return back()->withErrors(['publication' => __('Another post uses the slug “:slug” by now. Change the slug, then publish.', ['slug' => $post->pending_changes['slug'] ?? ''])]);
        }

        $post->publishPendingChanges();
        $post->save();

        return back()->with('status', __('“:title” is published.', ['title' => $post->title]));
    }

    public function unpublish(Page $page, Post $post): RedirectResponse
    {
        $this->ensureBlogPage($page);

        $post->unpublish();
        $post->save();

        return back()->with('status', __('“:title” is offline now (draft).', ['title' => $post->title]));
    }

    public function discardChanges(Page $page, Post $post): RedirectResponse
    {
        $this->ensureBlogPage($page);

        $post->discardPendingChanges();
        $post->save();

        return back()->with('status', __('Unpublished changes of “:title” were discarded.', ['title' => $post->title]));
    }

    public function destroy(Page $page, Post $post): RedirectResponse
    {
        $this->ensureBlogPage($page);

        $post->delete();

        return redirect()
            ->route('pages.posts.index', $page)
            ->with('status', __('Post deleted.'));
    }

    private function ensureBlogPage(Page $page): void
    {
        abort_unless($page->type === PageType::Blog, 404);
    }

    /**
     * The form values that go through the publishing workflow (see Post::publishableAttributes()).
     * An entered publication date is kept (e.g. the date a poem was written); when left
     * empty, publishing stamps the current time.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function editedValues(array $validated): array
    {
        return [
            'title' => TranslatedInput::clean($validated['title']),
            'slug' => $validated['slug'],
            'body' => TranslatedInput::clean(
                $validated['body'],
                fn (string $bodyHtml) => HtmlSanitizer::sanitize($bodyHtml),
            ),
            'published_at' => $validated['published_at'] ?? null,
            ...SearchAndSharingInput::values($validated),
        ];
    }
}
