<?php

namespace App\Models\Concerns;

use App\Enums\PageStatus;
use Illuminate\Database\Eloquent\Builder;

/**
 * Draft/published workflow shared by pages, artworks and posts.
 *
 * Expects a `status` attribute cast to PageStatus and a nullable `published_at` datetime.
 */
trait HasPublicationStatus
{
    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PageStatus::Published);
    }

    public function isPublished(): bool
    {
        return $this->status === PageStatus::Published;
    }

    public function isDraft(): bool
    {
        return $this->status === PageStatus::Draft;
    }

    /**
     * Stamp published_at on first publication and clear it when moved back to draft.
     */
    public function syncPublicationTimestamp(): void
    {
        if ($this->status === PageStatus::Published && $this->published_at === null) {
            $this->published_at = now();
        }

        if ($this->status === PageStatus::Draft) {
            $this->published_at = null;
        }
    }
}
