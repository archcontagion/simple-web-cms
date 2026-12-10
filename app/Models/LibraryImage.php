<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LibraryImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * An image of the shared media library. It can be inserted into any rich-text field
 * (page bodies, posts, artwork descriptions); the inserted <img> carries
 * data-library-image="<id>" so its uses can be found again.
 *
 * @property int $id
 * @property string $name
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name'])]
class LibraryImage extends Model implements HasMedia
{
    /** @use HasFactory<LibraryImageFactory> */
    use HasFactory;

    use InteractsWithMedia;

    public const IMAGE_COLLECTION = 'image';

    /**
     * The version inserted into content, with responsive variants for srcset.
     */
    public const CONTENT_CONVERSION = 'content';

    /**
     * Small version for the image picker and the library overview.
     */
    public const PREVIEW_CONVERSION = 'preview';

    /**
     * JPEG version for link previews (Open Graph): many sites that show previews do not
     * read AVIF. 1200px is the width they display; the whole image is kept (no cropping).
     */
    public const SHARE_CONVERSION = 'share';

    /**
     * Largest accepted upload in kilobytes (20 MB).
     */
    public const MAXIMUM_UPLOAD_KILOBYTES = 20480;

    /**
     * Attribute that marks an inserted image in rich-text HTML.
     */
    public const HTML_MARKER_ATTRIBUTE = 'data-library-image';

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::IMAGE_COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Both versions are generated during the upload, because the editor writes their URLs
     * into the content right away. Fit::Max keeps the ratio and never enlarges; 2000px
     * covers a full-width image in the 1600px site container on high-density screens.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion(self::CONTENT_CONVERSION)
            ->nonQueued()
            ->withResponsiveImages()
            ->format('avif')
            ->fit(Fit::Max, 2000, 3000);

        $this->addMediaConversion(self::PREVIEW_CONVERSION)
            ->nonQueued()
            ->format('avif')
            ->fit(Fit::Max, 320, 320);

        $this->addMediaConversion(self::SHARE_CONVERSION)
            ->format('jpg')
            ->fit(Fit::Max, 1200, 1200);
    }

    /**
     * Absolute URL for link previews; the original upload until the queued JPEG exists.
     */
    public function shareImageUrl(): string
    {
        return $this->image()?->getAvailableUrl([self::SHARE_CONVERSION]) ?? '';
    }

    public function image(): ?Media
    {
        return $this->getFirstMedia(self::IMAGE_COLLECTION);
    }

    /**
     * What the rich-text editor needs to insert this image. URLs are site-relative, so
     * content keeps working when the domain (APP_URL) changes.
     *
     * @return array{id: int, name: string, src: string, srcset: string, width: int, height: int, previewUrl: string}
     */
    public function editorAttributes(): array
    {
        $image = $this->image();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'src' => self::sitePath((string) $image?->getUrl(self::CONTENT_CONVERSION)),
            'srcset' => self::sitePaths((string) $image?->getSrcset(self::CONTENT_CONVERSION)),
            'width' => (int) $image?->getCustomProperty('width'),
            'height' => (int) $image?->getCustomProperty('height'),
            'previewUrl' => self::sitePath((string) $image?->getUrl(self::PREVIEW_CONVERSION)),
        ];
    }

    /**
     * Where this image is inserted, for the library overview and the delete check.
     *
     * @return list<array{title: string, editUrl: string}>
     */
    public function usages(): array
    {
        return self::findUsages()[$this->id] ?? [];
    }

    /**
     * Scans all rich-text content once and groups the places by inserted library image.
     * Content is stored as JSON translations, so it is searched in PHP after decoding
     * rather than with SQL LIKE on the escaped JSON.
     *
     * @return array<int, list<array{title: string, editUrl: string}>> library image id => places
     */
    public static function findUsages(): array
    {
        $usagesByImageId = [];

        $recordUsages = function (array $htmlByLocale, string $title, string $editUrl) use (&$usagesByImageId): void {
            $insertedImageIds = [];

            foreach ($htmlByLocale as $html) {
                preg_match_all('/'.self::HTML_MARKER_ATTRIBUTE.'="(\d+)"/', (string) $html, $markerMatches);
                $insertedImageIds = [...$insertedImageIds, ...array_map('intval', $markerMatches[1])];
            }

            foreach (array_unique($insertedImageIds) as $imageId) {
                $usagesByImageId[$imageId][] = ['title' => $title, 'editUrl' => $editUrl];
            }
        };

        foreach (Page::query()->lazy() as $page) {
            $recordUsages($page->getTranslations('body'), $page->title, route('pages.edit', $page));
        }

        foreach (Post::query()->lazy() as $post) {
            $recordUsages($post->getTranslations('body'), $post->title, route('pages.posts.edit', [$post->page_id, $post->id]));
        }

        foreach (Artwork::query()->lazy() as $artwork) {
            $recordUsages($artwork->getTranslations('description'), $artwork->title, route('pages.artworks.edit', [$artwork->page_id, $artwork->id]));
        }

        // Share images of pages and posts, in the live version or in unpublished changes.
        $recordShareImageUsage = function (Page|Post $content, string $editUrl) use (&$usagesByImageId): void {
            $shareImageIds = array_unique(array_filter([$content->share_image_id, $content->pending_changes['share_image_id'] ?? null]));

            foreach ($shareImageIds as $imageId) {
                $usagesByImageId[(int) $imageId][] = ['title' => $content->title.' ('.__('share image').')', 'editUrl' => $editUrl];
            }
        };

        foreach (Page::query()->lazy() as $page) {
            $recordShareImageUsage($page, route('pages.edit', $page));
        }

        foreach (Post::query()->lazy() as $post) {
            $recordShareImageUsage($post, route('pages.posts.edit', [$post->page_id, $post->id]));
        }

        return $usagesByImageId;
    }

    private static function sitePath(string $absoluteUrl): string
    {
        return (string) parse_url($absoluteUrl, PHP_URL_PATH);
    }

    /**
     * srcset lists several "URL width" pairs; strip the scheme and host from each URL.
     */
    private static function sitePaths(string $srcset): string
    {
        return preg_replace('#https?://[^/\s]+#', '', $srcset) ?? $srcset;
    }
}
