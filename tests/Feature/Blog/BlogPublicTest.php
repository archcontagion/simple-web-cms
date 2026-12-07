<?php

namespace Tests\Feature\Blog;

use App\Models\Page;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_page_lists_published_posts_newest_first(): void
    {
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        Post::factory()->for($blogPage)->create(['title' => ['en' => 'Older Poem'], 'published_at' => '2020-01-01 10:00:00']);
        Post::factory()->for($blogPage)->create(['title' => ['en' => 'Newer Poem'], 'published_at' => '2022-01-01 10:00:00']);
        Post::factory()->for($blogPage)->draft()->create(['title' => ['en' => 'Unfinished Poem']]);

        $this->get('/poems')
            ->assertOk()
            ->assertSeeInOrder(['Newer Poem', 'Older Poem'])
            ->assertDontSee('Unfinished Poem');
    }

    public function test_contents_link_to_post_anchors_on_the_list_page_that_shows_them(): void
    {
        config(['cms.posts_per_page' => 2]);
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        Post::factory()->for($blogPage)->create(['title' => ['en' => 'Third Poem'], 'slug' => 'third', 'published_at' => '2020-01-01 10:00:00']);
        Post::factory()->for($blogPage)->create(['title' => ['en' => 'Second Poem'], 'slug' => 'second', 'published_at' => '2021-01-01 10:00:00']);
        Post::factory()->for($blogPage)->create(['title' => ['en' => 'First Poem'], 'slug' => 'first', 'published_at' => '2022-01-01 10:00:00']);
        Post::factory()->for($blogPage)->draft()->create(['title' => ['en' => 'Unfinished Poem'], 'slug' => 'unfinished']);

        // Page 1 shows "first" and "second"; "third" is on page 2.
        $this->get('/poems')
            ->assertOk()
            ->assertSee('href="#post-first"', false)
            ->assertSee('href="#post-second"', false)
            ->assertSee('href="'.url('/poems').'?page=2#post-third"', false)
            ->assertSee('id="post-first"', false)
            ->assertDontSee('post-unfinished');

        $this->get('/poems?page=2')
            ->assertOk()
            ->assertSee('href="'.url('/poems').'#post-first"', false)
            ->assertSee('href="#post-third"', false)
            ->assertSee('id="post-third"', false);
    }

    public function test_post_page_links_to_newer_and_older_posts(): void
    {
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        Post::factory()->for($blogPage)->create(['title' => ['en' => 'First'], 'slug' => 'first', 'published_at' => '2020-01-01 10:00:00']);
        Post::factory()->for($blogPage)->create(['title' => ['en' => 'Second'], 'slug' => 'second', 'published_at' => '2021-01-01 10:00:00']);
        Post::factory()->for($blogPage)->create(['title' => ['en' => 'Third'], 'slug' => 'third', 'published_at' => '2022-01-01 10:00:00']);

        $this->get('/poems/second')
            ->assertOk()
            ->assertSee('/poems/third', false)
            ->assertSee('/poems/first', false);
    }

    public function test_draft_post_returns_not_found(): void
    {
        $blogPage = Page::factory()->blog()->create(['slug' => 'poems']);
        Post::factory()->for($blogPage)->draft()->create(['slug' => 'secret']);

        $this->get('/poems/secret')->assertNotFound();
    }
}
