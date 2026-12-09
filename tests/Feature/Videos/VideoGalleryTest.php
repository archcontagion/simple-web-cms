<?php

namespace Tests\Feature\Videos;

use App\Enums\PublicationState;
use App\Enums\VideoPlatform;
use App\Models\Page;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_a_youtube_video_fetches_title_and_stores_the_thumbnail_locally(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'www.youtube.com/oembed*' => Http::response(['title' => 'Speed painting', 'thumbnail_url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg']),
            'i.ytimg.com/vi/dQw4w9WgXcQ/maxresdefault.jpg' => Http::response($this->jpegImage(1280, 720), 200, ['Content-Type' => 'image/jpeg']),
        ]);
        $videoGallery = Page::factory()->videoGallery()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('pages.videos.store', $videoGallery), [
                'url' => 'https://youtu.be/dQw4w9WgXcQ',
                'title' => ['de' => 'Schnellmalerei'],
                'publish' => 1,
            ])
            ->assertRedirect(route('pages.videos.index', $videoGallery));

        $video = Video::query()->sole();
        $this->assertSame(VideoPlatform::YouTube, $video->platform);
        $this->assertSame('dQw4w9WgXcQ', $video->platform_video_id);
        $this->assertSame(['de' => 'Schnellmalerei', 'en' => 'Speed painting'], $video->getTranslations('title'));
        $this->assertSame(PublicationState::Published, $video->publicationState());
        $this->assertStringContainsString('/storage/', $video->thumbnailUrl());
        $this->assertTrue($video->thumbnail()?->hasGeneratedConversion(Video::CARD_CONVERSION));
        Http::assertSent(fn ($request): bool => str_starts_with($request->url(), 'https://www.youtube.com/oembed')
            && $request['url'] === 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    }

    public function test_vimeo_thumbnail_falls_back_to_the_oembed_size(): void
    {
        Storage::fake('public');
        Http::preventStrayRequests();
        Http::fake([
            'vimeo.com/api/oembed.json*' => Http::response(['title' => 'Studio tour', 'thumbnail_url' => 'https://i.vimeocdn.com/video/123-abc-d_640']),
            'i.vimeocdn.com/video/123-abc-d_1280' => Http::response('', 404),
            'i.vimeocdn.com/video/123-abc-d_640' => Http::response($this->jpegImage(640, 360), 200, ['Content-Type' => 'image/jpeg']),
        ]);
        $videoGallery = Page::factory()->videoGallery()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('pages.videos.store', $videoGallery), ['url' => 'https://vimeo.com/76979871'])
            ->assertSessionHasNoErrors();

        $video = Video::query()->sole();
        $this->assertSame('Studio tour', $video->title);
        $this->assertSame(PublicationState::Draft, $video->publicationState());
        $this->assertNotNull($video->thumbnail());
    }

    public function test_video_the_platform_does_not_provide_is_not_added(): void
    {
        Http::preventStrayRequests();
        Http::fake(['www.youtube.com/oembed*' => Http::response('Not Found', 404)]);
        $videoGallery = Page::factory()->videoGallery()->create();

        $this->actingAs(User::factory()->create())
            ->from(route('pages.videos.create', $videoGallery))
            ->post(route('pages.videos.store', $videoGallery), ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])
            ->assertRedirect(route('pages.videos.create', $videoGallery))
            ->assertSessionHasErrors(['url' => 'YouTube does not provide this video. It may be private, deleted or not embeddable.']);

        $this->assertDatabaseCount('videos', 0);
    }

    public function test_links_that_are_not_youtube_or_vimeo_are_rejected(): void
    {
        Http::preventStrayRequests();
        $videoGallery = Page::factory()->videoGallery()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('pages.videos.store', $videoGallery), ['url' => 'https://example.com/movie.mp4'])
            ->assertSessionHasErrors(['url' => 'Please paste the link of a YouTube or Vimeo video.']);
    }

    public function test_video_admin_returns_not_found_for_other_page_types(): void
    {
        $standardPage = Page::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('pages.videos.index', $standardPage))
            ->assertNotFound();
    }

    public function test_moving_a_video_swaps_it_with_its_neighbour(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create();
        $firstVideo = Video::factory()->for($videoGallery)->create(['sort_order' => 0]);
        $secondVideo = Video::factory()->for($videoGallery)->create(['sort_order' => 1]);

        $this->actingAs(User::factory()->create())
            ->patch(route('pages.videos.move', [$videoGallery, $secondVideo, 'up']))
            ->assertRedirect(route('pages.videos.index', $videoGallery));

        $this->assertSame([$secondVideo->id, $firstVideo->id], $videoGallery->videos()->pluck('id')->all());
    }

    public function test_editing_a_published_video_waits_for_publishing(): void
    {
        $video = Video::factory()->create(['title' => ['en' => 'Live title']]);

        $this->actingAs(User::factory()->create())
            ->put(route('pages.videos.update', [$video->page, $video]), ['title' => ['en' => 'New title']]);

        $video->refresh();
        $this->assertSame('Live title', $video->title);
        $this->assertSame(PublicationState::Modified, $video->publicationState());
    }

    public function test_public_page_shows_cards_without_contacting_the_platforms(): void
    {
        Storage::fake('public');
        $videoGallery = Page::factory()->videoGallery()->create(['slug' => 'videos', 'title' => ['en' => 'My videos']]);
        $youTubeVideo = Video::factory()->for($videoGallery)->create(['title' => ['en' => 'Speed painting'], 'platform_video_id' => 'dQw4w9WgXcQ']);
        $youTubeVideo->addMedia(UploadedFile::fake()->image('thumbnail.jpg', 1280, 720))->toMediaCollection(Video::THUMBNAIL_COLLECTION);
        Video::factory()->vimeo()->for($videoGallery)->create(['title' => ['en' => 'Studio tour'], 'sort_order' => 1]);
        Video::factory()->draft()->for($videoGallery)->create(['title' => ['en' => 'Unfinished']]);

        $html = $this->get('/videos')
            ->assertOk()
            ->assertSeeInOrder(['Speed painting', 'Studio tour'])
            ->assertDontSee('Unfinished')
            ->assertSee('Clicking loads the video from YouTube; data is transferred to Google.')
            ->assertSee('Clicking loads the video from Vimeo; data is transferred to Vimeo.')
            ->getContent();

        // Nothing on the page makes the browser contact a platform before a click.
        $this->assertStringNotContainsString('<iframe src', $html);
        $this->assertStringNotContainsString('ytimg.com', $html);
        $this->assertStringNotContainsString('vimeocdn.com', $html);
        $this->assertStringNotContainsString('<script src="https://www.youtube', $html);
        $this->assertStringContainsString('src="'.$youTubeVideo->thumbnailUrl().'"', $html);
        // The privacy-mode player URL is only data for the lightbox script (JSON-escaped in the page).
        $this->assertStringContainsString('youtube-nocookie.com', $html);
    }

    public function test_preview_shows_a_draft_video_in_its_gallery(): void
    {
        $videoGallery = Page::factory()->videoGallery()->create();
        $draftVideo = Video::factory()->draft()->for($videoGallery)->create(['title' => ['en' => 'Coming soon']]);

        $this->actingAs(User::factory()->create())
            ->get(route('pages.videos.preview', [$videoGallery, $draftVideo]))
            ->assertOk()
            ->assertSee('Preview of unpublished changes')
            ->assertSee('Coming soon');
    }

    private function jpegImage(int $width, int $height): string
    {
        ob_start();
        imagejpeg(imagecreatetruecolor($width, $height));

        return (string) ob_get_clean();
    }
}
