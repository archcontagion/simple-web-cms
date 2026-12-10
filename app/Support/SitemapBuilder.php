<?php

namespace App\Support;

use App\Enums\PageType;
use App\Models\Artwork;
use App\Models\Page;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Collects every publicly visible URL for sitemap.xml: published pages, and the
 * published artworks and posts of published gallery and blog pages. Pages and posts
 * hidden from search engines (noindex) are left out; the entries of a hidden page
 * are not, since the setting applies to that page only. Each entry holds the URL in
 * every language so the sitemap can list them as alternates.
 */
final class SitemapBuilder
{
    /**
     * @return list<array{urlsByLocale: array<string, string>, lastModified: CarbonImmutable|null, imageUrls: list<string>}>
     */
    public function entries(): array
    {
        $entriesByPrimaryUrl = [];

        // The home page always exists: the site root page, or the default welcome page.
        $rootPage = Page::publishedRoot();

        if ($rootPage === null || ! $rootPage->noindex) {
            $homeEntry = $this->entry(fn (string $locale): string => LocalizedUrl::route('home', [], $locale), $rootPage?->content_changed_at);
            $entriesByPrimaryUrl[$homeEntry['urlsByLocale'][TranslatedInput::primaryLocale()]] = $homeEntry;
        }

        $publishedPages = Page::query()->published()->where('noindex', false)->orderBy('id')->get();

        foreach ($publishedPages as $page) {
            $pageEntry = $this->entry(fn (string $locale): string => $page->publicUrl($locale), $page->content_changed_at);

            // The root page shares its URL with the home entry; keep only one of them.
            $entriesByPrimaryUrl[$pageEntry['urlsByLocale'][TranslatedInput::primaryLocale()]] ??= $pageEntry;
        }

        $publishedArtworks = Artwork::query()
            ->published()
            ->whereHas('page', fn (Builder $pageQuery) => $pageQuery->published()->where('type', PageType::Gallery))
            ->with(['page', 'media'])
            ->orderBy('id')
            ->get();

        foreach ($publishedArtworks as $artwork) {
            $imageUrl = $artwork->imageUrl(Artwork::LARGE_CONVERSION);

            $artworkEntry = $this->entry(
                fn (string $locale): string => $artwork->publicUrl([], $locale),
                $artwork->content_changed_at,
                $imageUrl !== '' ? [$imageUrl] : [],
            );
            $entriesByPrimaryUrl[$artworkEntry['urlsByLocale'][TranslatedInput::primaryLocale()]] = $artworkEntry;
        }

        $publishedPosts = Post::query()
            ->published()
            ->where('noindex', false)
            ->whereHas('page', fn (Builder $pageQuery) => $pageQuery->published()->where('type', PageType::Blog))
            ->with('page')
            ->orderBy('id')
            ->get();

        foreach ($publishedPosts as $post) {
            $postEntry = $this->entry(fn (string $locale): string => $post->publicUrl($locale), $post->content_changed_at);
            $entriesByPrimaryUrl[$postEntry['urlsByLocale'][TranslatedInput::primaryLocale()]] = $postEntry;
        }

        return array_values($entriesByPrimaryUrl);
    }

    /**
     * @param  callable(string): string  $urlForLocale
     * @param  list<string>  $imageUrls
     * @return array{urlsByLocale: array<string, string>, lastModified: CarbonImmutable|null, imageUrls: list<string>}
     */
    private function entry(callable $urlForLocale, ?CarbonImmutable $lastModified, array $imageUrls = []): array
    {
        $urlsByLocale = [];

        foreach (TranslatedInput::supportedLocales() as $locale) {
            $urlsByLocale[$locale] = $urlForLocale($locale);
        }

        return [
            'urlsByLocale' => $urlsByLocale,
            'lastModified' => $lastModified,
            'imageUrls' => $imageUrls,
        ];
    }
}
