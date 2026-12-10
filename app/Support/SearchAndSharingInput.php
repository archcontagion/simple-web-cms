<?php

namespace App\Support;

/**
 * Turns the validated "Search & sharing" fields of the page and post forms into the
 * values the publishing workflow stores (see App\Models\Concerns\HasSearchAndSharingSettings).
 */
final class SearchAndSharingInput
{
    /**
     * @param  array<string, mixed>  $validated
     * @return array{seo_title: array<string, string>, meta_description: array<string, string>, share_image_id: int|null, noindex: bool}
     */
    public static function values(array $validated): array
    {
        $trimmedText = fn (string $value): string => trim($value);

        return [
            'seo_title' => TranslatedInput::clean($validated['seo_title'] ?? [], $trimmedText),
            'meta_description' => TranslatedInput::clean($validated['meta_description'] ?? [], $trimmedText),
            'share_image_id' => filled($validated['share_image_id'] ?? null) ? (int) $validated['share_image_id'] : null,
            'noindex' => (bool) ($validated['noindex'] ?? false),
        ];
    }
}
