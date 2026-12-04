<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Plain-text summaries of rich text, for excerpts and meta descriptions.
 */
final class MetaText
{
    /**
     * Search engines show roughly the first 155–160 characters of a description.
     */
    public const DESCRIPTION_LENGTH = 160;

    public static function fromHtml(?string $html, int $maximumLength = self::DESCRIPTION_LENGTH): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        // Block ends become spaces so words from adjacent paragraphs do not run together.
        $htmlWithSpacedBlocks = preg_replace('/<\/(p|h[1-6]|li|blockquote|pre)>|<br\s*\/?>/i', ' ', $html) ?? $html;
        $plainText = html_entity_decode(strip_tags($htmlWithSpacedBlocks), ENT_QUOTES | ENT_HTML5);

        return Str::limit(Str::squish($plainText), $maximumLength);
    }
}
