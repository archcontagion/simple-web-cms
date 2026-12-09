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

class LibraryImageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('library-images.index'))->assertRedirect(route('login'));
        $this->getJson(route('library-images.picker'))->assertUnauthorized();
    }

    public function test_editor_upload_returns_insertable_responsive_image_attributes(): void
    {
        Storage::fake('public');

        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('library-images.store'), [
                'image' => UploadedFile::fake()->image('sunset over hills.jpg', 2400, 1600),
            ]);

        $response->assertCreated()
            ->assertJsonPath('image.name', 'sunset over hills')
            ->assertJsonPath('image.width', 2400)
            ->assertJsonPath('image.height', 1600);

        $image = $response->json('image');
        $this->assertStringStartsWith('/storage/', $image['src']);
        $this->assertStringStartsWith('/storage/', $image['previewUrl']);
        $this->assertMatchesRegularExpression('/^\/storage\/\S+ \d+w/', $image['srcset']);
        $this->assertSame(1, LibraryImage::query()->count());
    }

    public function test_upload_rejects_files_that_are_not_images(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('library-images.store'), [
                'image' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);

        $this->assertDatabaseCount('library_images', 0);
    }

    public function test_picker_lists_library_images_newest_first(): void
    {
        Storage::fake('public');
        $olderImage = $this->libraryImageWithFile('Older', now()->subDay());
        $newerImage = $this->libraryImageWithFile('Newer', now());

        $this->actingAs(User::factory()->create())
            ->getJson(route('library-images.picker'))
            ->assertOk()
            ->assertJsonPath('images.0.id', $newerImage->id)
            ->assertJsonPath('images.1.id', $olderImage->id);
    }

    public function test_overview_shows_where_an_image_is_used(): void
    {
        Storage::fake('public');
        $libraryImage = $this->libraryImageWithFile('Harbour photo');
        Page::factory()->create([
            'title' => ['en' => 'About me'],
            'body' => ['en' => '<p>Hi</p>', 'de' => '<img src="/x.avif" data-library-image="'.$libraryImage->id.'">'],
        ]);
        Post::factory()->create([
            'title' => ['en' => 'Autumn'],
            'body' => ['en' => '<img src="/x.avif" data-library-image="'.$libraryImage->id.'">'],
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('library-images.index'))
            ->assertOk()
            ->assertSee('Harbour photo')
            ->assertSee('Used in 2 places')
            ->assertSee('About me')
            ->assertSee('Autumn');
    }

    public function test_used_image_cannot_be_deleted(): void
    {
        Storage::fake('public');
        $libraryImage = $this->libraryImageWithFile('Harbour photo');
        Page::factory()->create([
            'title' => ['en' => 'About me'],
            'body' => ['en' => '<img src="/x.avif" data-library-image="'.$libraryImage->id.'">'],
        ]);

        $this->actingAs(User::factory()->create())
            ->delete(route('library-images.destroy', $libraryImage))
            ->assertRedirect(route('library-images.index'))
            ->assertSessionHasErrors(['library_image' => '“Harbour photo” is still used in: About me. Remove it there first.']);

        $this->assertModelExists($libraryImage);
    }

    public function test_unused_image_is_deleted_with_its_files(): void
    {
        Storage::fake('public');
        $libraryImage = $this->libraryImageWithFile('Unused');
        $mediaDirectory = (string) $libraryImage->image()?->id;

        $this->actingAs(User::factory()->create())
            ->delete(route('library-images.destroy', $libraryImage))
            ->assertRedirect(route('library-images.index'));

        $this->assertModelMissing($libraryImage);
        Storage::disk('public')->assertMissing($mediaDirectory);
    }

    private function libraryImageWithFile(string $name, mixed $createdAt = null): LibraryImage
    {
        $libraryImage = LibraryImage::factory()->create(['name' => $name, 'created_at' => $createdAt ?? now()]);
        $libraryImage->addMedia(UploadedFile::fake()->image($name.'.jpg', 800, 600))
            ->withCustomProperties(['width' => 800, 'height' => 600])
            ->toMediaCollection(LibraryImage::IMAGE_COLLECTION);

        return $libraryImage;
    }
}
