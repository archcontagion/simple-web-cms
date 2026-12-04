<?php

namespace Database\Factories;

use App\Models\ArtworkMedium;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ArtworkMedium>
 */
class ArtworkMediumFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->word().' '.fake()->word());

        return [
            'name' => ['en' => $name, 'de' => $name.' (DE)'],
            'slug' => Str::slug($name),
            'sort_order' => 0,
        ];
    }
}
