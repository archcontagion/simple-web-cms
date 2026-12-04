<?php

namespace App\Http\Controllers;

use App\Support\SitemapBuilder;
use Illuminate\Http\Response;

/**
 * sitemap.xml and robots.txt, generated on every request so they always match the
 * published content without a build step or scheduled job.
 */
class SitemapController extends Controller
{
    public function sitemap(SitemapBuilder $sitemapBuilder): Response
    {
        return response()
            ->view('sitemap', ['sitemapEntries' => $sitemapBuilder->entries()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $robotsLines = [
            'User-agent: *',
            'Disallow:',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $robotsLines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
