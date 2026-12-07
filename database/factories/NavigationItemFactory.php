<?php

namespace Database\Factories;

use App\Enums\NavigationLinkType;
use App\Enums\NavigationLocation;
use App\Models\NavigationItem;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NavigationItem>
 */
class NavigationItemFactory extends Factory
{
    /**
     * An external header link by default.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location' => NavigationLocation::Header,
            'parent_id' => null,
            'title' => ['en' => fake()->words(2, true)],
            'link_type' => NavigationLinkType::Url,
            'page_id' => null,
            'url' => fake()->url(),
            'is_visible' => true,
            'sort_order' => 0,
        ];
    }

    public function inFooter(): static
    {
        return $this->state(fn (array $attributes) => [
            'location' => NavigationLocation::Footer,
        ]);
    }

    /**
     * Link to a CMS page; without a title the page title is shown.
     */
    public function forPage(Page $page): static
    {
        return $this->state(fn (array $attributes) => [
            'title' => [],
            'link_type' => NavigationLinkType::Page,
            'page_id' => $page->id,
            'url' => null,
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_visible' => false,
        ]);
    }
}
