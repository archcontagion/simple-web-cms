<?php

namespace Tests\Feature\Gallery;

use App\Models\Artwork;
use App\Models\ArtworkMedium;
use App\Models\Category;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_page_renders_published_artworks_with_filter_data(): void
    {
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        $portraits = Category::factory()->create(['name' => ['en' => 'Portraits'], 'slug' => 'portraits']);
        $oilPaint = ArtworkMedium::factory()->create(['name' => ['en' => 'Oil'], 'slug' => 'oil']);
        Artwork::factory()->for($galleryPage)->create([
            'title' => ['en' => 'Visible Portrait'],
            'slug' => 'visible-portrait',
            'category_id' => $portraits->id,
            'artwork_medium_id' => $oilPaint->id,
            'created_on' => '2018-03-04',
        ]);
        Artwork::factory()->for($galleryPage)->draft()->create(['title' => ['en' => 'Hidden Draft']]);

        $response = $this->get('/gallery');

        $response->assertOk()
            ->assertSee('Visible Portrait')
            ->assertDontSee('Hidden Draft')
            ->assertSee('data-category="portraits"', false)
            ->assertSee('data-medium="oil"', false)
            ->assertSee('data-year="2018"', false)
            ->assertSee('Portraits')
            ->assertSee('Oil');
    }

    public function test_filter_buttons_only_list_values_used_by_published_artworks(): void
    {
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        Category::factory()->create(['name' => ['en' => 'Unused Category']]);
        $draftOnlyCategory = Category::factory()->create(['name' => ['en' => 'Draft Only Category']]);
        Artwork::factory()->for($galleryPage)->draft()->create(['category_id' => $draftOnlyCategory->id]);
        Artwork::factory()->for($galleryPage)->create();

        $this->get('/gallery')
            ->assertOk()
            ->assertDontSee('Unused Category')
            ->assertDontSee('Draft Only Category');
    }

    public function test_first_thumbnails_load_immediately_and_later_ones_lazily_with_noscript_fallback(): void
    {
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        Artwork::factory()->for($galleryPage)->count(10)->sequence(
            fn ($sequence) => ['created_on' => sprintf('20%02d-01-01', 20 - $sequence->index)],
        )->create();

        $galleryHtml = $this->get('/gallery')->assertOk()->getContent();

        $this->assertSame(1, substr_count($galleryHtml, 'fetchpriority="high"'));
        $this->assertSame(2, substr_count($galleryHtml, 'data-lazy-src='));
        $this->assertSame(2, substr_count($galleryHtml, '<noscript>') - 1, 'One <noscript> per lazy thumbnail, plus the style that hides the placeholders.');
    }

    public function test_year_and_medium_dropdowns_offer_only_used_values_newest_year_first(): void
    {
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        $inkMedium = ArtworkMedium::factory()->create(['name' => ['en' => 'Ink'], 'slug' => 'ink']);
        ArtworkMedium::factory()->create(['name' => ['en' => 'Unused Medium'], 'slug' => 'unused-medium']);
        Artwork::factory()->for($galleryPage)->create(['created_on' => '2015-03-01', 'artwork_medium_id' => $inkMedium->id]);
        Artwork::factory()->for($galleryPage)->create(['created_on' => '2019-07-01']);
        Artwork::factory()->for($galleryPage)->draft()->create(['created_on' => '2022-01-01']);

        $this->get('/gallery')
            ->assertOk()
            ->assertViewHas('yearOptions', [2019, 2015])
            ->assertViewHas('mediumOptions', ['ink' => 'Ink']);
    }

    public function test_artwork_page_renders_details_of_published_artwork(): void
    {
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        Artwork::factory()->for($galleryPage)->create([
            'title' => ['en' => 'Harbour at Night'],
            'slug' => 'harbour-at-night',
            'description' => ['en' => 'Painted on location.'],
            'created_on' => '2019-05-01',
        ]);

        $this->get('/gallery/harbour-at-night')
            ->assertOk()
            ->assertSee('Harbour at Night')
            ->assertSee('Painted on location.')
            ->assertSee('2019');
    }

    public function test_artwork_page_returns_not_found_for_drafts_and_draft_galleries(): void
    {
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        Artwork::factory()->for($galleryPage)->draft()->create(['slug' => 'draft-artwork']);
        $draftGallery = Page::factory()->gallery()->draft()->create(['slug' => 'draft-gallery']);
        Artwork::factory()->for($draftGallery)->create(['slug' => 'in-draft-gallery']);

        $this->get('/gallery/draft-artwork')->assertNotFound();
        $this->get('/draft-gallery/in-draft-gallery')->assertNotFound();
    }

    public function test_previous_and_next_links_stay_within_the_selected_category(): void
    {
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        $portraits = Category::factory()->create(['slug' => 'portraits']);
        $landscapes = Category::factory()->create(['slug' => 'landscapes']);
        Artwork::factory()->for($galleryPage)->create(['slug' => 'portrait-new', 'category_id' => $portraits->id, 'created_on' => '2021-01-01']);
        Artwork::factory()->for($galleryPage)->create(['slug' => 'landscape-middle', 'category_id' => $landscapes->id, 'created_on' => '2020-01-01']);
        Artwork::factory()->for($galleryPage)->create(['slug' => 'portrait-old', 'category_id' => $portraits->id, 'created_on' => '2019-01-01']);

        $this->get('/gallery/portrait-new?category=portraits')
            ->assertOk()
            ->assertSee('/gallery/portrait-old?category=portraits', false)
            ->assertDontSee('/gallery/landscape-middle', false)
            ->assertSee('/gallery?category=portraits', false);

        $this->get('/gallery/portrait-new')
            ->assertOk()
            ->assertSee('/gallery/landscape-middle', false);
    }

    public function test_gallery_renders_responsive_srcset_without_embedded_placeholders_and_artwork_page_has_preview_image(): void
    {
        Storage::fake('public');
        $galleryPage = Page::factory()->gallery()->create(['slug' => 'gallery']);
        $artwork = Artwork::factory()->for($galleryPage)->create(['slug' => 'harbour']);
        $artwork->addMedia(UploadedFile::fake()->image('harbour.jpg', 2400, 1600))
            ->toMediaCollection(Artwork::IMAGE_COLLECTION);

        $galleryResponse = $this->get('/gallery');

        $galleryResponse->assertOk()
            ->assertSee('srcset="', false)
            ->assertSee('sizes="(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw"', false)
            ->assertDontSee('data:image/svg+xml', false)
            ->assertSee('x-ref="slider"', false)
            ->assertSee('data-slide-src="'.$artwork->refresh()->imageUrl(Artwork::LARGE_CONVERSION).'"', false);
        $this->assertMatchesRegularExpression('/data-slide-srcset="[^"]+ \d+w/', $galleryResponse->getContent());

        $this->get('/gallery/harbour')
            ->assertOk()
            // Link previews get the absolute URL of the JPEG share version (many sites do not read AVIF).
            ->assertSee('<meta property="og:image" content="'.url($artwork->refresh()->shareImageUrl()).'" />', false)
            ->assertSee('-share.jpg', false);
    }

    public function test_entry_url_below_a_standard_page_returns_not_found(): void
    {
        Page::factory()->create(['slug' => 'about']);

        $this->get('/about/anything')->assertNotFound();
    }
}
