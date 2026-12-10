<?php

namespace Tests\Feature;

use App\Models\LibraryImage;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The optional "Search & sharing" settings of pages and posts: SEO title, meta
 * description, share image and noindex.
 */
class SearchAndSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_settings_use_the_automatic_values(): void
    {
        // Independent of a default image configured in the local .env.
        config(['cms.default_share_image' => null]);

        Page::factory()->create([
            'title' => ['en' => 'About me'],
            'slug' => 'about',
            'body' => ['en' => '<p>I paint harbours.</p>'],
        ]);

        $this->get('/about')
            ->assertOk()
            ->assertSee('About me - '.config('app.name'), false)
            ->assertSee('<meta name="description" content="I paint harbours." />', false)
            ->assertSee('<meta property="og:title" content="About me" />', false)
            ->assertDontSee('og:image', false)
            ->assertDontSee('name="robots"', false);
    }

    public function test_settings_of_a_published_page_go_live_when_published(): void
    {
        Storage::fake('public');
        $shareImage = $this->libraryImageWithFile('Harbour at dusk');
        $page = Page::factory()->published()->create([
            'title' => ['en' => 'About me'],
            'slug' => 'about',
            'body' => ['en' => '<p>I paint harbours.</p>'],
        ]);
        $editor = User::factory()->create();

        $this->actingAs($editor)
            ->put(route('pages.update', $page), [
                'title' => ['en' => 'About me'],
                'slug' => 'about',
                'body' => ['en' => '<p>I paint harbours.</p>'],
                'seo_title' => ['en' => 'About the painter Jane Doe'],
                'meta_description' => ['en' => 'Jane Doe paints harbours in oil.'],
                'share_image_id' => $shareImage->id,
                'noindex' => '1',
            ])
            ->assertSessionHasNoErrors();

        // Saved as pending changes: visitors still see the automatic values.
        $this->get('/about')
            ->assertDontSee('About the painter Jane Doe')
            ->assertDontSee('name="robots"', false);

        $this->actingAs($editor)->post(route('pages.publish', $page))->assertSessionHasNoErrors();

        $this->get('/about')
            ->assertOk()
            ->assertSee('About the painter Jane Doe - '.config('app.name'), false)
            ->assertSee('<meta property="og:title" content="About the painter Jane Doe" />', false)
            ->assertSee('<meta name="description" content="Jane Doe paints harbours in oil." />', false)
            ->assertSee('<meta property="og:image" content="'.url($shareImage->shareImageUrl()).'" />', false)
            ->assertSee('<meta name="robots" content="noindex" />', false);
    }

    public function test_texts_do_not_fall_back_to_the_primary_language(): void
    {
        Page::factory()->create([
            'title' => ['en' => 'About me', 'de' => 'Über mich'],
            'slug' => 'about',
            'body' => ['en' => '<p>I paint harbours.</p>', 'de' => '<p>Ich male Häfen.</p>'],
            'seo_title' => ['en' => 'About the painter'],
            'meta_description' => ['en' => 'English summary.'],
        ]);

        $this->get('/de/about')
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Über mich" />', false)
            ->assertSee('<meta name="description" content="Ich male Häfen." />', false)
            ->assertDontSee('About the painter')
            ->assertDontSee('English summary.');
    }

    public function test_share_image_replaces_the_automatic_gallery_image(): void
    {
        Storage::fake('public');
        $shareImage = $this->libraryImageWithFile('Studio');
        Page::factory()->gallery()->create(['slug' => 'gallery', 'share_image_id' => $shareImage->id]);

        $this->get('/gallery')
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.url($shareImage->shareImageUrl()).'" />', false);
    }

    public function test_pages_without_an_image_use_the_default_share_image(): void
    {
        config(['cms.default_share_image' => 'images/share.jpg']);
        Page::factory()->create(['slug' => 'about']);

        $this->get('/about')
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.url('images/share.jpg').'" />', false);
    }

    public function test_hidden_pages_and_posts_are_left_out_of_the_sitemap(): void
    {
        Page::factory()->create(['slug' => 'imprint', 'noindex' => true]);
        Page::factory()->create(['slug' => 'about']);
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        Post::factory()->for($blogPage)->create(['slug' => 'draft-thoughts', 'noindex' => true]);
        Post::factory()->for($blogPage)->create(['slug' => 'autumn']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(url('/about'))
            ->assertSee(url('/poems/autumn'))
            ->assertDontSee('imprint')
            ->assertDontSee('draft-thoughts');
    }

    public function test_hidden_start_page_leaves_the_home_page_out_of_the_sitemap(): void
    {
        Page::factory()->root()->create(['slug' => 'welcome', 'noindex' => true]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('<loc>'.url('/').'</loc>', false);
    }

    public function test_post_settings_are_shown_on_the_post_page(): void
    {
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        Post::factory()->for($blogPage)->create([
            'slug' => 'autumn',
            'seo_title' => ['en' => 'Autumn – a poem'],
            'noindex' => true,
        ]);

        $this->get('/poems/autumn')
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Autumn – a poem" />', false)
            ->assertSee('<meta name="robots" content="noindex" />', false);
    }

    public function test_saving_a_post_stores_its_settings(): void
    {
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        $post = Post::factory()->for($blogPage)->draft()->create(['slug' => 'autumn']);

        $this->actingAs(User::factory()->create())
            ->put(route('pages.posts.update', [$blogPage, $post]), [
                'title' => ['en' => 'Autumn'],
                'slug' => 'autumn',
                'body' => ['en' => '<p>Leaves.</p>'],
                'meta_description' => ['en' => '  A short poem about leaves.  '],
                'noindex' => '1',
            ])
            ->assertSessionHasNoErrors();

        $post->refresh();
        $this->assertSame('A short poem about leaves.', $post->getTranslation('meta_description', 'en'));
        $this->assertTrue($post->noindex);
    }

    public function test_share_image_must_be_a_library_image(): void
    {
        $page = Page::factory()->create(['slug' => 'about']);

        $this->actingAs(User::factory()->create())
            ->put(route('pages.update', $page), [
                'title' => ['en' => 'About'],
                'slug' => 'about',
                'body' => ['en' => '<p>Text</p>'],
                'share_image_id' => 999,
            ])
            ->assertSessionHasErrors('share_image_id');
    }

    public function test_edit_form_shows_the_section_with_the_chosen_image(): void
    {
        Storage::fake('public');
        $shareImage = $this->libraryImageWithFile('Harbour at dusk');
        $page = Page::factory()->create(['share_image_id' => $shareImage->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('pages.edit', $page))
            ->assertOk()
            ->assertSee('Search &amp; sharing', false)
            ->assertSee('Harbour at dusk')
            ->assertSee('name="noindex"', false);
    }

    public function test_library_image_used_as_share_image_cannot_be_deleted(): void
    {
        Storage::fake('public');
        $shareImage = $this->libraryImageWithFile('Harbour at dusk');
        Page::factory()->create(['title' => ['en' => 'About'], 'share_image_id' => $shareImage->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('library-images.destroy', $shareImage))
            ->assertSessionHasErrors('library_image');

        $this->assertModelExists($shareImage);
    }

    private function libraryImageWithFile(string $name): LibraryImage
    {
        $libraryImage = LibraryImage::factory()->create(['name' => $name]);
        $libraryImage->addMedia(UploadedFile::fake()->image('image.jpg', 1600, 1000))
            ->toMediaCollection(LibraryImage::IMAGE_COLLECTION);

        return $libraryImage->refresh();
    }
}
