<?php

namespace App\Http\Controllers\Admin;

use App\Models\ArtworkMedium;

class ArtworkMediumController extends FilterOptionController
{
    public function filterOptionModelClass(): string
    {
        return ArtworkMedium::class;
    }

    protected function routeNamePrefix(): string
    {
        return 'artwork-mediums';
    }

    protected function pluralHeading(): string
    {
        return __('Media');
    }

    protected function singularHeading(): string
    {
        return __('Medium');
    }
}
