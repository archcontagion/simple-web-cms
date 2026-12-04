<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\Artwork;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_unprefixed_url_shows_english_and_de_prefix_shows_german(): void
    {
        Page::factory()->create([
            'slug' => 'about',
            'title' => ['en' => 'About me', 'de' => 'Über mich'],
        ]);

        $this->get('/about')->assertOk()->assertSee('About me')->assertSee('<html lang="en">', false);
        $this->get('/de/about')->assertOk()->assertSee('Über mich')->assertSee('<html lang="de">', false);
    }

    public function test_language_does_not_depend_on_the_browser_language(): void
    {
        Page::factory()->create([
            'slug' => 'about',
            'title' => ['en' => 'About me', 'de' => 'Über mich'],
        ]);

        $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')
            ->get('/about')
            ->assertOk()
            ->assertSee('About me');
    }

    public function test_missing_german_translation_falls_back_to_english(): void
    {
        Page::factory()->create([
            'slug' => 'about',
            'title' => ['en' => 'Only English'],
        ]);

        $this->get('/de/about')->assertOk()->assertSee('Only English');
    }

    public function test_german_entry_urls_and_links_keep_the_prefix(): void
    {
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        Artwork::factory()->for($galleryPage)->create([
            'title' => ['en' => 'Harbour', 'de' => 'Hafen'],
            'slug' => 'harbour',
        ]);

        $this->get('/de/gallery')
            ->assertOk()
            ->assertSee('/de/gallery/harbour', false);

        $this->get('/de/gallery/harbour')
            ->assertOk()
            ->assertSee('Hafen');
    }

    public function test_pages_link_to_their_language_versions_with_hreflang_and_canonical(): void
    {
        Page::factory()->create(['slug' => 'about']);

        $this->get('/de/about')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/de/about').'" />', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="'.url('/about').'" />', false)
            ->assertSee('<link rel="alternate" hreflang="de" href="'.url('/de/about').'" />', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url('/about').'" />', false);
    }

    public function test_canonical_url_drops_gallery_filters(): void
    {
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        Artwork::factory()->for($galleryPage)->create(['slug' => 'harbour']);

        $this->get('/gallery?category=portraits')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/gallery').'" />', false);

        $this->get('/gallery/harbour?category=portraits')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/gallery/harbour').'" />', false);
    }

    public function test_language_code_is_rejected_as_page_slug(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('pages.store'), [
                'title' => ['en' => 'German'],
                'slug' => 'de',
                'body' => ['en' => '<p>Body</p>'],
                'status' => PageStatus::Draft->value,
            ])
            ->assertSessionHasErrors(['slug']);
    }
}
