<?php

namespace Tests\Feature\Pages;

use App\Models\Page;
use App\Models\User;
use App\Support\ReservedPathSegments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RegisteredRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ReservedPathSegmentsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Routes of development tools; they do not exist in production.
     *
     * @var list<string>
     */
    private const DEVELOPMENT_TOOL_SEGMENTS = ['_boost'];

    /**
     * Fails when a route is added without adding its first path segment to
     * App\Support\ReservedPathSegments, so a page slug could collide with it.
     */
    public function test_every_application_route_segment_is_reserved(): void
    {
        $reservedSegments = ReservedPathSegments::all();
        $missingSegments = [];

        foreach (Route::getRoutes()->getRoutes() as $registeredRoute) {
            $firstSegment = $this->firstPathSegment($registeredRoute);

            if (! $this->couldBePageSlug($firstSegment) || in_array($firstSegment, self::DEVELOPMENT_TOOL_SEGMENTS, true)) {
                continue;
            }

            // Livewire 4 serves its requests below a prefix with a random suffix ("livewire-87f95e98").
            if (str_starts_with($firstSegment, 'livewire-')) {
                continue;
            }

            if (! in_array($firstSegment, $reservedSegments, true)) {
                $missingSegments[] = $firstSegment.' ('.$registeredRoute->uri().')';
            }
        }

        $this->assertSame([], array_values(array_unique($missingSegments)), 'Add these route segments to App\Support\ReservedPathSegments.');
    }

    public function test_reserved_segments_cannot_be_page_slugs(): void
    {
        $editor = User::factory()->create();

        foreach (['flux', 'forgot-password', 'de'] as $reservedSlug) {
            $this->actingAs($editor)
                ->post(route('pages.store'), [
                    'title' => ['en' => 'Reserved'],
                    'slug' => $reservedSlug,
                    'body' => ['en' => '<p>Text</p>'],
                ])
                ->assertSessionHasErrors('slug');
        }

        $this->assertSame(0, Page::query()->count());
    }

    private function firstPathSegment(RegisteredRoute $registeredRoute): string
    {
        return explode('/', $registeredRoute->uri())[0];
    }

    /**
     * Slugs are validated as alpha_dash, so segments with other characters (e.g.
     * "sitemap.xml") or route parameters ("{slug}") can never collide with a page.
     */
    private function couldBePageSlug(string $segment): bool
    {
        return preg_match('/^[A-Za-z0-9_-]+$/', $segment) === 1;
    }
}
