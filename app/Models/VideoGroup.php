<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\VideoGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * A titled section of a video gallery page. Groups are structure, like the order of
 * videos: creating, renaming and ordering them applies immediately.
 *
 * @property int $id
 * @property int $page_id
 * @property string $title
 * @property string|null $description
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Page $page
 * @property-read Collection<int, Video> $videos
 */
#[Fillable(['title', 'description', 'sort_order'])]
class VideoGroup extends Model
{
    /** @use HasFactory<VideoGroupFactory> */
    use HasFactory;

    use HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = ['title', 'description'];

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * @return HasMany<Video, $this>
     */
    public function videos(): HasMany
    {
        return $this->hasMany(Video::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Anchor of the group's section on the public page, e.g. "#video-group-3".
     */
    public function anchor(): string
    {
        return 'video-group-'.$this->id;
    }
}
