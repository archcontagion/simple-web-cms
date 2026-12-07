<?php

namespace Tests\Feature\Gallery;

use App\Enums\PageStatus;
use App\Models\Artwork;
use App\Models\Category;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArtworkManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $galleryPage = Page::factory()->gallery()->create();

        $this->get(route('pages.artworks.index', $galleryPage))->assertRedirect(route('login'));
    }

    public function test_artwork_admin_returns_not_found_for_standard_pages(): void
    {
        $standardPage = Page::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('pages.artworks.index', $standardPage))
            ->assertNotFound();
    }

    public function test_upload_creates_artwork_with_proportional_thumbnail_and_large_versions(): void
    {
        Storage::fake('public');
        $galleryPage = Page::factory()->gallery()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('pages.artworks.store', $galleryPage), [
                'title' => ['en' => 'Harbour at Night', 'de' => 'Hafen bei Nacht'],
                'slug' => 'harbour-at-night',
                'description' => ['en' => 'Oil on canvas.'],
                'category_id' => $category->id,
                'created_on' => '2019-05-01',
                'status' => PageStatus::Published->value,
                'image' => UploadedFile::fake()->image('harbour.jpg', 2400, 1200),
            ]);

        $response->assertRedirect(route('pages.artworks.index', $galleryPage));

        $artwork = Artwork::query()->where('slug', 'harbour-at-night')->firstOrFail();
        $this->assertSame(['en' => 'Harbour at Night', 'de' => 'Hafen bei Nacht'], $artwork->getTranslations('title'));
        $this->assertSame($category->id, $artwork->category_id);
        $this->assertNotNull($artwork->published_at);
        $this->assertSame('2400 / 1200', $artwork->imageAspectRatio());

        $image = $artwork->image();
        $this->assertNotNull($image);
        $this->assertNotSame('', $artwork->imageSrcset(Artwork::THUMBNAIL_CONVERSION));
        $this->assertStringEndsWith('.avif', $image->getPath(Artwork::THUMBNAIL_CONVERSION));
        $this->assertStringEndsWith('.avif', $image->getPath(Artwork::LARGE_CONVERSION));
        $this->assertSame('image/avif', mime_content_type($image->getPath(Artwork::LARGE_CONVERSION)));
        $this->assertStringContainsString('.avif', $artwork->imageSrcset(Artwork::THUMBNAIL_CONVERSION));
        $this->assertSame([480, 240], array_slice(getimagesize($image->getPath(Artwork::THUMBNAIL_CONVERSION)), 0, 2));
        $this->assertSame([1600, 800], array_slice(getimagesize($image->getPath(Artwork::LARGE_CONVERSION)), 0, 2));
    }

    public function test_upload_does_not_enlarge_small_images(): void
    {
        Storage::fake('public');
        $galleryPage = Page::factory()->gallery()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('pages.artworks.store', $galleryPage), [
                'title' => ['en' => 'Sketch'],
                'slug' => 'sketch',
                'status' => PageStatus::Draft->value,
                'image' => UploadedFile::fake()->image('sketch.png', 300, 400),
            ])
            ->assertSessionHasNoErrors();

        $image = Artwork::query()->where('slug', 'sketch')->firstOrFail()->image();
        $this->assertSame([300, 400], array_slice(getimagesize($image->getPath(Artwork::THUMBNAIL_CONVERSION)), 0, 2));
    }

    public function test_create_rejects_missing_image_and_missing_primary_title(): void
    {
        $galleryPage = Page::factory()->gallery()->create();

        $response = $this->actingAs(User::factory()->create())
            ->post(route('pages.artworks.store', $galleryPage), [
                'title' => ['de' => 'Nur Deutsch'],
                'slug' => 'no-image',
                'status' => PageStatus::Draft->value,
            ]);

        $response->assertSessionHasErrors(['image', 'title.en']);
        $this->assertDatabaseCount('artworks', 0);
    }

    public function test_create_rejects_slug_already_used_in_the_same_gallery(): void
    {
        $existingArtwork = Artwork::factory()->create(['slug' => 'taken']);

        $this->actingAs(User::factory()->create())
            ->post(route('pages.artworks.store', $existingArtwork->page), [
                'title' => ['en' => 'Duplicate'],
                'slug' => 'taken',
                'status' => PageStatus::Draft->value,
                'image' => UploadedFile::fake()->image('duplicate.jpg'),
            ])
            ->assertSessionHasErrors(['slug']);
    }

    public function test_update_without_image_keeps_the_current_image(): void
    {
        Storage::fake('public');
        $artwork = Artwork::factory()->create(['slug' => 'keeps-image']);
        $artwork->addMedia(UploadedFile::fake()->image('original.jpg', 800, 600))
            ->toMediaCollection(Artwork::IMAGE_COLLECTION);
        $originalImageId = $artwork->image()->id;

        $this->actingAs(User::factory()->create())
            ->put(route('pages.artworks.update', [$artwork->page, $artwork]), [
                'title' => ['en' => 'Renamed'],
                'slug' => 'keeps-image',
                'status' => PageStatus::Published->value,
            ])
            ->assertSessionHasNoErrors();

        $artwork->refresh();
        $this->assertSame('Renamed', $artwork->title);
        $this->assertSame($originalImageId, $artwork->image()->id);
    }

    public function test_edit_returns_not_found_for_artwork_of_another_gallery(): void
    {
        $galleryPage = Page::factory()->gallery()->create();
        $artworkOfOtherGallery = Artwork::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('pages.artworks.edit', [$galleryPage, $artworkOfOtherGallery]))
            ->assertNotFound();
    }

    public function test_deleting_an_artwork_removes_its_image_files(): void
    {
        Storage::fake('public');
        $artwork = Artwork::factory()->create();
        $artwork->addMedia(UploadedFile::fake()->image('to-delete.jpg', 600, 600))
            ->toMediaCollection(Artwork::IMAGE_COLLECTION);
        $imageDirectory = (string) $artwork->image()->id;

        $this->actingAs(User::factory()->create())
            ->delete(route('pages.artworks.destroy', [$artwork->page, $artwork]))
            ->assertRedirect(route('pages.artworks.index', $artwork->page));

        $this->assertModelMissing($artwork);
        Storage::disk('public')->assertMissing($imageDirectory);
    }

    public function test_deleting_a_gallery_page_removes_artwork_image_files(): void
    {
        Storage::fake('public');
        $artwork = Artwork::factory()->create();
        $artwork->addMedia(UploadedFile::fake()->image('gallery-item.jpg', 600, 600))
            ->toMediaCollection(Artwork::IMAGE_COLLECTION);
        $imageDirectory = (string) $artwork->image()->id;

        $this->actingAs(User::factory()->create())
            ->delete(route('pages.destroy', $artwork->page))
            ->assertRedirect(route('pages.index'));

        $this->assertModelMissing($artwork);
        $this->assertDatabaseCount('media', 0);
        Storage::disk('public')->assertMissing($imageDirectory);
    }

    public function test_page_type_cannot_change_while_gallery_has_artworks(): void
    {
        $artwork = Artwork::factory()->create();
        $galleryPage = $artwork->page;

        $this->actingAs(User::factory()->create())
            ->put(route('pages.update', $galleryPage), [
                'title' => ['en' => $galleryPage->title],
                'slug' => $galleryPage->slug,
                'type' => 'standard',
                'body' => ['en' => '<p>Now a text page</p>'],
                'status' => PageStatus::Published->value,
                'is_root' => false,
            ])
            ->assertSessionHasErrors(['type' => 'The page type cannot be changed while the page has artworks or posts.']);
    }
}
