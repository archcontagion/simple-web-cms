<?php

namespace App\Support;

use App\Enums\VideoPlatform;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Fetches a video's title and thumbnail from the platform when it is added in the admin,
 * so the public page can show them without visitors' browsers contacting the platform.
 */
class VideoMetadataFetcher
{
    private const TIMEOUT_SECONDS = 10;

    /**
     * @return array{title: string, thumbnailContents: string, thumbnailExtension: string}
     *
     * @throws RuntimeException when the video is unknown, private or the platform is unreachable
     */
    public function fetch(VideoPlatform $platform, string $videoId, ?string $privateHash = null): array
    {
        try {
            $oembedResponse = Http::timeout(self::TIMEOUT_SECONDS)
                ->acceptJson()
                ->get($platform->oembedEndpoint(), [
                    'url' => $platform->watchUrl($videoId, $privateHash),
                    'format' => 'json',
                ]);
        } catch (ConnectionException $connectionFailure) {
            // The technical reason (e.g. missing SSL root certificates in php.ini) goes to the log.
            report($connectionFailure);

            throw new RuntimeException(__(':platform could not be reached. Please try again later.', ['platform' => $platform->label()]));
        }

        if (! $oembedResponse->successful() || ! is_string($oembedResponse->json('title'))) {
            throw new RuntimeException(__(':platform does not provide this video. It may be private, deleted or not embeddable.', ['platform' => $platform->label()]));
        }

        [$thumbnailContents, $thumbnailExtension] = $this->downloadThumbnail(
            $this->thumbnailCandidates($platform, $videoId, (string) $oembedResponse->json('thumbnail_url')),
            $platform,
        );

        return [
            'title' => trim((string) $oembedResponse->json('title')),
            'thumbnailContents' => $thumbnailContents,
            'thumbnailExtension' => $thumbnailExtension,
        ];
    }

    /**
     * Thumbnail URLs to try, largest first. oEmbed only returns small thumbnails
     * (YouTube 480×360 with black bars, Vimeo 640px wide), so larger variants are tried first.
     *
     * @return list<string>
     */
    private function thumbnailCandidates(VideoPlatform $platform, string $videoId, string $oembedThumbnailUrl): array
    {
        $candidates = match ($platform) {
            VideoPlatform::YouTube => [
                'https://i.ytimg.com/vi/'.rawurlencode($videoId).'/maxresdefault.jpg',
                'https://i.ytimg.com/vi/'.rawurlencode($videoId).'/sddefault.jpg',
            ],
            // Vimeo thumbnail URLs end in the requested size, e.g. "…-d_640"; ask for 1280 pixels.
            VideoPlatform::Vimeo => [preg_replace('/_\d+(x\d+)?$/', '_1280', $oembedThumbnailUrl) ?? $oembedThumbnailUrl],
        };

        return array_values(array_unique(array_filter([...$candidates, $oembedThumbnailUrl])));
    }

    /**
     * @param  list<string>  $candidateUrls
     * @return array{string, string} contents and file extension
     */
    private function downloadThumbnail(array $candidateUrls, VideoPlatform $platform): array
    {
        foreach ($candidateUrls as $candidateUrl) {
            try {
                $thumbnailResponse = Http::timeout(self::TIMEOUT_SECONDS)->get($candidateUrl);
            } catch (ConnectionException $connectionFailure) {
                report($connectionFailure);

                continue;
            }

            $contentType = strtolower((string) $thumbnailResponse->header('Content-Type'));
            $extension = match (true) {
                str_contains($contentType, 'jpeg') => 'jpg',
                str_contains($contentType, 'png') => 'png',
                str_contains($contentType, 'webp') => 'webp',
                default => null,
            };

            if ($thumbnailResponse->successful() && $extension !== null && $thumbnailResponse->body() !== '') {
                return [$thumbnailResponse->body(), $extension];
            }
        }

        throw new RuntimeException(__('The thumbnail could not be loaded from :platform.', ['platform' => $platform->label()]));
    }
}
