<?php

namespace App\Models;

use App\Enums\NavigationLocation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Saved but unpublished version of one menu (header or footer), in the dashboard
 * editor's format. Publishing replaces the live navigation items with it; see
 * App\Support\NavigationMenu.
 *
 * @property int $id
 * @property NavigationLocation $location
 * @property list<array<string, mixed>> $items
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['location', 'items'])]
class NavigationDraft extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'location' => NavigationLocation::class,
            'items' => 'array',
        ];
    }

    public static function forLocation(NavigationLocation $location): ?self
    {
        return static::query()->where('location', $location)->first();
    }
}
