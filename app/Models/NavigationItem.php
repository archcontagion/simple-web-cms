<?php

namespace App\Models;

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use Carbon\CarbonImmutable;
use Database\Factories\NavigationItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * One link in the header or footer navigation.
 *
 * Top-level items have a title and point to a page or an external URL. Items with a
 * parent stand for one subpage of the parent's page and only store its visibility and
 * position; their label is always the page title. See App\Support\NavigationMenu.
 *
 * @property int $id
 * @property NavigationLocation $location
 * @property int|null $parent_id
 * @property string|null $title
 * @property NavigationLinkType $link_type
 * @property int|null $page_id
 * @property string|null $url
 * @property bool $is_visible
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Page|null $page
 * @property-read Collection<int, NavigationItem> $children
 */
#[Fillable(['location', 'parent_id', 'title', 'link_type', 'page_id', 'url', 'is_visible', 'sort_order'])]
class NavigationItem extends Model
{
    /** @use HasFactory<NavigationItemFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = ['title'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_visible' => true,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => NavigationLocation::class,
            'link_type' => NavigationLinkType::class,
            'is_visible' => 'boolean',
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
     * @return HasMany<NavigationItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * Top-level items of one menu, in their saved order.
     *
     * @param  Builder<NavigationItem>  $query
     * @return Builder<NavigationItem>
     */
    public function scopeTopLevelIn(Builder $query, NavigationLocation $location): Builder
    {
        return $query
            ->where('location', $location)
            ->whereNull('parent_id')
            ->orderBy('sort_order');
    }

    public function isPageLink(): bool
    {
        return $this->link_type === NavigationLinkType::Page;
    }
}
