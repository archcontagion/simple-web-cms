<?php

namespace Tests\Unit\Enums;

use App\Enums\VideoPlatform;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VideoPlatformTest extends TestCase
{
    /**
     * @return array<string, array{string, VideoPlatform, string, string|null}>
     */
    public static function recognisedVideoUrls(): array
    {
        return [
            'youtube watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', VideoPlatform::YouTube, 'dQw4w9WgXcQ', null],
            'youtube watch with extra parameters' => ['https://youtube.com/watch?feature=share&v=dQw4w9WgXcQ&t=42', VideoPlatform::YouTube, 'dQw4w9WgXcQ', null],
            'youtube mobile' => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ', VideoPlatform::YouTube, 'dQw4w9WgXcQ', null],
            'youtube short link' => ['https://youtu.be/dQw4w9WgXcQ?si=abc', VideoPlatform::YouTube, 'dQw4w9WgXcQ', null],
            'youtube shorts' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', VideoPlatform::YouTube, 'dQw4w9WgXcQ', null],
            'youtube embed' => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', VideoPlatform::YouTube, 'dQw4w9WgXcQ', null],
            'vimeo' => ['https://vimeo.com/76979871', VideoPlatform::Vimeo, '76979871', null],
            'vimeo unlisted' => ['https://vimeo.com/76979871/1a2b3c4d5e', VideoPlatform::Vimeo, '76979871', '1a2b3c4d5e'],
            'vimeo channel' => ['https://vimeo.com/channels/staffpicks/76979871', VideoPlatform::Vimeo, '76979871', null],
            'vimeo player with hash' => ['https://player.vimeo.com/video/76979871?h=1a2b3c4d5e', VideoPlatform::Vimeo, '76979871', '1a2b3c4d5e'],
        ];
    }

    #[DataProvider('recognisedVideoUrls')]
    public function test_recognises_video_urls(string $url, VideoPlatform $expectedPlatform, string $expectedVideoId, ?string $expectedPrivateHash): void
    {
        $this->assertSame(
            ['platform' => $expectedPlatform, 'videoId' => $expectedVideoId, 'privateHash' => $expectedPrivateHash],
            VideoPlatform::recognise($url),
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unrecognisedUrls(): array
    {
        return [
            'other site' => ['https://example.com/watch?v=dQw4w9WgXcQ'],
            'youtube channel' => ['https://www.youtube.com/@somebody'],
            'youtube id too short' => ['https://youtu.be/abc'],
            'vimeo without id' => ['https://vimeo.com/about'],
            'not a url' => ['just some text'],
        ];
    }

    #[DataProvider('unrecognisedUrls')]
    public function test_rejects_urls_that_are_not_videos(string $url): void
    {
        $this->assertNull(VideoPlatform::recognise($url));
    }

    public function test_embed_urls_use_the_privacy_modes(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0', VideoPlatform::YouTube->embedUrl('dQw4w9WgXcQ'));
        $this->assertSame('https://player.vimeo.com/video/76979871?autoplay=1&dnt=1', VideoPlatform::Vimeo->embedUrl('76979871'));
        $this->assertSame('https://player.vimeo.com/video/76979871?autoplay=1&dnt=1&h=1a2b3c4d5e', VideoPlatform::Vimeo->embedUrl('76979871', '1a2b3c4d5e'));
    }
}
