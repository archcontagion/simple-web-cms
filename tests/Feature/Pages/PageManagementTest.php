<?php

namespace Tests\Feature\Pages;

use App\Enums\PageStatus;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_admin_pages(): void
    {
        $this->get(route('pages.index'))->assertRedirect(route('login'));
        $this->get(route('pages.create'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_cannot_visit_admin_pages(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('pages.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verified_users_can_visit_admin_pages(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->create();

        $this->actingAs($user);

        $this->get(route('pages.index'))->assertOk();
        $this->get(route('pages.create'))->assertOk();
        $this->get(route('pages.edit', $page))->assertOk();
    }

    public function test_verified_users_can_create_a_draft_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('pages.store'), [
                'title' => 'Hello World',
                'slug' => 'hello-world',
                'body' => '<p>Hello body</p>',
                'status' => PageStatus::Draft->value,
                'is_root' => false,
            ])
            ->assertRedirect(route('pages.index'));

        $this->assertDatabaseHas('pages', [
            'title' => 'Hello World',
            'slug' => 'hello-world',
            'body' => '<p>Hello body</p>',
            'status' => PageStatus::Draft->value,
            'published_at' => null,
        ]);
    }

    public function test_verified_users_can_publish_a_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('pages.store'), [
                'title' => 'Published Page',
                'slug' => 'published-page',
                'body' => '<p>Live content</p>',
                'status' => PageStatus::Published->value,
                'is_root' => false,
            ])
            ->assertRedirect(route('pages.index'));

        $page = Page::query()->where('slug', 'published-page')->first();

        $this->assertNotNull($page);
        $this->assertTrue($page->isPublished());
        $this->assertNotNull($page->published_at);
    }

    public function test_verified_users_can_update_a_page(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->create([
            'title' => 'Old Title',
            'slug' => 'old-title',
            'body' => '<p>Old</p>',
        ]);

        $this->actingAs($user)
            ->put(route('pages.update', $page), [
                'title' => 'New Title',
                'slug' => 'new-title',
                'body' => '<p>New body</p>',
                'status' => PageStatus::Published->value,
                'is_root' => false,
            ])
            ->assertRedirect(route('pages.index'));

        $this->assertDatabaseHas('pages', [
            'id' => $page->id,
            'title' => 'New Title',
            'slug' => 'new-title',
            'body' => '<p>New body</p>',
            'status' => PageStatus::Published->value,
        ]);
    }

    public function test_verified_users_can_unpublish_a_page(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->published()->create([
            'slug' => 'was-live',
        ]);

        $this->actingAs($user)
            ->put(route('pages.update', $page), [
                'title' => $page->title,
                'slug' => $page->slug,
                'body' => $page->body,
                'status' => PageStatus::Draft->value,
                'is_root' => false,
            ])
            ->assertRedirect(route('pages.index'));

        $page->refresh();

        $this->assertTrue($page->isDraft());
        $this->assertNull($page->published_at);
    }

    public function test_verified_users_can_delete_a_page(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->create();

        $this->actingAs($user)
            ->delete(route('pages.destroy', $page))
            ->assertRedirect(route('pages.index'));

        $this->assertDatabaseMissing('pages', [
            'id' => $page->id,
        ]);
    }

    public function test_slug_must_be_unique(): void
    {
        $user = User::factory()->create();
        Page::factory()->create(['slug' => 'taken']);

        $this->actingAs($user)
            ->from(route('pages.create'))
            ->post(route('pages.store'), [
                'title' => 'Another Page',
                'slug' => 'taken',
                'body' => '<p>Body</p>',
                'status' => PageStatus::Draft->value,
                'is_root' => false,
            ])
            ->assertRedirect(route('pages.create'))
            ->assertSessionHasErrors(['slug']);
    }

    public function test_published_page_can_be_viewed_by_slug(): void
    {
        $page = Page::factory()->published()->create([
            'title' => 'Public Title',
            'slug' => 'public-title',
            'body' => '<p>Public content</p>',
        ]);

        $this->get(route('pages.show', ['slug' => $page->slug]))
            ->assertOk()
            ->assertSee('Public Title')
            ->assertSee('Public content', false);
    }

    public function test_draft_page_is_not_publicly_viewable(): void
    {
        $page = Page::factory()->draft()->create([
            'slug' => 'secret-draft',
        ]);

        $this->get(route('pages.show', ['slug' => $page->slug]))
            ->assertNotFound();
    }

    public function test_public_page_returns_not_found_for_unknown_slug(): void
    {
        $this->get('/does-not-exist')->assertNotFound();
    }

    public function test_reserved_slugs_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('pages.create'))
            ->post(route('pages.store'), [
                'title' => 'Dashboard Clash',
                'slug' => 'dashboard',
                'body' => '<p>Body</p>',
                'status' => PageStatus::Draft->value,
                'is_root' => false,
            ])
            ->assertRedirect(route('pages.create'))
            ->assertSessionHasErrors(['slug']);
    }

    public function test_public_page_url_is_root_level_slug(): void
    {
        $page = Page::factory()->create([
            'slug' => 'about-us',
        ]);

        $this->assertSame(url('/about-us'), route('pages.show', ['slug' => $page->slug]));
    }

    public function test_published_root_page_is_served_at_home(): void
    {
        $page = Page::factory()->root()->create([
            'title' => 'Welcome Home',
            'slug' => 'welcome',
            'body' => '<p>Root content</p>',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Welcome Home')
            ->assertSee('Root content', false);

        $this->assertSame(route('home'), $page->publicUrl());
    }

    public function test_root_page_slug_redirects_to_home(): void
    {
        $page = Page::factory()->root()->create([
            'slug' => 'welcome',
        ]);

        $this->get(route('pages.show', ['slug' => $page->slug]))
            ->assertRedirect(route('home'));
    }

    public function test_setting_a_new_root_page_unsets_the_previous_one(): void
    {
        $user = User::factory()->create();
        $previousRoot = Page::factory()->root()->create([
            'slug' => 'old-home',
        ]);

        $this->actingAs($user)
            ->post(route('pages.store'), [
                'title' => 'New Home',
                'slug' => 'new-home',
                'body' => '<p>New root</p>',
                'status' => PageStatus::Published->value,
                'is_root' => true,
            ])
            ->assertRedirect(route('pages.index'));

        $previousRoot->refresh();

        $this->assertFalse($previousRoot->is_root);
        $this->assertTrue(Page::query()->where('slug', 'new-home')->first()->is_root);
    }

    public function test_draft_pages_cannot_be_set_as_root(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('pages.create'))
            ->post(route('pages.store'), [
                'title' => 'Draft Root',
                'slug' => 'draft-root',
                'body' => '<p>Nope</p>',
                'status' => PageStatus::Draft->value,
                'is_root' => true,
            ])
            ->assertRedirect(route('pages.create'))
            ->assertSessionHasErrors(['is_root']);
    }

    public function test_home_falls_back_when_no_published_root_exists(): void
    {
        Page::factory()->draft()->create([
            'slug' => 'not-root',
        ]);

        $this->get(route('home'))->assertOk();
    }

    public function test_verified_users_can_create_a_subpage(): void
    {
        $user = User::factory()->create();
        $parent = Page::factory()->published()->create([
            'slug' => 'parent-page',
        ]);

        $this->actingAs($user)
            ->post(route('pages.store'), [
                'title' => 'Child Page',
                'slug' => 'child-page',
                'body' => '<p>Child body</p>',
                'status' => PageStatus::Published->value,
                'parent_id' => $parent->id,
                'is_root' => false,
            ])
            ->assertRedirect(route('pages.index'));

        $this->assertDatabaseHas('pages', [
            'title' => 'Child Page',
            'slug' => 'child-page',
            'parent_id' => $parent->id,
            'is_root' => false,
        ]);
    }

    public function test_create_prefills_parent_from_query_string(): void
    {
        $user = User::factory()->create();
        $parent = Page::factory()->create();

        $this->actingAs($user)
            ->get(route('pages.create', ['parent' => $parent->id]))
            ->assertOk()
            ->assertSee('value="'.$parent->id.'"', false);
    }

    public function test_page_cannot_be_nested_under_its_descendant(): void
    {
        $user = User::factory()->create();
        $parent = Page::factory()->create(['slug' => 'ancestor']);
        $child = Page::factory()->childOf($parent)->create(['slug' => 'descendant']);

        $this->actingAs($user)
            ->from(route('pages.edit', $parent))
            ->put(route('pages.update', $parent), [
                'title' => $parent->title,
                'slug' => $parent->slug,
                'body' => $parent->body,
                'status' => $parent->status->value,
                'parent_id' => $child->id,
                'is_root' => false,
            ])
            ->assertRedirect(route('pages.edit', $parent))
            ->assertSessionHasErrors(['parent_id']);
    }

    public function test_deleting_a_page_cascades_to_subpages(): void
    {
        $user = User::factory()->create();
        $parent = Page::factory()->create(['slug' => 'parent-to-delete']);
        $child = Page::factory()->childOf($parent)->create(['slug' => 'child-to-delete']);

        $this->actingAs($user)
            ->delete(route('pages.destroy', $parent))
            ->assertRedirect(route('pages.index'));

        $this->assertDatabaseMissing('pages', ['id' => $parent->id]);
        $this->assertDatabaseMissing('pages', ['id' => $child->id]);
    }

    public function test_delete_confirmation_lists_subpages_when_present(): void
    {
        $user = User::factory()->create();
        $parent = Page::factory()->create([
            'title' => 'Parent Services',
            'slug' => 'parent-services',
        ]);
        Page::factory()->childOf($parent)->create([
            'title' => 'Child Consulting',
            'slug' => 'child-consulting',
        ]);
        Page::factory()->childOf($parent)->create([
            'title' => 'Child Support',
            'slug' => 'child-support',
        ]);

        $this->actingAs($user)
            ->get(route('pages.index'))
            ->assertOk()
            ->assertSee('Delete page and subpages?')
            ->assertSee('Child Consulting')
            ->assertSee('Child Support')
            ->assertSee('Delete page and subpages');
    }

    public function test_delete_confirmation_omits_subpage_warning_without_children(): void
    {
        $user = User::factory()->create();
        $page = Page::factory()->create([
            'title' => 'Standalone Page',
            'slug' => 'standalone-page',
        ]);

        $response = $this->actingAs($user)
            ->get(route('pages.index'))
            ->assertOk()
            ->assertSee('Standalone Page');

        $response->assertSeeInOrder([
            'data-page-delete-confirm="'.$page->id.'"',
            'Delete page?',
            'Standalone Page',
        ], false);

        preg_match(
            '/data-page-delete-confirm="'.$page->id.'"(.*?)<\/div>/s',
            $response->getContent(),
            $matches,
        );

        $this->assertNotEmpty($matches);
        $this->assertStringNotContainsString('Delete page and subpages?', $matches[1]);
    }

    public function test_subpages_keep_flat_unique_slug_urls(): void
    {
        $parent = Page::factory()->published()->create(['slug' => 'services']);
        $child = Page::factory()->published()->childOf($parent)->create([
            'title' => 'Consulting',
            'slug' => 'consulting',
            'body' => '<p>Consulting body</p>',
        ]);

        $this->get(route('pages.show', ['slug' => $child->slug]))
            ->assertOk()
            ->assertSee('Consulting')
            ->assertSee('Consulting body', false);
    }
}
