<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;

class CategoryController extends FilterOptionController
{
    public function filterOptionModelClass(): string
    {
        return Category::class;
    }

    protected function routeNamePrefix(): string
    {
        return 'categories';
    }

    protected function pluralHeading(): string
    {
        return __('Categories');
    }

    protected function singularHeading(): string
    {
        return __('Category');
    }
}
