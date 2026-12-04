<?php

namespace Tests\Feature;

use App\Models\Artwork;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_each_published_page_in_every_language_with_alternates(): void
    {
        Page::factory()->create(['slug' => 'about']);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.url('/about').'</loc>', false)
            ->assertSee('<loc>'.url('/de/about').'</loc>', false)
            ->assertSee('<xhtml:link rel="alternate" hreflang="de" href="'.url('/de/about').'" />', false)
            ->assertSee('<xhtml:link rel="alternate" hreflang="x-default" href="'.url('/about').'" />', false)
            ->assertSee('<loc>'.url('/').'</loc>', false);
    }

    public function test_sitemap_is_well_formed_xml(): void
    {
        Page::factory()->create(['slug' => 'about', 'title' => ['en' => 'Rock & Roll']]);

        $sitemapContent = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertNotFalse(simplexml_load_string($sitemapContent));
    }

    public function test_sitemap_lists_published_artworks_with_their_image_and_posts(): void
    {
        Storage::fake('public');
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        $artwork = Artwork::factory()->for($galleryPage)->create(['slug' => 'harbour']);
        $artwork->addMedia(UploadedFile::fake()->image('harbour.jpg', 1200, 800))
            ->toMediaCollection(Artwork::IMAGE_COLLECTION);
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        Post::factory()->for($blogPage)->create(['slug' => 'autumn']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.url('/gallery/harbour').'</loc>', false)
            ->assertSee('<loc>'.url('/de/gallery/harbour').'</loc>', false)
            ->assertSee('<image:loc>'.$artwork->refresh()->imageUrl(Artwork::LARGE_CONVERSION).'</image:loc>', false)
            ->assertSee('<loc>'.url('/poems/autumn').'</loc>', false);
    }

    public function test_sitemap_omits_drafts_and_entries_of_draft_pages(): void
    {
        Page::factory()->draft()->create(['slug' => 'secret-page']);
        $publishedGallery = Page::factory()->gallery()->create(['slug' => 'gallery']);
        Artwork::factory()->for($publishedGallery)->draft()->create(['slug' => 'draft-artwork']);
        $draftBlog = Page::factory()->blog()->draft()->create(['slug' => 'draft-blog']);
        Post::factory()->for($draftBlog)->create(['slug' => 'published-post-in-draft-blog']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('secret-page')
            ->assertDontSee('draft-artwork')
            ->assertDontSee('published-post-in-draft-blog');
    }

    public function test_robots_txt_points_to_the_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));
    }
}
