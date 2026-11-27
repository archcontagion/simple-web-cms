<?php

namespace App\Support;

class HtmlSanitizer
{
    /**
     * Tags allowed from TipTap StarterKit output.
     */
    private const ALLOWED_TAGS = '<p><h1><h2><h3><strong><em><ul><ol><li><blockquote><code><pre><a><br><hr><s><strike>';

    /**
     * Sanitize HTML for safe storage and rendering.
     */
    public static function sanitize(string $html): string
    {
        $sanitized = strip_tags($html, self::ALLOWED_TAGS);
        $sanitized = preg_replace('/\s*on\w+\s*=\s*(["\']).*?\1/i', '', $sanitized) ?? $sanitized;

        return preg_replace('/\s*href\s*=\s*(["\'])\s*javascript:[^"\']*\1/i', '', $sanitized) ?? $sanitized;
    }
}
