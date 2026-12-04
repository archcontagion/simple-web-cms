<?php

namespace Tests\Feature\Blog;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_admin_returns_not_found_for_standard_pages(): void
    {
        $standardPage = Page::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('pages.posts.index', $standardPage))
            ->assertNotFound();
    }

    public function test_verified_users_can_publish_a_translated_post_with_sanitized_body(): void
    {
        $blogPage = Page::factory()->blog()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('pages.posts.store', $blogPage), [
                'title' => ['en' => 'Autumn', 'de' => 'Herbst'],
                'slug' => 'autumn',
                'body' => ['en' => '<p onclick="alert(1)">Leaves fall</p><script>alert(1)</script>', 'de' => '<p>Blätter fallen</p>'],
                'status' => PageStatus::Published->value,
            ])
            ->assertRedirect(route('pages.posts.index', $blogPage));

        $post = Post::query()->where('slug', 'autumn')->firstOrFail();
        $this->assertSame(['en' => 'Autumn', 'de' => 'Herbst'], $post->getTranslations('title'));
        $this->assertStringNotContainsString('onclick', $post->getTranslation('body', 'en'));
        $this->assertStringNotContainsString('<script', $post->getTranslation('body', 'en'));
        $this->assertNotNull($post->published_at);
    }

    public function test_entered_publication_date_is_kept(): void
    {
        $blogPage = Page::factory()->blog()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('pages.posts.store', $blogPage), [
                'title' => ['en' => 'Old Poem'],
                'slug' => 'old-poem',
                'body' => ['en' => '<p>Verse</p>'],
                'status' => PageStatus::Draft->value,
                'published_at' => '2009-06-15 12:00',
            ])
            ->assertSessionHasNoErrors();

        $post = Post::query()->where('slug', 'old-poem')->firstOrFail();
        $this->assertSame('2009-06-15 12:00:00', $post->published_at?->toDateTimeString());
    }

    public function test_create_rejects_missing_primary_language_body(): void
    {
        $blogPage = Page::factory()->blog()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('pages.posts.store', $blogPage), [
                'title' => ['en' => 'Empty'],
                'slug' => 'empty',
                'body' => ['de' => '<p>Nur Deutsch</p>'],
                'status' => PageStatus::Draft->value,
            ])
            ->assertSessionHasErrors(['body.en']);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_edit_returns_not_found_for_post_of_another_blog(): void
    {
        $blogPage = Page::factory()->blog()->create();
        $postOfOtherBlog = Post::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('pages.posts.edit', [$blogPage, $postOfOtherBlog]))
            ->assertNotFound();
    }
}
