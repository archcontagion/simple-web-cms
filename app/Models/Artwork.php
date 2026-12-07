<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Models\Concerns\HasPublicationStatus;
use App\Support\LocalizedUrl;
use Carbon\CarbonImmutable;
use Database\Factories\ArtworkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A single image shown on a gallery page.
 *
 * @property int $id
 * @property int $page_id
 * @property string $title
 * @property string $slug
 * @property string|null $description
 * @property int|null $category_id
 * @property int|null $artwork_medium_id
 * @property CarbonImmutable|null $created_on
 * @property PageStatus $status
 * @property CarbonImmutable|null $published_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Page $page
 * @property-read Category|null $category
 * @property-read ArtworkMedium|null $artworkMedium
 */
#[Fillable(['title', 'slug', 'description', 'category_id', 'artwork_medium_id', 'created_on', 'status', 'published_at'])]
class Artwork extends Model implements HasMedia
{
    /** @use HasFactory<ArtworkFactory> */
    use HasFactory;

    use HasPublicationStatus;
    use HasTranslations;
    use InteractsWithMedia;

    public const IMAGE_COLLECTION = 'image';

    public const THUMBNAIL_CONVERSION = 'thumbnail';

    public const LARGE_CONVERSION = 'large';

    /**
     * @var list<string>
     */
    public array $translatable = ['title', 'description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_on' => 'date',
            'status' => PageStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<ArtworkMedium, $this>
     */
    public function artworkMedium(): BelongsTo
    {
        return $this->belongsTo(ArtworkMedium::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::IMAGE_COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Fit::Max scales the image down to fit inside the given box while keeping its
     * aspect ratio, and never enlarges small images. The thumbnail box is tall so
     * portrait artworks are limited by width (the masonry column), not height.
     * Each conversion also gets a set of smaller responsive variants for srcset.
     *
     * The thumbnail is generated during the upload, so the gallery never shows the
     * full-size original; the large version is generated on the queue.
     *
     * All conversions are saved as AVIF (much smaller than JPEG/PNG at the same
     * quality); the responsive variants inherit that format. The original upload
     * is kept unchanged.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion(self::THUMBNAIL_CONVERSION)
            ->nonQueued()
            ->withResponsiveImages()
            ->format('avif')
            ->fit(Fit::Max, 480, 1600);

        $this->addMediaConversion(self::LARGE_CONVERSION)
            ->withResponsiveImages()
            ->format('avif')
            ->fit(Fit::Max, 1600, 1600);
    }

    public function image(): ?Media
    {
        return $this->getFirstMedia(self::IMAGE_COLLECTION);
    }

    /**
     * URL of a converted image. While a queued conversion is not generated yet,
     * the thumbnail is used instead, and only as a last resort the original upload.
     */
    public function imageUrl(string $conversionName): string
    {
        return $this->image()?->getAvailableUrl([$conversionName, self::THUMBNAIL_CONVERSION]) ?? '';
    }

    public function imageSrcset(string $conversionName): string
    {
        $image = $this->image();

        if ($image === null || ! $image->hasGeneratedConversion($conversionName)) {
            return '';
        }

        return $image->getSrcset($conversionName);
    }

    /**
     * CSS aspect-ratio ("width / height") from the dimensions stored at upload time,
     * so the masonry grid can reserve space before images have loaded.
     */
    public function imageAspectRatio(): ?string
    {
        $image = $this->image();
        $imageWidth = (int) $image?->getCustomProperty('width');
        $imageHeight = (int) $image?->getCustomProperty('height');

        if ($imageWidth <= 0 || $imageHeight <= 0) {
            return null;
        }

        return $imageWidth.' / '.$imageHeight;
    }

    public function year(): ?int
    {
        return $this->created_on?->year;
    }

    /**
     * Public URL in the given language (default: the current one), optionally keeping the gallery filter.
     *
     * @param  array<string, string|int>  $filterQuery
     */
    public function publicUrl(array $filterQuery = [], ?string $locale = null): string
    {
        return LocalizedUrl::route('pages.entry', [
            'pageSlug' => $this->page->slug,
            'entrySlug' => $this->slug,
            ...$filterQuery,
        ], $locale);
    }
}
