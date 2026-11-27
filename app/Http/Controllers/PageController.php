<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $rootPage = Page::publishedRoot();

        if ($rootPage !== null) {
            return view('pages.cms.show', [
                'page' => $rootPage,
            ]);
        }

        return view('home');
    }

    public function show(string $slug): View|RedirectResponse
    {
        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        if ($page->isRoot()) {
            return redirect()->route('home');
        }

        return view('pages.cms.show', [
            'page' => $page,
        ]);
    }
}
