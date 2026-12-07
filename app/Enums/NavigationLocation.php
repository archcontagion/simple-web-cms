<?php

namespace App\Enums;

/**
 * Where a navigation menu is rendered on the public site.
 */
enum NavigationLocation: string
{
    case Header = 'header';
    case Footer = 'footer';

    public function label(): string
    {
        return match ($this) {
            self::Header => __('Header'),
            self::Footer => __('Footer'),
        };
    }
}
