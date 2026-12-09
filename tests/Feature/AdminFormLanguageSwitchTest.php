<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFormLanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_form_renders_both_languages_behind_a_switch_starting_with_the_primary_language(): void
    {
        $page = Page::factory()->create(['title' => ['en' => 'About me', 'de' => 'Über mich']]);

        $response = $this->actingAs(User::factory()->create())->get(route('pages.edit', $page));

        $response->assertOk()
            ->assertSee('Editing language')
            ->assertSee('x-init="$store.editorLanguage.select(\'en\')"', false)
            ->assertSee('name="title[en]"', false)
            ->assertSee('name="title[de]"', false)
            ->assertSee('value="Über mich"', false);

        $this->assertMatchesRegularExpression('/x-show="\\$store\.editorLanguage\.isShown\(\'de\'\)"\s+x-cloak/', $response->getContent());
    }

    public function test_form_opens_in_the_language_that_has_a_validation_error(): void
    {
        $page = Page::factory()->create(['slug' => 'about']);

        $response = $this->actingAs(User::factory()->create())
            ->from(route('pages.edit', $page))
            ->followingRedirects()
            ->put(route('pages.update', $page), [
                'title' => ['en' => 'About', 'de' => str_repeat('x', 300)],
                'slug' => 'about',
                'body' => ['en' => '<p>Text</p>'],
            ]);

        $response->assertOk()
            ->assertSee('x-init="$store.editorLanguage.select(\'de\')"', false)
            ->assertSee('This language has errors');
    }

    public function test_admin_forms_are_guarded_against_leaving_with_unsaved_changes(): void
    {
        $page = Page::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('pages.edit', $page))
            ->assertOk()
            ->assertSee('<form id="page-form" method="POST" data-unsaved-changes-guard', false)
            ->assertSee('data-unsaved-changes-modal', false)
            ->assertSee('Leave without saving');
    }
}
