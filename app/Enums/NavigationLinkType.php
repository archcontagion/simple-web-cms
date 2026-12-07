<?php

namespace App\Enums;

/**
 * A navigation link points either to a CMS page (internal) or to any URL (external).
 */
enum NavigationLinkType: string
{
    case Page = 'page';
    case Url = 'url';
}
