<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Enums\VideoPlatform;
use App\Models\Page;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Videos without a thumbnail file; tests that need one attach it with addMedia().
 *
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $videoId = Str::random(11);

        return [
            'page_id' => Page::factory()->videoGallery(),
            'platform' => VideoPlatform::YouTube,
            'platform_video_id' => $videoId,
            'url' => 'https://www.youtube.com/watch?v='.$videoId,
            'title' => ['en' => fake()->sentence(3)],
            'sort_order' => 0,
            'status' => PageStatus::Published,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PageStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function vimeo(): static
    {
        return $this->state(fn (array $attributes) => [
            'platform' => VideoPlatform::Vimeo,
            'platform_video_id' => '76979871',
            'url' => 'https://vimeo.com/76979871',
        ]);
    }
}
