<?php

namespace App\Models;

use App\Enums\PageStatus;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int|null $parent_id
 * @property string $title
 * @property string $slug
 * @property string $body
 * @property PageStatus $status
 * @property bool $is_root
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Page|null $parent
 * @property-read Collection<int, Page> $children
 */
#[Fillable(['parent_id', 'title', 'slug', 'body', 'status', 'is_root', 'published_at'])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'is_root' => 'boolean',
            'published_at' => 'datetime',
        ];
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
        return $this->hasMany(self::class, 'parent_id')->orderBy('title');
    }

    /**
     * @param  Builder<Page>  $query
     * @return Builder<Page>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PageStatus::Published);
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

    public function isPublished(): bool
    {
        return $this->status === PageStatus::Published;
    }

    public function isDraft(): bool
    {
        return $this->status === PageStatus::Draft;
    }

    public function isRoot(): bool
    {
        return $this->is_root;
    }

    /**
     * Sync published_at when status changes.
     */
    public function syncPublicationTimestamp(): void
    {
        if ($this->status === PageStatus::Published && $this->published_at === null) {
            $this->published_at = now();
        }

        if ($this->status === PageStatus::Draft) {
            $this->published_at = null;
            $this->is_root = false;
        }
    }

    /**
     * Site root pages cannot be nested under a parent.
     */
    public function syncRootAndParentConstraints(): void
    {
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

    public function publicUrl(): string
    {
        if ($this->isPublished() && ($this->isRoot() || ($this->slug === 'home' && $this->parent_id === null))) {
            return route('home');
        }

        return route('pages.show', ['slug' => $this->slug]);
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
            $childIds = static::query()
                ->whereIn('parent_id', $frontierIds)
                ->pluck('id')
                ->all();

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
            ->orderBy('title')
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
}
