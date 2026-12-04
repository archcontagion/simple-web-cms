<?php

namespace App\Enums;

enum PageType: string
{
    case Standard = 'standard';
    case Gallery = 'gallery';
    case Blog = 'blog';

    public function label(): string
    {
        return match ($this) {
            self::Standard => __('Standard page'),
            self::Gallery => __('Gallery'),
            self::Blog => __('Blog'),
        };
    }

    /**
     * The Blade view used to render this page type publicly.
     *
     * @return view-string
     */
    public function publicViewName(): string
    {
        return match ($this) {
            self::Standard => 'pages.cms.show',
            self::Gallery => 'pages.gallery.show',
            self::Blog => 'pages.blog.index',
        };
    }

    /**
     * Whether pages of this type own entries (artworks or posts) served below the page URL.
     */
    public function hasEntries(): bool
    {
        return $this !== self::Standard;
    }

    /**
     * Gallery and blog pages use the body only as an optional introduction.
     */
    public function requiresBody(): bool
    {
        return $this === self::Standard;
    }
}
