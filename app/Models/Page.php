<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Models\Concerns\HasPendingChanges;
use App\Models\Concerns\HasPublicationStatus;
use App\Models\Concerns\HasSearchAndSharingSettings;
use App\Support\LocalizedUrl;
use Carbon\CarbonImmutable;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $title
 * @property string $slug
 * @property PageType $type
 * @property string|null $body
 * @property string|null $seo_title
 * @property string|null $meta_description
 * @property int|null $share_image_id
 * @property bool $noindex
 * @property PageStatus $status
 * @property bool $is_root
 * @property CarbonImmutable|null $published_at
 * @property array<string, mixed>|null $pending_changes
 * @property CarbonImmutable|null $content_changed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Page|null $parent
 * @property-read LibraryImage|null $shareImage
 * @property-read Collection<int, Page> $children
 * @property-read Collection<int, Artwork> $artworks
 * @property-read Collection<int, Post> $posts
 * @property-read Collection<int, Video> $videos
 * @property-read Collection<int, VideoGroup> $videoGroups
 */
#[Fillable(['parent_id', 'title', 'slug', 'type', 'body', 'seo_title', 'meta_description', 'share_image_id', 'noindex', 'status', 'is_root', 'published_at'])]
class Page extends Model implements HasMedia
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    use HasPendingChanges;
    use HasPublicationStatus;
    use HasSearchAndSharingSettings;
    use HasTranslations;
    use InteractsWithMedia;

    /**
     * Images embedded in the page body (e.g. tutorial steps).
     */
    public const CONTENT_IMAGES_COLLECTION = 'content_images';

    public const CONTENT_IMAGE_CONVERSION = 'content';

    /**
     * @var list<string>
     */
    public array $translatable = ['title', 'body', 'seo_title', 'meta_description'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => 'standard',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PageType::class,
            'status' => PageStatus::class,
            'is_root' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * The start page setting (is_root) is not part of it: it changes immediately.
     *
     * @return list<string>
     */
    public function publishableAttributes(): array
    {
        return ['title', 'slug', 'type', 'body', 'parent_id', ...self::SEARCH_AND_SHARING_ATTRIBUTES];
    }

    /**
     * @return Builder<static>
     */
    protected function slugSiblingsQuery(): Builder
    {
        return static::query();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::CONTENT_IMAGES_COLLECTION)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /**
     * Content images are shown at most at the text column width (about 720px), so
     * 1440px covers high-density screens. Fit::Max keeps the ratio and never enlarges.
     * Generated during the upload, since the URLs are written into the page HTML.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion(self::CONTENT_IMAGE_CONVERSION)
            ->nonQueued()
            ->withResponsiveImages()
            ->fit(Fit::Max, 1440, 2400);
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Page, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy(self::primaryTitleColumn());
    }

    /**
     * @return HasMany<Artwork, $this>
     */
    public function artworks(): HasMany
    {
        return $this->hasMany(Artwork::class);
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * @return HasMany<Video, $this>
     */
    public function videos(): HasMany
    {
        return $this->hasMany(Video::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<VideoGroup, $this>
     */
    public function videoGroups(): HasMany
    {
        return $this->hasMany(VideoGroup::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<Page>  $query
     * @return Builder<Page>
     */
    public function scopeRoot(Builder $query): Builder
    {
        return $query->where('is_root', true);
    }

    /**
     * @param  Builder<Page>  $query
     * @return Builder<Page>
     */
    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function isRoot(): bool
    {
        return $this->is_root;
    }

    public function hasEntries(): bool
    {
        return $this->artworks()->exists() || $this->posts()->exists() || $this->videos()->exists();
    }

    /**
     * Site root pages cannot be nested under a parent, and drafts cannot be the root.
     */
    public function syncRootAndParentConstraints(): void
    {
        if ($this->isDraft()) {
            $this->is_root = false;
        }

        if ($this->is_root) {
            $this->parent_id = null;
        }

        if ($this->parent_id !== null) {
            $this->is_root = false;
        }
    }

    /**
     * Ensure only one page is marked as the site root.
     */
    public function makeExclusiveRoot(): void
    {
        if (! $this->is_root) {
            return;
        }

        DB::table('pages')
            ->where('is_root', true)
            ->when($this->exists, fn ($query) => $query->where('id', '!=', $this->id))
            ->update(['is_root' => false]);
    }

    public static function publishedRoot(): ?self
    {
        $explicitRoot = static::query()
            ->published()
            ->root()
            ->first();

        if ($explicitRoot !== null) {
            return $explicitRoot;
        }

        // Fallback: a top-level published page with slug "home" is the site homepage.
        return static::query()
            ->published()
            ->topLevel()
            ->where('slug', 'home')
            ->first();
    }

    /**
     * Public URL in the given language (default: the current one).
     */
    public function publicUrl(?string $locale = null): string
    {
        if ($this->isPublished() && ($this->isRoot() || ($this->slug === 'home' && $this->parent_id === null))) {
            return LocalizedUrl::route('home', [], $locale);
        }

        return LocalizedUrl::route('pages.show', ['slug' => $this->slug], $locale);
    }

    /**
     * Public URL with an optional query string (used to keep gallery filters).
     *
     * @param  array<string, string|int>  $query
     */
    public function publicUrlWithQuery(array $query): string
    {
        if ($query === []) {
            return $this->publicUrl();
        }

        return $this->publicUrl().'?'.http_build_query($query);
    }

    /**
     * Descendant ids of this page (for excluding invalid parents).
     *
     * @return list<int>
     */
    public function descendantIds(): array
    {
        $descendantIds = [];
        $frontierIds = [$this->id];

        while ($frontierIds !== []) {
            $childIdValues = static::query()->whereIn('parent_id', $frontierIds)->pluck('id')->all();

            // Some database drivers return ids as strings; normalise them to an integer list.
            $childIds = array_values(array_map(intval(...), $childIdValues));

            $descendantIds = [...$descendantIds, ...$childIds];
            $frontierIds = $childIds;
        }

        return $descendantIds;
    }

    /**
     * Flattened tree rows for admin listing: ['page' => Page, 'depth' => int].
     *
     * @return list<array{page: Page, depth: int}>
     */
    public static function treeRows(): array
    {
        $pages = static::query()
            ->with('children')
            ->orderBy(self::primaryTitleColumn())
            ->get();

        $childrenByParentId = $pages->groupBy(fn (Page $page) => $page->parent_id ?? 0);
        $rows = [];

        $walk = function (?int $parentId, int $depth) use (&$walk, &$rows, $childrenByParentId): void {
            foreach ($childrenByParentId->get($parentId ?? 0, collect()) as $page) {
                $rows[] = ['page' => $page, 'depth' => $depth];
                $walk($page->id, $depth + 1);
            }
        };

        $walk(null, 0);

        return $rows;
    }

    /**
     * Options for parent select: id => indented title.
     *
     * @return array<int, string>
     */
    public static function parentOptions(?int $excludePageId = null): array
    {
        $excludedIds = [];

        if ($excludePageId !== null) {
            $page = static::query()->find($excludePageId);
            $excludedIds = $page
                ? [$page->id, ...$page->descendantIds()]
                : [$excludePageId];
        }

        $options = [];

        foreach (static::treeRows() as $row) {
            /** @var Page $page */
            $page = $row['page'];

            if (in_array($page->id, $excludedIds, true)) {
                continue;
            }

            $indent = str_repeat('— ', $row['depth']);
            $options[$page->id] = $indent.$page->title;
        }

        return $options;
    }

    /**
     * Titles are stored as JSON translations; sort by the primary language.
     */
    private static function primaryTitleColumn(): string
    {
        return 'title->'.config('app.fallback_locale', 'en');
    }
}
