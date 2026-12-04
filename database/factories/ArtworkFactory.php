<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Models\Artwork;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Artworks without an image; tests that need one attach it with addMedia().
 *
 * @extends Factory<Artwork>
 */
class ArtworkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'page_id' => Page::factory()->gallery(),
            'title' => ['en' => $title],
            'slug' => Str::slug($title),
            'description' => ['en' => fake()->sentence()],
            'created_on' => fake()->dateTimeBetween('-10 years')->format('Y-m-d'),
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
}
