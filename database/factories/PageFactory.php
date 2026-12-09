<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'parent_id' => null,
            'title' => $title,
            'slug' => Str::slug($title),
            'type' => PageType::Standard,
            'body' => '<p>'.fake()->paragraph().'</p>',
            'status' => PageStatus::Published,
            'is_root' => false,
            'published_at' => now(),
        ];
    }

    /**
     * Nest this page under a parent.
     */
    public function childOf(Page $parent): static
    {
        return $this->state(fn (array $attributes) => [
            'parent_id' => $parent->id,
            'is_root' => false,
        ]);
    }

    /**
     * Indicate that the page is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PageStatus::Draft,
            'is_root' => false,
            'published_at' => null,
        ]);
    }

    /**
     * Indicate that the page is published.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PageStatus::Published,
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the page is the site root.
     */
    public function root(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PageStatus::Published,
            'is_root' => true,
            'published_at' => now(),
        ]);
    }

    /**
     * A gallery page whose body is an optional introduction.
     */
    public function gallery(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => PageType::Gallery,
        ]);
    }

    /**
     * A blog page whose body is an optional introduction.
     */
    public function blog(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => PageType::Blog,
        ]);
    }

    /**
     * A video gallery page whose body is an optional introduction.
     */
    public function videoGallery(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => PageType::VideoGallery,
        ]);
    }
}
