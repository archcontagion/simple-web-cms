<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PageController as PublicPageController;
use App\Models\Artwork;
use App\Models\Page;
use App\Models\Post;
use App\Models\Video;
use App\Support\TranslatedInput;
use App\Support\VideoGallerySections;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\View\View;

/**
 * Shows pages, posts and artworks the way the public site would after publishing:
 * with their unpublished changes applied. Only reachable when logged in; the public
 * layout shows a preview banner and tells search engines not to index the page.
 */
class PreviewController extends Controller
{
    public function page(Request $request, Page $page, PublicPageController $publicPageController): View
    {
        $this->preparePreview($request, route('pages.edit', $page));

        return $publicPageController->renderPage($page->withPendingChangesApplied());
    }

    public function post(Request $request, Page $page, Post $post): View
    {
        abort_unless($page->type === PageType::Blog, 404);
        $this->preparePreview($request, route('pages.posts.edit', [$page, $post]));

        $previewPage = $page->withPendingChangesApplied();

        return view('pages.blog.post', [
            'page' => $previewPage,
            'post' => $post->withPendingChangesApplied()->setRelation('page', $previewPage),
            'olderPost' => null,
            'newerPost' => null,
        ]);
    }

    public function artwork(Request $request, Page $page, Artwork $artwork): View
    {
        abort_unless($page->type === PageType::Gallery, 404);
        $this->preparePreview($request, route('pages.artworks.edit', [$page, $artwork]));

        $previewPage = $page->withPendingChangesApplied();
        $previewArtwork = $artwork->withPendingChangesApplied()->setRelation('page', $previewPage);
        // Category and medium may be changed in the pending version, so they are loaded for it.
        $previewArtwork->load(['category', 'artworkMedium']);

        return view('pages.gallery.artwork', [
            'page' => $previewPage,
            'artwork' => $previewArtwork,
            'filterQuery' => [],
            'previousArtwork' => null,
            'nextArtwork' => null,
        ]);
    }

    /**
     * The video gallery page with the previewed video (drafts included) at its position.
     */
    public function video(Request $request, Page $page, Video $video): View
    {
        abort_unless($page->type === PageType::VideoGallery, 404);
        $this->preparePreview($request, route('pages.videos.edit', [$page, $video]));

        $videos = $page->videos()
            ->with('media')
            ->get()
            ->filter(fn (Video $galleryVideo): bool => $galleryVideo->is($video) || $galleryVideo->isPublished())
            ->map(fn (Video $galleryVideo): Video => $galleryVideo->is($video) ? $galleryVideo->withPendingChangesApplied() : $galleryVideo)
            ->values();

        return view('pages.videos.show', [
            'page' => $page->withPendingChangesApplied(),
            'sections' => VideoGallerySections::fromVideos($page, $videos),
        ]);
    }

    /**
     * Language from ?locale=de (default: the primary language), and the data for the
     * preview banner in layouts/public.blade.php.
     */
    private function preparePreview(Request $request, string $editUrl): void
    {
        $requestedLocale = $request->query('locale');

        if (is_string($requestedLocale) && in_array($requestedLocale, TranslatedInput::supportedLocales(), true)) {
            App::setLocale($requestedLocale);
        }

        $localeUrls = [];

        foreach (TranslatedInput::supportedLocales() as $locale) {
            $localeUrls[$locale] = $request->fullUrlWithQuery(['locale' => $locale]);
        }

        view()->share('contentPreview', [
            'editUrl' => $editUrl,
            'localeUrls' => $localeUrls,
        ]);
    }
}
