<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Models\Concerns\HasPendingChanges;
use App\Models\Concerns\HasPublicationStatus;
use App\Models\Concerns\HasSearchAndSharingSettings;
use App\Support\LocalizedUrl;
use App\Support\MetaText;
use Carbon\CarbonImmutable;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/**
 * A blog entry shown on a blog page.
 *
 * @property int $id
 * @property int $page_id
 * @property string $title
 * @property string $slug
 * @property string $body
 * @property string|null $seo_title
 * @property string|null $meta_description
 * @property int|null $share_image_id
 * @property bool $noindex
 * @property PageStatus $status
 * @property CarbonImmutable|null $published_at
 * @property array<string, mixed>|null $pending_changes
 * @property CarbonImmutable|null $content_changed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Page $page
 * @property-read LibraryImage|null $shareImage
 */
#[Fillable(['title', 'slug', 'body', 'seo_title', 'meta_description', 'share_image_id', 'noindex', 'status', 'published_at'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    use HasPendingChanges;
    use HasPublicationStatus;
    use HasSearchAndSharingSettings;
    use HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = ['title', 'body', 'seo_title', 'meta_description'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
     * @return list<string>
     */
    public function publishableAttributes(): array
    {
        return ['title', 'slug', 'body', 'published_at', ...self::SEARCH_AND_SHARING_ATTRIBUTES];
    }

    /**
     * Slugs are unique within one blog.
     *
     * @return Builder<static>
     */
    protected function slugSiblingsQuery(): Builder
    {
        return static::query()->where('page_id', $this->page_id);
    }

    /**
     * Unlike pages, a post keeps a hand-entered publication date (e.g. when a poem was
     * written) while it is a draft; only a missing date is filled in on publishing.
     */
    public function syncPublicationTimestamp(): void
    {
        if ($this->status === PageStatus::Published && $this->published_at === null) {
            $this->published_at = now();
        }
    }

    /**
     * Newest first; the id breaks ties between posts published at the same moment.
     *
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /**
     * The next older published post on the same blog.
     */
    public function olderPost(): ?self
    {
        return $this->siblingQuery()
            ->where(function (Builder $query) {
                $query->where('published_at', '<', $this->published_at)
                    ->orWhere(fn (Builder $sameMomentQuery) => $sameMomentQuery
                        ->where('published_at', $this->published_at)
                        ->where('id', '<', $this->id));
            })
            ->newestFirst()
            ->first();
    }

    /**
     * The next newer published post on the same blog.
     */
    public function newerPost(): ?self
    {
        return $this->siblingQuery()
            ->where(function (Builder $query) {
                $query->where('published_at', '>', $this->published_at)
                    ->orWhere(fn (Builder $sameMomentQuery) => $sameMomentQuery
                        ->where('published_at', $this->published_at)
                        ->where('id', '>', $this->id));
            })
            ->orderBy('published_at')
            ->orderBy('id')
            ->first();
    }

    public function excerpt(int $maximumLength = 200): string
    {
        return MetaText::fromHtml($this->body, $maximumLength);
    }

    /**
     * Id of the post's section on the blog list page, used by the table of contents.
     */
    public static function anchorFor(string $slug): string
    {
        return 'post-'.$slug;
    }

    /**
     * Public URL in the given language (default: the current one).
     */
    public function publicUrl(?string $locale = null): string
    {
        return LocalizedUrl::route('pages.entry', [
            'pageSlug' => $this->page->slug,
            'entrySlug' => $this->slug,
        ], $locale);
    }

    /**
     * @return Builder<static>
     */
    private function siblingQuery(): Builder
    {
        return static::query()
            ->published()
            ->where('page_id', $this->page_id)
            ->whereKeyNot($this->id);
    }
}
