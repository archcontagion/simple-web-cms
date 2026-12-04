<?php

namespace App\Support;

use App\Models\Artwork;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The category / medium / year selection of a gallery overview, read from the
 * query string (?category=…&medium=…&year=…). The overview filters in the browser;
 * the artwork detail page uses this to keep previous/next within the same selection.
 */
final class GalleryFilter
{
    public function __construct(
        public readonly ?string $categorySlug = null,
        public readonly ?string $mediumSlug = null,
        public readonly ?int $year = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $categorySlug = $request->query('category');
        $mediumSlug = $request->query('medium');
        $year = $request->query('year');

        return new self(
            categorySlug: is_string($categorySlug) && $categorySlug !== '' ? $categorySlug : null,
            mediumSlug: is_string($mediumSlug) && $mediumSlug !== '' ? $mediumSlug : null,
            year: is_string($year) && ctype_digit($year) ? (int) $year : null,
        );
    }

    public function isEmpty(): bool
    {
        return $this->categorySlug === null && $this->mediumSlug === null && $this->year === null;
    }

    /**
     * @param  Builder<Artwork>  $query
     * @return Builder<Artwork>
     */
    public function apply(Builder $query): Builder
    {
        return $query
            ->when($this->categorySlug !== null, fn (Builder $filteredQuery) => $filteredQuery
                ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('slug', $this->categorySlug)))
            ->when($this->mediumSlug !== null, fn (Builder $filteredQuery) => $filteredQuery
                ->whereHas('artworkMedium', fn (Builder $mediumQuery) => $mediumQuery->where('slug', $this->mediumSlug)))
            ->when($this->year !== null, fn (Builder $filteredQuery) => $filteredQuery
                ->whereYear('created_on', (string) $this->year));
    }

    /**
     * @return array<string, string|int>
     */
    public function toQuery(): array
    {
        return array_filter([
            'category' => $this->categorySlug,
            'medium' => $this->mediumSlug,
            'year' => $this->year,
        ], fn (string|int|null $value) => $value !== null);
    }
}
