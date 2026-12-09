<?php

namespace App\Http\Controllers;

use App\Enums\PageType;
use App\Models\Artwork;
use App\Models\ArtworkMedium;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Support\GalleryFilter;
use App\Support\LocalizedUrl;
use App\Support\VideoGallerySections;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $rootPage = Page::publishedRoot();

        if ($rootPage !== null) {
            return $this->renderPage($rootPage);
        }

        return view('home');
    }

    public function show(string $slug): View|RedirectResponse
    {
        $page = $this->findPublishedPage($slug);

        if ($page->isRoot()) {
            return redirect()->to(LocalizedUrl::route('home'));
        }

        return $this->renderPage($page);
    }

    /**
     * An artwork (gallery pages) or post (blog pages) at /{pageSlug}/{entrySlug}.
     */
    public function showEntry(Request $request, string $pageSlug, string $entrySlug): View
    {
        $page = $this->findPublishedPage($pageSlug);

        return match ($page->type) {
            PageType::Gallery => $this->renderArtwork($page, $entrySlug, GalleryFilter::fromRequest($request)),
            PageType::Blog => $this->renderPost($page, $entrySlug),
            PageType::Standard, PageType::VideoGallery => abort(404),
        };
    }

    private function findPublishedPage(string $slug): Page
    {
        return Page::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();
    }

    /**
     * Also used by the admin preview (Admin\PreviewController) with unpublished changes applied.
     */
    public function renderPage(Page $page): View
    {
        $viewData = match ($page->type) {
            PageType::Standard => [],
            PageType::Gallery => $this->galleryOverviewData($page),
            PageType::Blog => $this->blogOverviewData($page),
            PageType::VideoGallery => ['sections' => VideoGallerySections::fromVideos($page, $page->videos()->published()->with('media')->get())],
        };

        return view($page->type->publicViewName(), ['page' => $page, ...$viewData]);
    }

    /**
     * One page of posts plus a table of contents of all posts. Each contents entry
     * jumps to the post's anchor on the list page that shows it: within the current
     * page just "#post-…", otherwise "?page=3#post-…".
     *
     * @return array{posts: LengthAwarePaginator<int, Post>, tableOfContents: list<array{title: string, url: string, anchor: string}>}
     */
    private function blogOverviewData(Page $page): array
    {
        $postsPerPage = (int) config('cms.posts_per_page', 10);
        $posts = $page->posts()->published()->newestFirst()->paginate($postsPerPage);

        $allPostSummaries = $page->posts()->published()->newestFirst()->get(['id', 'title', 'slug']);
        $tableOfContents = [];

        foreach ($allPostSummaries->values() as $position => $postSummary) {
            $listPageNumber = intdiv($position, $postsPerPage) + 1;
            $anchor = Post::anchorFor($postSummary->slug);

            if ($listPageNumber === $posts->currentPage()) {
                $listPageUrl = '';
            } elseif ($listPageNumber === 1) {
                $listPageUrl = $page->publicUrl();
            } else {
                $listPageUrl = $page->publicUrlWithQuery(['page' => $listPageNumber]);
            }

            $tableOfContents[] = [
                'title' => $postSummary->title,
                'url' => $listPageUrl.'#'.$anchor,
                'anchor' => $anchor,
            ];
        }

        return [
            'posts' => $posts,
            'tableOfContents' => $tableOfContents,
        ];
    }

    /**
     * All published artworks are sent at once; the browser filters them, so the
     * filter buttons only list categories, mediums and years that actually occur.
     *
     * @return array{artworks: EloquentCollection<int, Artwork>, categoryOptions: array<string, string>, mediumOptions: array<string, string>, yearOptions: array<int, int>}
     */
    private function galleryOverviewData(Page $page): array
    {
        $artworks = $this->publishedArtworksQuery($page)
            ->with(['category', 'artworkMedium', 'media', 'page'])
            ->get();

        /** @var Collection<int, Category> $usedCategories */
        $usedCategories = $artworks->pluck('category')->filter()->unique('id');
        $categoryOptions = $usedCategories
            ->sortBy(fn (Category $category): array => [$category->sort_order, $category->name])
            ->mapWithKeys(fn (Category $category): array => [$category->slug => $category->name])
            ->all();

        /** @var Collection<int, ArtworkMedium> $usedArtworkMediums */
        $usedArtworkMediums = $artworks->pluck('artworkMedium')->filter()->unique('id');
        $mediumOptions = $usedArtworkMediums
            ->sortBy(fn (ArtworkMedium $artworkMedium): array => [$artworkMedium->sort_order, $artworkMedium->name])
            ->mapWithKeys(fn (ArtworkMedium $artworkMedium): array => [$artworkMedium->slug => $artworkMedium->name])
            ->all();

        $yearOptions = $artworks->map(fn (Artwork $artwork): ?int => $artwork->year())
            ->filter()->unique()->sortDesc()->values()->all();

        return [
            'artworks' => $artworks,
            'categoryOptions' => $categoryOptions,
            'mediumOptions' => $mediumOptions,
            'yearOptions' => $yearOptions,
        ];
    }

    private function renderArtwork(Page $page, string $artworkSlug, GalleryFilter $galleryFilter): View
    {
        $artwork = $this->publishedArtworksQuery($page)
            ->with(['category', 'artworkMedium', 'media', 'page'])
            ->where('slug', $artworkSlug)
            ->firstOrFail();

        // Previous/next walk through the same selection the visitor filtered the overview by.
        // If the artwork is not part of that selection (e.g. an edited URL), ignore the filter.
        /** @var list<int> $orderedArtworkIds */
        $orderedArtworkIds = $galleryFilter->apply($this->publishedArtworksQuery($page))->pluck('id')->all();
        $positionInGallery = array_search($artwork->id, $orderedArtworkIds, true);

        if ($positionInGallery === false) {
            $galleryFilter = new GalleryFilter;
            /** @var list<int> $orderedArtworkIds */
            $orderedArtworkIds = $this->publishedArtworksQuery($page)->pluck('id')->all();
            $positionInGallery = array_search($artwork->id, $orderedArtworkIds, true);
        }

        abort_if($positionInGallery === false, 404);

        $neighbourIds = array_filter([
            'previous' => $orderedArtworkIds[$positionInGallery - 1] ?? null,
            'next' => $orderedArtworkIds[$positionInGallery + 1] ?? null,
        ]);
        $neighbourArtworks = Artwork::query()->with('page')->findMany($neighbourIds)->keyBy('id');

        return view('pages.gallery.artwork', [
            'page' => $page,
            'artwork' => $artwork,
            'filterQuery' => $galleryFilter->toQuery(),
            'previousArtwork' => isset($neighbourIds['previous']) ? $neighbourArtworks->get($neighbourIds['previous']) : null,
            'nextArtwork' => isset($neighbourIds['next']) ? $neighbourArtworks->get($neighbourIds['next']) : null,
        ]);
    }

    private function renderPost(Page $page, string $postSlug): View
    {
        $post = $page->posts()
            ->published()
            ->where('slug', $postSlug)
            ->firstOrFail();

        return view('pages.blog.post', [
            'page' => $page,
            'post' => $post,
            'olderPost' => $post->olderPost()?->setRelation('page', $page),
            'newerPost' => $post->newerPost()?->setRelation('page', $page),
        ]);
    }

    /**
     * Gallery order: newest artwork first, undated artworks last.
     *
     * @return Builder<Artwork>
     */
    private function publishedArtworksQuery(Page $page): Builder
    {
        return Artwork::query()
            ->where('page_id', $page->id)
            ->published()
            ->orderByRaw('created_on is null')
            ->orderByDesc('created_on')
            ->orderByDesc('id');
    }
}
