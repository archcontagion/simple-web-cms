<?php

namespace Tests\Feature;

use App\Models\Artwork;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CookieFreePublicSiteTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function publicUrls(): array
    {
        return [
            'start page' => ['/'],
            'standard page' => ['/about'],
            'german page' => ['/de/about'],
            'gallery' => ['/gallery'],
            'artwork' => ['/gallery/harbour'],
            'blog' => ['/poems'],
            'post' => ['/poems/autumn'],
            'video gallery' => ['/videos'],
            'sitemap' => ['/sitemap.xml'],
            'robots' => ['/robots.txt'],
        ];
    }

    #[DataProvider('publicUrls')]
    public function test_public_pages_set_no_cookies_for_visitors(string $publicUrl): void
    {
        $this->createPublicContent();

        $response = $this->get($publicUrl);

        $response->assertOk();
        $this->assertSame([], $this->cookieNames($response));
        $response->assertDontSee('name="csrf-token"', false);
    }

    public function test_login_page_still_uses_session_and_csrf_cookies(): void
    {
        $this->assertEqualsCanonicalizing(['XSRF-TOKEN', config('session.cookie')], $this->cookieNames($this->get(route('login'))));
    }

    public function test_visitor_with_a_session_cookie_keeps_the_session_on_public_pages(): void
    {
        $this->createPublicContent();

        $response = $this->withCookie((string) config('session.cookie'), 'existing-session-id')->get('/about');

        $response->assertOk();
        $this->assertContains(config('session.cookie'), $this->cookieNames($response));
        $response->assertSee('name="csrf-token"', false);
    }

    public function test_logged_in_users_still_get_the_dashboard_link_and_previews(): void
    {
        $this->createPublicContent();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withCookie((string) config('session.cookie'), 'existing-session-id')
            ->get('/about?navigation-preview=1')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Preview of the unpublished navigation');
    }

    private function createPublicContent(): void
    {
        Page::factory()->create(['slug' => 'about', 'title' => ['en' => 'About', 'de' => 'Über']]);
        $gallery = Page::factory()->gallery()->create(['slug' => 'gallery']);
        Artwork::factory()->for($gallery)->create(['slug' => 'harbour']);
        $blog = Page::factory()->blog()->create(['slug' => 'poems']);
        Post::factory()->for($blog)->create(['slug' => 'autumn']);
        $videoGallery = Page::factory()->videoGallery()->create(['slug' => 'videos']);
        Video::factory()->for($videoGallery)->create();
    }

    /**
     * @return list<string>
     */
    private function cookieNames(TestResponse $response): array
    {
        return array_map(fn ($cookie): string => $cookie->getName(), $response->headers->getCookies());
    }
}
