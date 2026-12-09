<?php

namespace App\Enums;

/**
 * What the admin shows for a page, post, artwork or menu: never or no longer public
 * (draft), public as saved (published), or public with saved edits that are not
 * live yet (modified).
 */
enum PublicationState: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Modified = 'modified';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Published => __('Published'),
            self::Modified => __('Modified'),
        };
    }

    /**
     * Flux badge colour.
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Draft => 'zinc',
            self::Published => 'green',
            self::Modified => 'amber',
        };
    }
}
