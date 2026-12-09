<?php

namespace Database\Factories;

use App\Models\LibraryImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Library images without a file; tests that need one attach it with addMedia().
 *
 * @extends Factory<LibraryImage>
 */
class LibraryImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
        ];
    }
}
