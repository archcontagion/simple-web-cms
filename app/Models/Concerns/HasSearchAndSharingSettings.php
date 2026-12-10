<?php

namespace App\Models\Concerns;

use App\Models\LibraryImage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Optional settings for search engines and link previews (Open Graph):
 *
 * - seo_title, meta_description: per language; empty means "use the automatic value".
 *   They do not fall back to the primary language, because an English description on
 *   a German page would be worse than the automatic German one.
 * - share_image_id: a media library image for link previews.
 * - noindex: keeps search engines away (robots meta tag, left out of the sitemap).
 *
 * The columns go through the publishing workflow like the other fields; the model lists
 * SEARCH_AND_SHARING_ATTRIBUTES in its publishableAttributes() and the translatable ones
 * in $translatable.
 *
 * @property int|null $share_image_id
 * @property bool $noindex
 * @property-read LibraryImage|null $shareImage
 */
trait HasSearchAndSharingSettings
{
    /**
     * @var list<string>
     */
    public const SEARCH_AND_SHARING_ATTRIBUTES = ['seo_title', 'meta_description', 'share_image_id', 'noindex'];

    public function initializeHasSearchAndSharingSettings(): void
    {
        $this->mergeCasts(['noindex' => 'boolean']);

        // New records need the value before their first save, so unsaved and saved
        // versions compare equal in the publishing workflow.
        $this->attributes['noindex'] ??= false;
    }

    /**
     * @return BelongsTo<LibraryImage, $this>
     */
    public function shareImage(): BelongsTo
    {
        return $this->belongsTo(LibraryImage::class, 'share_image_id');
    }

    /**
     * The SEO title in the current language, or the automatic title.
     */
    public function seoTitleOr(string $automaticTitle): string
    {
        return $this->translationWithoutFallback('seo_title') ?: $automaticTitle;
    }

    /**
     * The meta description in the current language, or the automatic description.
     */
    public function metaDescriptionOr(?string $automaticDescription): ?string
    {
        return $this->translationWithoutFallback('meta_description') ?: $automaticDescription;
    }

    /**
     * Absolute URL of the chosen share image, or the automatic image.
     */
    public function shareImageUrlOr(?string $automaticImageUrl): ?string
    {
        if ($this->share_image_id === null) {
            return $automaticImageUrl;
        }

        // Loaded by id rather than through a cached relation: preview copies may point
        // to a different image than the live record they were cloned from.
        $shareImage = LibraryImage::query()->with('media')->find($this->share_image_id);

        return $shareImage?->shareImageUrl() ?: $automaticImageUrl;
    }

    private function translationWithoutFallback(string $attributeName): string
    {
        return (string) $this->getTranslation($attributeName, app()->getLocale(), false);
    }
}
