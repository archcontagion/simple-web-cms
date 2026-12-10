<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Enums\VideoPlatform;
use App\Models\Concerns\HasPendingChanges;
use App\Models\Concerns\HasPublicationStatus;
use Carbon\CarbonImmutable;
use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A YouTube or Vimeo video on a video gallery page.
 *
 * Title and thumbnail are fetched from the platform when the video is added; the
 * thumbnail is stored locally, so the gallery page makes no request to the platform.
 * The player is loaded only when a visitor clicks the card.
 *
 * The platform, id and URL are fixed once added (the thumbnail belongs to them); title,
 * description, group and publishing follow the same workflow as artworks and posts.
 * The order (sort_order) applies immediately and counts within the video's group.
 *
 * @property int $id
 * @property int $page_id
 * @property int|null $video_group_id
 * @property VideoPlatform $platform
 * @property string $platform_video_id
 * @property string|null $platform_private_hash
 * @property string $url
 * @property string $title
 * @property string|null $description
 * @property int $sort_order
 * @property PageStatus $status
 * @property CarbonImmutable|null $published_at
 * @property array<string, mixed>|null $pending_changes
 * @property CarbonImmutable|null $content_changed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Page $page
 * @property-read VideoGroup|null $videoGroup
 */
#[Fillable(['video_group_id', 'platform', 'platform_video_id', 'platform_private_hash', 'url', 'title', 'description', 'sort_order', 'status', 'published_at'])]
class Video extends Model implements HasMedia
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;

    use HasPendingChanges;
    use HasPublicationStatus;
    use HasTranslations;
    use InteractsWithMedia;

    public const THUMBNAIL_COLLECTION = 'thumbnail';

    public const CARD_CONVERSION = 'card';

    /**
     * JPEG version for link previews (Open Graph): many sites that show previews do not
     * read AVIF.
     */
    public const SHARE_CONVERSION = 'share';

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
            'platform' => VideoPlatform::class,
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
     * @return BelongsTo<VideoGroup, $this>
     */
    public function videoGroup(): BelongsTo
    {
        return $this->belongsTo(VideoGroup::class);
    }

    /**
     * @return list<string>
     */
    public function publishableAttributes(): array
    {
        return ['title', 'description', 'video_group_id'];
    }

    /**
     * Videos have no slug of their own (they play on their gallery page).
     *
     * @return Builder<static>
     */
    protected function slugSiblingsQuery(): Builder
    {
        return static::query()->where('page_id', $this->page_id);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::THUMBNAIL_COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Cards are at most a third of the 1600px site wide; 960px covers high-density screens.
     * Generated during the upload, so the card never shows the full-size original.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion(self::CARD_CONVERSION)
            ->nonQueued()
            ->withResponsiveImages()
            ->format('avif')
            ->fit(Fit::Max, 960, 960);

        $this->addMediaConversion(self::SHARE_CONVERSION)
            ->format('jpg')
            ->fit(Fit::Max, 1200, 1200);
    }

    /**
     * Absolute URL for link previews; the stored thumbnail until the queued JPEG exists.
     */
    public function shareImageUrl(): string
    {
        return $this->thumbnail()?->getAvailableUrl([self::SHARE_CONVERSION]) ?? '';
    }

    public function thumbnail(): ?Media
    {
        return $this->getFirstMedia(self::THUMBNAIL_COLLECTION);
    }

    public function thumbnailUrl(): string
    {
        return $this->thumbnail()?->getAvailableUrl([self::CARD_CONVERSION]) ?? '';
    }

    public function thumbnailSrcset(): string
    {
        $thumbnail = $this->thumbnail();

        if ($thumbnail === null || ! $thumbnail->hasGeneratedConversion(self::CARD_CONVERSION)) {
            return '';
        }

        return $thumbnail->getSrcset(self::CARD_CONVERSION);
    }

    /**
     * The privacy-mode player URL; only requested by the browser after a click.
     */
    public function embedUrl(): string
    {
        return $this->platform->embedUrl($this->platform_video_id, $this->platform_private_hash);
    }

    /**
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopeInGalleryOrder(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
