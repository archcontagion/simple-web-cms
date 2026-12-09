<?php

namespace App\Enums;

/**
 * Video platforms whose videos can be shown on video gallery pages. Players are only
 * loaded after a click, in each platform's privacy mode (see embedUrl()).
 */
enum VideoPlatform: string
{
    case YouTube = 'youtube';
    case Vimeo = 'vimeo';

    public function label(): string
    {
        return match ($this) {
            self::YouTube => 'YouTube',
            self::Vimeo => 'Vimeo',
        };
    }

    /**
     * Who receives the visitor's data once the player loads (shown on the cards).
     */
    public function operator(): string
    {
        return match ($this) {
            self::YouTube => 'Google',
            self::Vimeo => 'Vimeo',
        };
    }

    public function privacyPolicyUrl(): string
    {
        return match ($this) {
            self::YouTube => 'https://policies.google.com/privacy',
            self::Vimeo => 'https://vimeo.com/privacy',
        };
    }

    /**
     * Public oEmbed endpoint that returns title and thumbnail without an API key.
     */
    public function oembedEndpoint(): string
    {
        return match ($this) {
            self::YouTube => 'https://www.youtube.com/oembed',
            self::Vimeo => 'https://vimeo.com/api/oembed.json',
        };
    }

    /**
     * Player URL in privacy mode, starting playback right away (the click was the consent):
     * YouTube via youtube-nocookie.com, Vimeo with dnt=1 (do not track).
     */
    public function embedUrl(string $videoId, ?string $privateHash = null): string
    {
        return match ($this) {
            self::YouTube => 'https://www.youtube-nocookie.com/embed/'.rawurlencode($videoId).'?'.http_build_query(['autoplay' => 1, 'rel' => 0]),
            self::Vimeo => 'https://player.vimeo.com/video/'.rawurlencode($videoId).'?'.http_build_query(array_filter([
                'autoplay' => 1,
                'dnt' => 1,
                'h' => $privateHash,
            ])),
        };
    }

    /**
     * The canonical watch URL, sent to the oEmbed endpoint.
     */
    public function watchUrl(string $videoId, ?string $privateHash = null): string
    {
        return match ($this) {
            self::YouTube => 'https://www.youtube.com/watch?v='.rawurlencode($videoId),
            self::Vimeo => 'https://vimeo.com/'.rawurlencode($videoId).($privateHash !== null ? '/'.rawurlencode($privateHash) : ''),
        };
    }

    /**
     * Recognises a video URL as pasted from the platforms:
     * - YouTube: youtube.com/watch?v=…, youtu.be/…, /embed/…, /shorts/…, /live/…, youtube-nocookie.com/embed/…
     * - Vimeo: vimeo.com/123, vimeo.com/123/<hash> (unlisted), /channels/…/123, player.vimeo.com/video/123?h=<hash>
     *
     * @return array{platform: self, videoId: string, privateHash: string|null}|null
     */
    public static function recognise(string $url): ?array
    {
        $url = trim($url);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $queryParameters);

        $youTubeHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];

        // YouTube video ids are 11 characters of letters, digits, "-" and "_".
        if (in_array($host, $youTubeHosts, true)) {
            $videoId = is_string($queryParameters['v'] ?? null)
                ? $queryParameters['v']
                : (preg_match('#^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})#', $path, $pathMatch) === 1 ? $pathMatch[1] : null);
        } elseif ($host === 'youtu.be') {
            $videoId = preg_match('#^/([A-Za-z0-9_-]{11})#', $path, $pathMatch) === 1 ? $pathMatch[1] : null;
        }

        if (isset($videoId)) {
            return preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1
                ? ['platform' => self::YouTube, 'videoId' => $videoId, 'privateHash' => null]
                : null;
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            // The numeric id is the first all-digit path segment; an unlisted video adds a hash after it.
            if (preg_match('#/(\d{4,})(?:/([0-9a-f]{6,}))?(?:/|$)#', $path, $vimeoMatch) !== 1) {
                return null;
            }

            $privateHash = $vimeoMatch[2] ?? (is_string($queryParameters['h'] ?? null) ? $queryParameters['h'] : null);

            return [
                'platform' => self::Vimeo,
                'videoId' => $vimeoMatch[1],
                'privateHash' => $privateHash !== '' && $privateHash !== null && preg_match('/^[0-9a-f]+$/', $privateHash) === 1 ? $privateHash : null,
            ];
        }

        return null;
    }
}
