<?php

namespace Tests\Feature;

use App\Models\Artwork;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoGroup;
use DOMDocument;
use DOMXPath;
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

    /**
     * Alpine only evaluates x-show inside an x-data component; outside one, the hidden
     * language stays hidden for good and the switch has no effect.
     */
    public function test_every_language_field_of_every_admin_form_is_inside_an_alpine_component(): void
    {
        $standardPage = Page::factory()->create();
        $gallery = Page::factory()->gallery()->create();
        $blog = Page::factory()->blog()->create();
        $videoGallery = Page::factory()->videoGallery()->create();
        $videoGroup = VideoGroup::factory()->for($videoGallery)->create();
        $video = Video::factory()->for($videoGallery)->create();

        $adminFormUrls = [
            route('pages.create'),
            route('pages.edit', $standardPage),
            route('pages.artworks.create', $gallery),
            route('pages.artworks.edit', [$gallery, Artwork::factory()->for($gallery)->create()]),
            route('pages.posts.create', $blog),
            route('pages.posts.edit', [$blog, Post::factory()->for($blog)->create()]),
            route('categories.create'),
            route('artwork-mediums.create'),
            route('pages.videos.create', $videoGallery),
            route('pages.videos.edit', [$videoGallery, $video]),
            route('pages.video-groups.create', $videoGallery),
            route('pages.video-groups.edit', [$videoGallery, $videoGroup]),
        ];

        $this->actingAs(User::factory()->create());

        foreach ($adminFormUrls as $adminFormUrl) {
            $document = new DOMDocument;
            libxml_use_internal_errors(true);
            $document->loadHTML((string) $this->get($adminFormUrl)->assertOk()->getContent());
            libxml_clear_errors();
            $documentPaths = new DOMXPath($document);

            $languageFields = $documentPaths->query('//*[contains(@x-show, "editorLanguage.isShown")]');
            $this->assertGreaterThan(0, $languageFields->length, "No language fields found on {$adminFormUrl}.");

            foreach ($languageFields as $languageField) {
                $this->assertGreaterThan(
                    0,
                    $documentPaths->query('ancestor-or-self::*[@x-data]', $languageField)->length,
                    "A language field on {$adminFormUrl} is outside any x-data component, so the language switch cannot show or hide it.",
                );
            }
        }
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
