<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ArtworkMediumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Gallery filter option: the artistic medium an artwork was made with (e.g. "Oil", "Ink").
 *
 * Named "ArtworkMedium" to avoid confusion with medialibrary's Media model (uploaded files).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'slug', 'sort_order'])]
class ArtworkMedium extends Model
{
    /** @use HasFactory<ArtworkMediumFactory> */
    use HasFactory;

    use HasTranslations;

    protected $table = 'artwork_mediums';

    /**
     * @var list<string>
     */
    public array $translatable = ['name'];

    /**
     * @return HasMany<Artwork, $this>
     */
    public function artworks(): HasMany
    {
        return $this->hasMany(Artwork::class);
    }

    /**
     * @param  Builder<ArtworkMedium>  $query
     * @return Builder<ArtworkMedium>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name->'.config('app.fallback_locale', 'en'));
    }
}
