<?php

namespace Tests\Feature;

use App\Enums\PublicationState;
use App\Models\Artwork;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublishingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_published_page_keeps_the_live_version_and_marks_it_modified(): void
    {
        $page = Page::factory()->published()->create([
            'title' => ['en' => 'Live title'],
            'slug' => 'about',
            'body' => ['en' => '<p>Live text</p>'],
        ]);

        $this->actingAs(User::factory()->create())
            ->put(route('pages.update', $page), [
                'title' => ['en' => 'Draft title', 'de' => 'Entwurf'],
                'slug' => 'about',
                'body' => ['en' => '<p>Live text</p>'],
            ])
            ->assertRedirect(route('pages.index'))
            ->assertSessionHas('status', 'Changes saved. They go live when you publish them.');

        $page->refresh();
        $this->assertSame(PublicationState::Modified, $page->publicationState());
        $this->assertSame('Live title', $page->title);
        $this->assertSame(
            [['attribute' => 'title', 'locale' => 'de'], ['attribute' => 'title', 'locale' => 'en']],
            $page->changedAttributes(),
        );
        $this->get('/about')->assertOk()->assertSee('Live title')->assertDontSee('Draft title');
    }

    public function test_edit_form_shows_the_unpublished_changes_and_lists_changed_fields(): void
    {
        $page = Page::factory()->published()->create(['title' => ['en' => 'Live title'], 'slug' => 'about']);
        $page->saveEdits(['title' => ['en' => 'Draft title'], 'slug' => 'about-me']);
        $page->save();

        $this->actingAs(User::factory()->create())
            ->get(route('pages.edit', $page))
            ->assertOk()
            ->assertSee('value="Draft title"', false)
            ->assertSee('Unpublished changes:')
            ->assertSee('Title (EN), Slug')
            ->assertSee('Publish changes')
            ->assertSee('Discard changes');
    }

    public function test_saving_back_to_the_live_values_clears_the_modified_state(): void
    {
        $page = Page::factory()->published()->create(['title' => ['en' => 'Live title'], 'slug' => 'about', 'body' => ['en' => '<p>Text</p>']]);
        $page->saveEdits(['title' => ['en' => 'Draft title']]);
        $page->save();

        $this->actingAs(User::factory()->create())
            ->put(route('pages.update', $page), [
                'title' => ['en' => 'Live title'],
                'slug' => 'about',
                'body' => ['en' => '<p>Text</p>'],
            ]);

        $this->assertSame(PublicationState::Published, $page->refresh()->publicationState());
    }

    public function test_publishing_copies_the_changes_live(): void
    {
        $page = Page::factory()->published()->create(['title' => ['en' => 'Live title'], 'slug' => 'about']);
        $page->saveEdits(['title' => ['en' => 'New title'], 'slug' => 'about-me']);
        $page->save();

        $this->actingAs(User::factory()->create())
            ->from(route('pages.edit', $page))
            ->post(route('pages.publish', $page))
            ->assertRedirect(route('pages.edit', $page));

        $page->refresh();
        $this->assertSame(PublicationState::Published, $page->publicationState());
        $this->assertSame('New title', $page->title);
        $this->get('/about-me')->assertOk()->assertSee('New title');
        $this->get('/about')->assertNotFound();
    }

    public function test_publishing_is_refused_when_another_page_took_the_new_slug_meanwhile(): void
    {
        $page = Page::factory()->published()->create(['slug' => 'about']);
        $page->saveEdits(['slug' => 'contact']);
        $page->save();
        Page::factory()->create(['slug' => 'contact']);

        $this->actingAs(User::factory()->create())
            ->from(route('pages.edit', $page))
            ->post(route('pages.publish', $page))
            ->assertSessionHasErrors(['publication']);

        $this->assertSame('about', $page->refresh()->slug);
        $this->assertSame(PublicationState::Modified, $page->publicationState());
    }

    public function test_discarding_returns_to_the_live_version(): void
    {
        $page = Page::factory()->published()->create(['title' => ['en' => 'Live title']]);
        $page->saveEdits(['title' => ['en' => 'Draft title']]);
        $page->save();

        $this->actingAs(User::factory()->create())
            ->from(route('pages.edit', $page))
            ->delete(route('pages.discard-changes', $page))
            ->assertRedirect(route('pages.edit', $page));

        $page->refresh();
        $this->assertSame(PublicationState::Published, $page->publicationState());
        $this->assertSame('Live title', $page->withPendingChangesApplied()->title);
    }

    public function test_unpublishing_keeps_the_latest_edits_in_the_draft(): void
    {
        $page = Page::factory()->published()->create(['title' => ['en' => 'Live title']]);
        $page->saveEdits(['title' => ['en' => 'Edited title']]);
        $page->save();

        $this->actingAs(User::factory()->create())->post(route('pages.unpublish', $page));

        $page->refresh();
        $this->assertSame(PublicationState::Draft, $page->publicationState());
        $this->assertSame('Edited title', $page->title);
        $this->assertNull($page->pending_changes);
    }

    public function test_saving_a_draft_changes_it_directly(): void
    {
        $page = Page::factory()->draft()->create(['title' => ['en' => 'Old'], 'slug' => 'notes', 'body' => ['en' => '<p>x</p>']]);

        $this->actingAs(User::factory()->create())
            ->put(route('pages.update', $page), [
                'title' => ['en' => 'New'],
                'slug' => 'notes',
                'body' => ['en' => '<p>x</p>'],
            ]);

        $page->refresh();
        $this->assertSame('New', $page->title);
        $this->assertSame(PublicationState::Draft, $page->publicationState());
    }

    public function test_preview_shows_unpublished_changes_to_logged_in_users_only(): void
    {
        $page = Page::factory()->published()->create(['title' => ['en' => 'Live title', 'de' => 'Live Titel']]);
        $page->saveEdits(['title' => ['en' => 'Draft title', 'de' => 'Entwurfstitel']]);
        $page->save();

        $this->get(route('pages.preview', $page))->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('pages.preview', $page))
            ->assertOk()
            ->assertSee('Preview of unpublished changes')
            ->assertSee('Draft title')
            ->assertSee('<meta name="robots" content="noindex, nofollow" />', false);

        $this->actingAs($user)
            ->get(route('pages.preview', ['page' => $page, 'locale' => 'de']))
            ->assertOk()
            ->assertSee('Entwurfstitel');
    }

    public function test_saving_a_published_post_keeps_it_live_until_published(): void
    {
        $post = Post::factory()->create(['title' => ['en' => 'Live poem'], 'slug' => 'poem', 'body' => ['en' => '<p>Verse</p>']]);

        $this->actingAs(User::factory()->create())
            ->put(route('pages.posts.update', [$post->page, $post]), [
                'title' => ['en' => 'Revised poem'],
                'slug' => 'poem',
                'body' => ['en' => '<p>Verse</p>'],
                'published_at' => $post->published_at?->toDateTimeString(),
            ]);

        $post->refresh();
        $this->assertSame('Live poem', $post->title);
        $this->assertSame(PublicationState::Modified, $post->publicationState());

        $this->actingAs(User::factory()->create())->post(route('pages.posts.publish', [$post->page, $post]));
        $this->assertSame('Revised poem', $post->refresh()->title);
    }

    public function test_new_image_of_a_published_artwork_waits_for_publishing(): void
    {
        Storage::fake('public');
        $artwork = Artwork::factory()->create(['slug' => 'harbour']);
        $artwork->addMedia(UploadedFile::fake()->image('old.jpg', 800, 600))->toMediaCollection(Artwork::IMAGE_COLLECTION);
        $liveImageId = $artwork->image()?->id;
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('pages.artworks.update', [$artwork->page, $artwork]), [
                'title' => ['en' => $artwork->title],
                'slug' => 'harbour',
                'created_on' => $artwork->created_on?->toDateString(),
                'description' => $artwork->getTranslations('description'),
                'image' => UploadedFile::fake()->image('new.jpg', 600, 900),
            ]);

        $artwork->refresh();
        $this->assertSame($liveImageId, $artwork->image()?->id);
        $this->assertSame(PublicationState::Modified, $artwork->publicationState());
        $this->assertSame([['attribute' => 'image', 'locale' => null]], $artwork->changedAttributes());
        $pendingImageId = $artwork->pendingImage()?->id;

        $this->actingAs($user)->post(route('pages.artworks.publish', [$artwork->page, $artwork]));

        $artwork->refresh();
        $this->assertSame($pendingImageId, $artwork->image()?->id);
        $this->assertNull($artwork->pendingImage());
        $this->assertDatabaseMissing('media', ['id' => $liveImageId]);
    }

    public function test_discarding_an_artwork_removes_the_waiting_image(): void
    {
        Storage::fake('public');
        $artwork = Artwork::factory()->create();
        $artwork->addMedia(UploadedFile::fake()->image('waiting.jpg', 600, 600))->toMediaCollection(Artwork::PENDING_IMAGE_COLLECTION);

        $this->actingAs(User::factory()->create())
            ->delete(route('pages.artworks.discard-changes', [$artwork->page, $artwork]));

        $this->assertNull($artwork->refresh()->pendingImage());
        $this->assertSame(PublicationState::Published, $artwork->publicationState());
    }

    public function test_saving_the_navigation_stores_a_draft_that_visitors_do_not_see(): void
    {
        $aboutPage = Page::factory()->create(['title' => ['en' => 'About'], 'slug' => 'about']);
        $navigation = json_encode([[
            'title' => ['en' => 'Shop'], 'link_type' => 'url', 'page_id' => null, 'url' => 'https://shop.example.com', 'is_visible' => true, 'children' => [],
        ]]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('navigation.update', 'header'), ['menu_location' => 'header', 'navigation' => $navigation])
            ->assertSessionHas('status', 'Header navigation saved. Visitors see the changes once you publish them.');

        $this->assertSame(0, NavigationItem::query()->count());
        $this->actingAs($user)->get(route('dashboard'))->assertSee('Added: Shop');

        auth()->logout();
        $this->get('/about')->assertOk()->assertDontSee('shop.example.com');

        $this->actingAs($user)
            ->get('/about?navigation-preview=1')
            ->assertOk()
            ->assertSee('Preview of the unpublished navigation')
            ->assertSee('shop.example.com');

        $this->actingAs($user)->post(route('navigation.publish', 'header'));

        $this->assertSame(1, NavigationItem::query()->count());
        $this->get('/about')->assertSee('shop.example.com');
        $this->assertModelExists($aboutPage);
    }
}
