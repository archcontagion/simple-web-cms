<?php

namespace Database\Factories;

use App\Models\Page;
use App\Models\VideoGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VideoGroup>
 */
class VideoGroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page_id' => Page::factory()->videoGallery(),
            'title' => ['en' => ucfirst(fake()->word()).' '.fake()->word()],
            'sort_order' => 0,
        ];
    }
}
