<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Supported Content Locales
    |--------------------------------------------------------------------------
    |
    | Languages that translatable content (pages, artworks, posts, filter
    | options) can be written in and that visitors can switch between.
    | The application's fallback locale (config/app.php) is the primary
    | language: its fields are required and it is shown whenever a
    | translation is missing.
    |
    */

    'supported_locales' => ['en', 'de'],

    /*
    |--------------------------------------------------------------------------
    | Posts Per Blog Page
    |--------------------------------------------------------------------------
    */

    'posts_per_page' => 10,

    /*
    |--------------------------------------------------------------------------
    | Default Share Image
    |--------------------------------------------------------------------------
    |
    | Image for link previews (Open Graph) of pages that have neither a share
    | image of their own nor an automatic one (e.g. a gallery's first artwork).
    | A path below public/ (e.g. "images/share.jpg") or an absolute URL; JPEG
    | or PNG, ideally 1200 × 630 pixels. Empty: no image.
    |
    */

    'default_share_image' => env('CMS_DEFAULT_SHARE_IMAGE'),

];
