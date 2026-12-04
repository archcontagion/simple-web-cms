<?php

namespace Tests\Feature\Gallery;

use App\Models\Artwork;
use App\Models\ArtworkMedium;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterOptionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_users_can_create_a_translated_category(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('categories.store'), [
                'name' => ['en' => 'Portraits', 'de' => 'Porträts'],
                'slug' => 'portraits',
                'sort_order' => 2,
            ])
            ->assertRedirect(route('categories.index'));

        $category = Category::query()->where('slug', 'portraits')->firstOrFail();
        $this->assertSame(['en' => 'Portraits', 'de' => 'Porträts'], $category->getTranslations('name'));
        $this->assertSame(2, $category->sort_order);
    }

    public function test_verified_users_can_update_an_artwork_medium(): void
    {
        $artworkMedium = ArtworkMedium::factory()->create(['slug' => 'ink']);

        $this->actingAs(User::factory()->create())
            ->put(route('artwork-mediums.update', $artworkMedium->id), [
                'name' => ['en' => 'Ink and wash'],
                'slug' => 'ink-and-wash',
            ])
            ->assertRedirect(route('artwork-mediums.index'));

        $artworkMedium->refresh();
        $this->assertSame('ink-and-wash', $artworkMedium->slug);
        $this->assertSame(['en' => 'Ink and wash'], $artworkMedium->getTranslations('name'));
    }

    public function test_slug_must_be_unique_per_filter_option_type(): void
    {
        Category::factory()->create(['slug' => 'shared-slug']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('categories.store'), ['name' => ['en' => 'Duplicate'], 'slug' => 'shared-slug'])
            ->assertSessionHasErrors(['slug']);

        $this->actingAs($user)
            ->post(route('artwork-mediums.store'), ['name' => ['en' => 'Allowed'], 'slug' => 'shared-slug'])
            ->assertSessionHasNoErrors();
    }

    public function test_deleting_a_category_keeps_its_artworks(): void
    {
        $category = Category::factory()->create();
        $artwork = Artwork::factory()->create(['category_id' => $category->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('categories.destroy', $category->id))
            ->assertRedirect(route('categories.index'));

        $this->assertModelMissing($category);
        $this->assertNull($artwork->refresh()->category_id);
    }
}
