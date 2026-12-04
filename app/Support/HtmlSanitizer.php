<?php

namespace App\Support;

class HtmlSanitizer
{
    /**
     * Tags allowed from TipTap output (StarterKit and the image extension).
     */
    private const ALLOWED_TAGS = '<p><h1><h2><h3><strong><em><ul><ol><li><blockquote><code><pre><a><br><hr><s><strike><img>';

    /**
     * Sanitize HTML for safe storage and rendering.
     */
    public static function sanitize(string $html): string
    {
        $sanitized = strip_tags($html, self::ALLOWED_TAGS);
        $sanitized = preg_replace('/\s*on\w+\s*=\s*(["\']).*?\1/i', '', $sanitized) ?? $sanitized;

        // Links and image sources may not run script (javascript:, vbscript:) or embed documents (data:).
        return preg_replace('/\s*(href|src|srcset)\s*=\s*(["\'])\s*(javascript|vbscript|data):[^"\']*\2/i', '', $sanitized) ?? $sanitized;
    }
}
