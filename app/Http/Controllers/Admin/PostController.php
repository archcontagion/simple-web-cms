<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\SavePostRequest;
use App\Models\Page;
use App\Models\Post;
use App\Support\HtmlSanitizer;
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

        $post = new Post;
        $post->page()->associate($page);
        $this->fillPost($post, $request->validated());
        $post->syncPublicationTimestamp();
        $post->save();

        return redirect()
            ->route('pages.posts.index', $page)
            ->with('status', __('Post created.'));
    }

    public function edit(Page $page, Post $post): View
    {
        $this->ensureBlogPage($page);

        return view('pages.posts.edit', [
            'page' => $page,
            'post' => $post,
        ]);
    }

    public function update(SavePostRequest $request, Page $page, Post $post): RedirectResponse
    {
        $this->ensureBlogPage($page);

        $this->fillPost($post, $request->validated());
        $post->syncPublicationTimestamp();
        $post->save();

        return redirect()
            ->route('pages.posts.index', $page)
            ->with('status', __('Post updated.'));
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
     * An entered publication date is kept (e.g. the date a poem was written);
     * when left empty, publishing stamps the current time.
     *
     * @param  array<string, mixed>  $validated
     */
    private function fillPost(Post $post, array $validated): void
    {
        $post->fill([
            'slug' => $validated['slug'],
            'status' => PageStatus::from($validated['status']),
            'published_at' => $validated['published_at'] ?? null,
        ]);

        $post->replaceTranslations('title', TranslatedInput::clean($validated['title']));
        $post->replaceTranslations('body', TranslatedInput::clean(
            $validated['body'],
            fn (string $bodyHtml) => HtmlSanitizer::sanitize($bodyHtml),
        ));
    }
}
