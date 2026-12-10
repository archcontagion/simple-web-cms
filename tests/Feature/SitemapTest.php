<?php

namespace Tests\Feature;

use App\Models\Artwork;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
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

    /**
     * Saving edits to a published page only stores them as pending changes; visitors still
     * see the old version. The sitemap must therefore not report the page as modified.
     */
    public function test_saving_unpublished_changes_keeps_the_last_modified_date(): void
    {
        $publishedAt = CarbonImmutable::parse('2026-01-10 09:00:00');
        $this->travelTo($publishedAt);
        $page = Page::factory()->published()->create([
            'title' => ['en' => 'Live title'],
            'slug' => 'about',
            'body' => ['en' => '<p>Live text</p>'],
        ]);

        $this->travelTo($publishedAt->addDays(5));
        $this->actingAs(User::factory()->create())
            ->put(route('pages.update', $page), [
                'title' => ['en' => 'Draft title'],
                'slug' => 'about',
                'body' => ['en' => '<p>Live text</p>'],
            ])
            ->assertRedirect(route('pages.index'));

        $this->assertSame('Live title', $page->refresh()->title, 'The edit must stay unpublished.');
        $this->assertSame($publishedAt->toAtomString(), $this->lastModifiedInSitemap(url('/about')));
    }

    public function test_discarding_unpublished_changes_keeps_the_last_modified_date(): void
    {
        $publishedAt = CarbonImmutable::parse('2026-01-10 09:00:00');
        $this->travelTo($publishedAt);
        $page = Page::factory()->published()->create(['title' => ['en' => 'Live title'], 'slug' => 'about']);

        $this->travelTo($publishedAt->addDays(5));
        $page->saveEdits(['title' => ['en' => 'Draft title']]);
        $page->save();

        $this->travelTo($publishedAt->addDays(6));
        $this->actingAs(User::factory()->create())
            ->delete(route('pages.discard-changes', $page))
            ->assertSessionHas('status');

        $this->assertNull($page->refresh()->pending_changes, 'The pending changes must be discarded.');
        $this->assertSame($publishedAt->toAtomString(), $this->lastModifiedInSitemap(url('/about')));
    }

    public function test_publishing_changes_updates_the_last_modified_date(): void
    {
        $publishedAt = CarbonImmutable::parse('2026-01-10 09:00:00');
        $this->travelTo($publishedAt);
        $page = Page::factory()->published()->create(['title' => ['en' => 'Live title'], 'slug' => 'about']);
        $page->saveEdits(['title' => ['en' => 'New title']]);
        $page->save();

        $changesPublishedAt = $publishedAt->addDays(5);
        $this->travelTo($changesPublishedAt);
        $this->actingAs(User::factory()->create())
            ->post(route('pages.publish', $page))
            ->assertSessionHasNoErrors();

        $this->assertSame('New title', $page->refresh()->title);
        $this->assertSame($changesPublishedAt->toAtomString(), $this->lastModifiedInSitemap(url('/about')));
    }

    public function test_saving_unpublished_post_changes_keeps_the_last_modified_date(): void
    {
        $publishedAt = CarbonImmutable::parse('2026-01-10 09:00:00');
        $this->travelTo($publishedAt);
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        $post = Post::factory()->for($blogPage)->create([
            'title' => ['en' => 'Live poem'],
            'slug' => 'autumn',
            'body' => ['en' => '<p>Verse</p>'],
        ]);

        $this->travelTo($publishedAt->addDays(5));
        $this->actingAs(User::factory()->create())
            ->put(route('pages.posts.update', [$blogPage, $post]), [
                'title' => ['en' => 'Revised poem'],
                'slug' => 'autumn',
                'body' => ['en' => '<p>Verse</p>'],
                'published_at' => $post->published_at?->toDateTimeString(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Live poem', $post->refresh()->title, 'The edit must stay unpublished.');
        $this->assertSame($publishedAt->toAtomString(), $this->lastModifiedInSitemap(url('/poems/autumn')));
    }

    public function test_publishing_post_changes_updates_the_last_modified_date(): void
    {
        $publishedAt = CarbonImmutable::parse('2026-01-10 09:00:00');
        $this->travelTo($publishedAt);
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        $post = Post::factory()->for($blogPage)->create(['title' => ['en' => 'Live poem'], 'slug' => 'autumn']);
        $post->saveEdits(['title' => ['en' => 'Revised poem']]);
        $post->save();

        $changesPublishedAt = $publishedAt->addDays(5);
        $this->travelTo($changesPublishedAt);
        $this->actingAs(User::factory()->create())
            ->post(route('pages.posts.publish', [$blogPage, $post]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Revised poem', $post->refresh()->title);
        $this->assertSame($changesPublishedAt->toAtomString(), $this->lastModifiedInSitemap(url('/poems/autumn')));
    }

    /**
     * A new image for a published artwork waits in its own media collection; uploading it
     * changes nothing visitors see.
     */
    public function test_uploading_a_waiting_artwork_image_keeps_the_last_modified_date(): void
    {
        Storage::fake('public');
        $publishedAt = CarbonImmutable::parse('2026-01-10 09:00:00');
        $this->travelTo($publishedAt);
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        $artwork = Artwork::factory()->for($galleryPage)->create(['slug' => 'harbour']);
        $artwork->addMedia(UploadedFile::fake()->image('old.jpg', 800, 600))->toMediaCollection(Artwork::IMAGE_COLLECTION);

        $this->travelTo($publishedAt->addDays(5));
        $this->actingAs(User::factory()->create())
            ->put(route('pages.artworks.update', [$galleryPage, $artwork]), [
                'title' => ['en' => 'Renamed harbour'],
                'slug' => 'harbour',
                'created_on' => $artwork->created_on?->toDateString(),
                'description' => $artwork->getTranslations('description'),
                'image' => UploadedFile::fake()->image('new.jpg', 600, 900),
            ])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($artwork->refresh()->pendingImage(), 'The new image must wait for publishing.');
        $this->assertSame($publishedAt->toAtomString(), $this->lastModifiedInSitemap(url('/gallery/harbour')));
    }

    /**
     * Publishing only a waiting image changes no column of the artwork itself, but visitors
     * now see a different image, so the date must move.
     */
    public function test_publishing_only_a_waiting_artwork_image_updates_the_last_modified_date(): void
    {
        Storage::fake('public');
        $publishedAt = CarbonImmutable::parse('2026-01-10 09:00:00');
        $this->travelTo($publishedAt);
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        $artwork = Artwork::factory()->for($galleryPage)->create(['slug' => 'harbour']);
        $artwork->addMedia(UploadedFile::fake()->image('old.jpg', 800, 600))->toMediaCollection(Artwork::IMAGE_COLLECTION);
        $artwork->addMedia(UploadedFile::fake()->image('new.jpg', 600, 900))->toMediaCollection(Artwork::PENDING_IMAGE_COLLECTION);

        $imagePublishedAt = $publishedAt->addDays(5);
        $this->travelTo($imagePublishedAt);
        $this->actingAs(User::factory()->create())
            ->post(route('pages.artworks.publish', [$galleryPage, $artwork]))
            ->assertSessionHasNoErrors();

        $this->assertNull($artwork->refresh()->pendingImage(), 'The waiting image must be live now.');
        $this->assertSame($imagePublishedAt->toAtomString(), $this->lastModifiedInSitemap(url('/gallery/harbour')));
    }

    public function test_robots_txt_points_to_the_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));
    }

    /**
     * The <lastmod> value of the sitemap entry whose <loc> is the given URL, or null if it has none.
     */
    private function lastModifiedInSitemap(string $entryUrl): ?string
    {
        $sitemap = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $sitemap->registerXPathNamespace('sitemap', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $lastModifiedElements = $sitemap->xpath('//sitemap:url[sitemap:loc="'.$entryUrl.'"]/sitemap:lastmod');

        $this->assertNotEmpty($lastModifiedElements, "The sitemap has no <lastmod> for {$entryUrl}.");

        return (string) $lastModifiedElements[0];
    }
}
