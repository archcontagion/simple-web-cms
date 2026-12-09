<?php

namespace App\Enums;

enum PageType: string
{
    case Standard = 'standard';
    case Gallery = 'gallery';
    case Blog = 'blog';
    case VideoGallery = 'video_gallery';

    public function label(): string
    {
        return match ($this) {
            self::Standard => __('Standard page'),
            self::Gallery => __('Gallery'),
            self::Blog => __('Blog'),
            self::VideoGallery => __('Video gallery'),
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
            self::VideoGallery => 'pages.videos.show',
        };
    }

    /**
     * Whether pages of this type own entries (artworks, posts or videos).
     */
    public function hasEntries(): bool
    {
        return $this !== self::Standard;
    }

    /**
     * Gallery, blog and video gallery pages use the body only as an optional introduction.
     */
    public function requiresBody(): bool
    {
        return $this === self::Standard;
    }
}
