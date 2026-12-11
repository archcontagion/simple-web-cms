<?php

namespace Tests\Feature\Pages;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_shows_the_not_found_page_inside_the_site_layout(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Go to the home page')
            ->assertSee('<meta name="robots" content="noindex" />', escape: false);
    }

    public function test_not_found_page_is_translated_below_a_language_prefix(): void
    {
        $this->get('/de/keine-seite')
            ->assertNotFound()
            ->assertSee('Seite nicht gefunden')
            ->assertSee('Zur Startseite');
    }

    /**
     * Such URLs match no route at all, so they are rendered without any route middleware.
     */
    public function test_url_without_matching_route_shows_the_not_found_page(): void
    {
        $this->get('/one/two/three')
            ->assertNotFound()
            ->assertSee('Page not found');
    }
}
